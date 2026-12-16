<?php
$year  = date('Y');
$month = intval(date('m'));
$emps  = isset($employees) && is_array($employees) ? $employees : array();
$sh_list = isset($shifts) && is_array($shifts) ? $shifts : array();

$emp_js_map = array();
foreach ($emps as $e) {
    $emp_js_map[$e['emp_code']] = array(
        'id'            => intval($e['id']),
        'emp_code'      => (string)$e['emp_code'],
        'bio_code'      => (string)$e['bio_code'],
        'name'          => trim($e['first_name'] . ' ' . $e['last_name']),
        'company_role'  => (string)$e['company_role'],
        'dname'         => (string)$e['dname'],
        'rname'         => (string)$e['rname'],
        'get_overtime'  => (string)($e['get_overtime'] ?: 'No'),
        'working_hr'    => (string)($e['working_hr'] ?: '8'),
        'shift_status'  => (string)($e['shift_status'] ?: 'General'),
        'current_shift' => (string)($e['current_shift'] ?: 'A'),
        'restday'       => (string)($e['restday'] ?: 'Sun'),
    );
}

$shift_times = array();
foreach ($sh_list as $sh) {
    $shift_times[strtoupper(trim($sh['shift_code']))] = array(
        'in'  => substr((string)$sh['in_time'], 0, 5),
        'out' => substr((string)$sh['out_time'], 0, 5),
    );
}
?>
<style>
.att-wrap { padding: 14px 16px 40px; color: var(--erp-text, #1e293b); }
.att-top {
    display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;
    padding: 14px 18px; border-radius: 12px; margin-bottom: 14px;
    background: var(--erp-surface, #fff); border: 1px solid var(--erp-border, #e2e8f0);
}
.att-title { font-size: 19px; font-weight: 900; color: var(--erp-text-strong, #0f172a); margin: 0; display: flex; align-items: center; gap: 9px; }
.att-sub { font-size: 12px; color: var(--erp-text-muted, #64748b); margin: 3px 0 0; }
.att-btn {
    display: inline-flex; align-items: center; gap: 6px; padding: 7px 13px; border-radius: 8px;
    font-size: 12px; font-weight: 700; cursor: pointer; border: 1px solid var(--erp-border-strong, #cbd5e1);
    background: var(--erp-surface-2, #f8fafc); color: var(--erp-text-strong, #1e293b);
}
.att-btn:hover { border-color: #e37209; color: #e37209; }
.att-btn-primary { background: #e37209; border-color: #e37209; color: #fff !important; }
.att-btn-primary:hover { background: #c25e00; }
.att-btn-green { background: #16a34a; border-color: #16a34a; color: #fff !important; }
.att-btn-green:hover { background: #15803d; }
.att-btn-blue { background: #2563eb; border-color: #2563eb; color: #fff !important; }

.att-card {
    background: var(--erp-surface, #fff); border: 1px solid var(--erp-border, #e2e8f0);
    border-radius: 12px; padding: 15px 17px; margin-bottom: 14px;
}
.att-lbl { font-size: 10.5px; font-weight: 800; text-transform: uppercase; color: var(--erp-text-muted, #64748b); display: block; margin-bottom: 4px; }
.att-inp {
    width: 100%; height: 35px; padding: 4px 10px; font-size: 12.5px; border-radius: 7px;
    background: var(--erp-input-bg, #f8fafc) !important; color: var(--erp-text-strong, #0f172a) !important;
    border: 1px solid var(--erp-border-strong, #cbd5e1) !important;
}
.att-inp:focus { border-color: #e37209 !important; outline: none; }
.att-inp[readonly] { background: var(--erp-surface-2, #f1f5f9) !important; opacity: 0.85; }

.att-emp-strip {
    display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 8px;
    margin-top: 12px; padding: 10px 12px; border-radius: 9px;
    background: var(--erp-surface-2, #f8fafc); border: 1px dashed var(--erp-border-strong, #cbd5e1);
}
.att-emp-strip .k { font-size: 9.5px; font-weight: 800; text-transform: uppercase; color: var(--erp-text-muted, #64748b); }
.att-emp-strip .v { font-size: 12.5px; font-weight: 800; color: var(--erp-text-strong, #0f172a); margin-top: 2px; }

.att-legend { display: flex; flex-wrap: wrap; gap: 5px; margin-bottom: 12px; }
.att-leg {
    display: inline-flex; align-items: center; gap: 4px; padding: 3px 8px; border-radius: 99px;
    font-size: 10.5px; font-weight: 800; border: 1px solid var(--erp-border, #e2e8f0);
    background: var(--erp-surface-2, #f8fafc); color: var(--erp-text-strong, #1e293b);
}
.att-leg .dot { width: 9px; height: 9px; border-radius: 50%; display: inline-block; }

.att-tbl { width: 100%; border-collapse: collapse; font-size: 12px; }
.att-tbl thead th {
    background: var(--erp-surface-2, #f1f5f9); color: var(--erp-text-strong, #1e293b);
    font-size: 10.5px; font-weight: 800; text-transform: uppercase; padding: 8px 6px;
    border-bottom: 1px solid var(--erp-border-strong, #cbd5e1); text-align: left; white-space: nowrap;
}
.att-tbl td { padding: 4px 5px; border-bottom: 1px solid var(--erp-border, #e2e8f0); vertical-align: middle; color: var(--erp-text-strong, #0f172a); }
.att-cell-inp {
    width: 100%; height: 30px; padding: 2px 6px; font-size: 12px; border-radius: 6px;
    background: var(--erp-input-bg, #f8fafc); color: var(--erp-text-strong, #0f172a);
    border: 1px solid var(--erp-border-strong, #cbd5e1);
}
.att-cell-inp:focus { border-color: #e37209; outline: none; }

.att-qchip {
    border: none; border-radius: 4px; padding: 1px 5px; font-size: 9.5px; font-weight: 900;
    cursor: pointer; line-height: 1.4; opacity: 0.85;
}
.att-qchip:hover { opacity: 1; transform: scale(1.06); }
.att-qp { background: rgba(22,163,74,0.18); color: #15803d; }
.att-qa { background: rgba(220,38,38,0.16); color: #b91c1c; }
.att-qr { background: rgba(124,58,237,0.16); color: #6d28d9; }
html[data-theme="dark"] .att-qp { color: #86efac; }
html[data-theme="dark"] .att-qa { color: #fca5a5; }
html[data-theme="dark"] .att-qr { color: #c4b5fd; }

.att-ac-wrap { position: relative; }
.att-ac-menu {
    display: none; position: absolute; top: 100%; left: 0; right: 0; z-index: 9990;
    max-height: 270px; overflow-y: auto; margin-top: 3px; border-radius: 9px;
    background: var(--erp-surface, #fff); border: 1px solid var(--erp-border-strong, #cbd5e1);
    box-shadow: 0 14px 32px rgba(0,0,0,0.22);
}
.att-ac-item {
    padding: 8px 11px; cursor: pointer; border-bottom: 1px solid var(--erp-border, #e2e8f0);
    display: flex; align-items: center; justify-content: space-between; gap: 8px;
    font-size: 12px; color: var(--erp-text-strong, #0f172a);
}
.att-ac-item:last-child { border-bottom: none; }
.att-ac-item:hover, .att-ac-item.active { background: rgba(227,114,9,0.14); }
.att-ac-code { font-size: 10.5px; font-weight: 800; padding: 2px 7px; border-radius: 99px; background: rgba(227,114,9,0.14); color: #e37209; white-space: nowrap; }

.att-footer {
    position: sticky; bottom: 0; z-index: 40;
    display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px;
    padding: 12px 18px; border-radius: 12px;
    background: var(--erp-surface, #fff); border: 1px solid var(--erp-border-strong, #cbd5e1);
    box-shadow: 0 -4px 18px rgba(0,0,0,0.08);
}
</style>

<div class="main-content att-wrap">
    <input type="hidden" id="url" value="<?php echo $this->uri->segment(1).'/'.$this->uri->segment(2).'/'.$this->uri->segment(3); ?>">
    <input type="hidden" name="id" id="id" value="<?php if(isset($res2[0]['id'])) echo $res2[0]['id']; ?>">
    <input type="hidden" id="erp_id" value="">
    <input type="hidden" id="company_role" value="">
    <input type="hidden" id="emp_name" value="">
    <input type="hidden" id="emp_des" value="">
    <input type="hidden" id="emp_dept" value="">
    <input type="hidden" id="get_overtime" value="">
    <input type="hidden" id="working_hrs" value="">
    <input type="hidden" id="shift_status" value="">
    <input type="hidden" id="current_shift" value="">

    <!-- TOP HEADER -->
    <div class="att-top">
        <div>
            <h2 class="att-title">
                <i class="i-Calendar-4" style="color:#e37209;"></i>
                Attendance Entry &mdash; Manual &amp; CSV / Excel Import
            </h2>
            <p class="att-sub">Pick an Employee or Enter Emp/Bio Code &bull; Auto-Fill Monthly Shift Schedule or Upload Biometric CSV &bull; Updates Daily &amp; Monthly Attendance Registers</p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <button type="button" class="att-btn att-btn-blue" onclick="toggleCsvPanel()">CSV / Excel Import</button>
            <button type="button" class="att-btn" onclick="showPage('Hr/emp_list')">Employee Directory</button>
        </div>
    </div>

    <!-- EMPLOYEE & MONTH SELECTOR -->
    <div class="att-card">
        <div class="row align-items-end" style="row-gap:10px;">
            <div class="col-md-4 col-12">
                <label class="att-lbl">Quick Select Employee * (Type Name / Code / Bio)</label>
                <div class="att-ac-wrap">
                    <input type="text" class="att-inp" id="emp_picker_search" autocomplete="off"
                           placeholder="Type employee name, code, bio ID or dept..."
                           onfocus="openAttEmpSearch(this.value)"
                           oninput="openAttEmpSearch(this.value)"
                           onkeydown="onAttEmpKeydown(event)">
                    <div class="att-ac-menu" id="attEmpAcMenu"></div>
                </div>
            </div>
            <div class="col-md-2 col-6">
                <label class="att-lbl">Emp. Code</label>
                <input type="text" class="att-inp" id="emp_id" autocomplete="off" placeholder="e.g. EMP1001">
            </div>
            <div class="col-md-2 col-6">
                <label class="att-lbl">Bio ID Code</label>
                <input type="text" class="att-inp" id="bio_id" autocomplete="off" placeholder="e.g. 1001">
            </div>
            <div class="col-md-1 col-4">
                <label class="att-lbl">Year</label>
                <select class="att-inp" name="year_search" id="year_search" onchange="if($('#emp_name').val()) $('#get_employee_attendance_date_wise').click();">
                    <?php for ($yy = 2025; $yy <= 2030; $yy++): ?>
                        <option value="<?php echo $yy; ?>" <?php echo ($year == $yy) ? 'selected' : ''; ?>><?php echo $yy; ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-md-1 col-4">
                <label class="att-lbl">Month</label>
                <select class="att-inp" name="month_search" id="month_search" onchange="if($('#emp_name').val()) $('#get_employee_attendance_date_wise').click();">
                    <?php $mnames = array(1=>'Jan',2=>'Feb',3=>'Mar',4=>'Apr',5=>'May',6=>'Jun',7=>'Jul',8=>'Aug',9=>'Sep',10=>'Oct',11=>'Nov',12=>'Dec');
                    foreach ($mnames as $mn => $ml): ?>
                        <option value="<?php echo $mn; ?>" <?php echo ($month == $mn) ? 'selected' : ''; ?>><?php echo $ml; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 col-4">
                <button type="button" class="att-btn att-btn-primary" id="get_employee_attendance_date_wise" style="width:100%;justify-content:center;height:35px;">
                    Load Sheet
                </button>
            </div>
        </div>

        <!-- Live Employee Info Strip -->
        <div class="att-emp-strip" id="attEmpStrip" style="display:none;">
            <div><div class="k">Employee</div><div class="v" id="st_name">-</div></div>
            <div><div class="k">Dept / Role</div><div class="v" id="st_dept">-</div></div>
            <div><div class="k">Payroll Unit</div><div class="v" id="st_unit">-</div></div>
            <div><div class="k">Shift / Status</div><div class="v" id="st_shift">-</div></div>
            <div><div class="k">Working Hrs</div><div class="v" id="st_hrs">-</div></div>
            <div><div class="k">Overtime</div><div class="v" id="st_ot">-</div></div>
        </div>
    </div>

    <!-- COLLAPSIBLE CSV / EXCEL IMPORT PANEL -->
    <div id="csv_section" class="att-card" style="display:none;border-left:4px solid #2563eb;">
        <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;margin-bottom:10px;">
            <div>
                <h4 style="margin:0;font-size:14px;font-weight:800;color:var(--erp-text-strong);">Upload Attendance via CSV / Excel (Matches Bio ID or Emp Code)</h4>
                <div style="font-size:11.5px;color:var(--erp-text-muted);">Columns supported: <code>Employee Code, Date (DD-MM-YYYY), Status (P/A/WO/S), In Time, Out Time, Duration, OT, MIN</code></div>
            </div>
            <button type="button" class="att-btn" onclick="downloadSampleAttCsv()">Download Sample CSV</button>
        </div>
        <div class="row align-items-end" style="row-gap:8px;">
            <div class="col-md-8">
                <label class="att-lbl">Select CSV File</label>
                <input type="file" id="csvFile" accept=".csv,.txt" class="att-inp" style="padding-top:5px;">
            </div>
            <div class="col-md-4" style="display:flex;gap:8px;">
                <button type="button" class="att-btn att-btn-blue" onclick="readCSV()" style="flex:1;justify-content:center;height:35px;">Fetch &amp; Fill Sheet</button>
                <button type="button" class="att-btn" onclick="document.getElementById('csv_result').innerHTML='';" style="height:35px;">Clear</button>
            </div>
        </div>
        <div id="csv_result" style="margin-top:12px;overflow-x:auto;"></div>
    </div>

    <!-- ATTENDANCE LEGEND & SHEET -->
    <div class="att-card">
        <div class="att-legend">
            <span class="att-leg"><span class="dot" style="background:#16a34a;"></span>P: Present</span>
            <span class="att-leg"><span class="dot" style="background:#d97706;"></span>HA: Half Day</span>
            <span class="att-leg"><span class="dot" style="background:#dc2626;"></span>A: Absent / L: Leave</span>
            <span class="att-leg"><span class="dot" style="background:#eab308;"></span>H: Holiday</span>
            <span class="att-leg"><span class="dot" style="background:#2563eb;"></span>S: Sunday</span>
            <span class="att-leg"><span class="dot" style="background:#7c3aed;"></span>R: Rest / SL / CL / EL / OL / T</span>
            <span class="att-leg"><span class="dot" style="background:#db2777;"></span>HL: Half Day + Half Leave</span>
        </div>

        <div id="dis_output">
            <div style="text-align:center;padding:34px 16px;color:var(--erp-text-muted);">
                <div style="font-size:15px;font-weight:800;color:var(--erp-text-strong);">Select an Employee above to load their Monthly Attendance Sheet</div>
                <div style="font-size:12px;margin-top:4px;">You can fill manually, click <strong>Auto-Fill Till Today</strong>, or import directly from Biometric CSV.</div>
            </div>
        </div>
    </div>

    <!-- STICKY SAVE BAR -->
    <div class="att-footer">
        <div style="font-size:12px;color:var(--erp-text-muted);">
            Tip: For Half Day enter <strong>HA</strong> (or <strong>A</strong> + hours in OT). Saving updates both <code>daily_attendance</code> &amp; <code>daily_attendance_monthly</code>.
        </div>
        <div style="display:flex;align-items:center;gap:10px;">
            <span id="wait" style="color:#e37209;display:none;font-weight:700;font-size:12.5px;">Saving Attendance...</span>
            <button type="button" class="att-btn att-btn-green" id="emp_attendance_emp_wise_save" style="height:38px;padding:0 24px;font-size:13px;">
                <i class="i-Yes"></i> Save Attendance
            </button>
        </div>
    </div>
</div>

<script>
var ATT_EMP_MAP    = <?php echo json_encode($emp_js_map); ?>;
var ATT_EMP_LIST   = Object.keys(ATT_EMP_MAP).map(function(k){ return ATT_EMP_MAP[k]; });
var ATT_SHIFT_TIME = <?php echo json_encode($shift_times); ?>;
var ATT_AC_IDX     = -1;
var ATT_AC_MATCHES = [];

window.openAttEmpSearch = function(query) {
    var menu = document.getElementById('attEmpAcMenu');
    if (!menu) return;
    var q = String(query || '').trim().toLowerCase();
    ATT_AC_MATCHES = ATT_EMP_LIST.filter(function(e) {
        if (!q) return true;
        return (e.name || '').toLowerCase().indexOf(q) !== -1
            || (e.emp_code || '').toLowerCase().indexOf(q) !== -1
            || (e.bio_code || '').toLowerCase().indexOf(q) !== -1
            || (e.dname || '').toLowerCase().indexOf(q) !== -1
            || (e.rname || '').toLowerCase().indexOf(q) !== -1;
    }).slice(0, 20);

    var html = '';
    if (!ATT_AC_MATCHES.length) {
        html = '<div style="padding:10px 12px;font-size:12px;color:var(--erp-text-muted);">No matching active employee found.</div>';
    } else {
        ATT_AC_MATCHES.forEach(function(e, i){
            html += '<div class="att-ac-item" data-idx="' + i + '">' +
                '<div><strong>' + $('<div>').text(e.name).html() + '</strong>' +
                '<div style="font-size:10.5px;color:var(--erp-text-muted);">' +
                $('<div>').text((e.dname || '-') + (e.rname ? (' / ' + e.rname) : '') + ' • Shift ' + (e.current_shift || 'A') + (e.bio_code ? (' • Bio: ' + e.bio_code) : '')).html() +
                '</div></div>' +
                '<span class="att-ac-code">' + $('<div>').text(e.emp_code).html() + '</span>' +
            '</div>';
        });
    }
    menu.innerHTML = html;
    menu.style.display = 'block';
    ATT_AC_IDX = -1;
    menu.querySelectorAll('.att-ac-item').forEach(function(el){
        el.onmousedown = function(ev) {
            ev.preventDefault();
            var idx = parseInt(this.getAttribute('data-idx'), 10);
            if (ATT_AC_MATCHES[idx]) pickAttEmpFromAc(ATT_AC_MATCHES[idx]);
        };
    });
};

window.onAttEmpKeydown = function(ev) {
    var menu = document.getElementById('attEmpAcMenu');
    if (!menu || menu.style.display !== 'block') return;
    var items = menu.querySelectorAll('.att-ac-item');
    if (ev.key === 'ArrowDown') {
        ev.preventDefault();
        ATT_AC_IDX = Math.min(items.length - 1, ATT_AC_IDX + 1);
        items.forEach(function(el, i){ el.classList.toggle('active', i === ATT_AC_IDX); });
    } else if (ev.key === 'ArrowUp') {
        ev.preventDefault();
        ATT_AC_IDX = Math.max(0, ATT_AC_IDX - 1);
        items.forEach(function(el, i){ el.classList.toggle('active', i === ATT_AC_IDX); });
    } else if (ev.key === 'Enter') {
        ev.preventDefault();
        var pick = (ATT_AC_IDX >= 0 && ATT_AC_MATCHES[ATT_AC_IDX]) ? ATT_AC_MATCHES[ATT_AC_IDX] : ATT_AC_MATCHES[0];
        if (pick) pickAttEmpFromAc(pick);
    } else if (ev.key === 'Escape') {
        menu.style.display = 'none';
    }
};

function pickAttEmpFromAc(e) {
    document.getElementById('emp_picker_search').value = e.name + ' (' + e.emp_code + ')';
    document.getElementById('attEmpAcMenu').style.display = 'none';
    onAttEmpPicked(e.emp_code);
}

document.addEventListener('click', function(ev) {
    var menu = document.getElementById('attEmpAcMenu');
    var inp  = document.getElementById('emp_picker_search');
    if (menu && inp && !menu.contains(ev.target) && ev.target !== inp) {
        menu.style.display = 'none';
    }
});

function addHoursToHHMM(hhmm, addHrs) {
    if (!hhmm || hhmm.indexOf(':') === -1) return '';
    var p = hhmm.split(':');
    var tot = (parseInt(p[0], 10) * 60) + parseInt(p[1], 10) + Math.round((parseFloat(addHrs) || 0) * 60);
    tot = ((tot % 1440) + 1440) % 1440;
    return String(Math.floor(tot / 60)).padStart(2, '0') + ':' + String(tot % 60).padStart(2, '0');
}

function getActiveShiftTimes(shiftCode) {
    var meta = document.getElementById('attGridMeta');
    var defSh = (shiftCode || (meta ? meta.getAttribute('data-shift') : '') || $('#current_shift').val() || 'A').toUpperCase();
    var qIn  = (document.getElementById('att_quick_in') || {}).value || '';
    var qOut = (document.getElementById('att_quick_out') || {}).value || '';
    var base = ATT_SHIFT_TIME[defSh] || { in: '08:00', out: '16:00' };
    if (!shiftCode && qIn && qOut) return { in: qIn, out: qOut, shift: defSh };
    return { in: base.in, out: base.out, shift: defSh };
}

function syncQuickTimeHeader() {
    var meta = document.getElementById('attGridMeta');
    if (!meta) return;
    var sh = (meta.getAttribute('data-shift') || 'A').toUpperCase();
    var st = ATT_SHIFT_TIME[sh] || { in: '08:00', out: '16:00' };
    if (document.getElementById('att_quick_in') && !document.getElementById('att_quick_in').value) {
        document.getElementById('att_quick_in').value = st.in;
    }
    if (document.getElementById('att_quick_out') && !document.getElementById('att_quick_out').value) {
        document.getElementById('att_quick_out').value = st.out;
    }
}

window.fillRowShiftTime = function(day, statusVal, forceOverwrite) {
    var v = String(statusVal || '').trim().toUpperCase();
    var inEl  = document.getElementById('intime_' + day);
    var outEl = document.getElementById('outtime_' + day);
    var shEl  = document.getElementById('shift_' + day);
    var otEl  = document.getElementById('otentry_' + day);
    var hrEl  = document.getElementById('sysHrs_' + day);
    var mnEl  = document.getElementById('sysMin_' + day);
    if (!inEl || !outEl) return;

    var rowSh = shEl && shEl.value ? shEl.value.trim().toUpperCase() : '';
    var st = getActiveShiftTimes(rowSh || null);
    if (shEl && !shEl.value) shEl.value = st.shift;

    if (v === 'P') {
        if (forceOverwrite || !inEl.value) inEl.value = st.in;
        var otH = parseFloat(otEl ? otEl.value : 0) || 0;
        if (forceOverwrite || !outEl.value) outEl.value = otH > 0 ? addHoursToHHMM(st.out, otH) : st.out;
        var mins = diffMinutes(inEl.value, outEl.value);
        if (mnEl) mnEl.value = mins > 0 ? mins : '';
        if (hrEl) hrEl.value = mins > 0 ? toHours(mins) : '';
    } else if (v === 'HA') {
        if (forceOverwrite || !inEl.value) inEl.value = st.in;
        if (forceOverwrite || !outEl.value) outEl.value = addHoursToHHMM(inEl.value, 4);
        var minsH = diffMinutes(inEl.value, outEl.value);
        if (mnEl) mnEl.value = minsH > 0 ? minsH : 240;
        if (hrEl) hrEl.value = minsH > 0 ? toHours(minsH) : 4;
    } else if (v === 'H') {
        inEl.value = ''; outEl.value = '';
        if (hrEl) hrEl.value = 8;
        if (mnEl) mnEl.value = 480;
    } else if (['A','R','L','S','CL','SL','EL','OL',''].indexOf(v) !== -1) {
        inEl.value = ''; outEl.value = '';
        if (otEl) otEl.value = '';
        if (hrEl) hrEl.value = '';
        if (mnEl) mnEl.value = '';
    }
};

window.setRowQuickStatus = function(day, statusVal) {
    var el = document.getElementById('dayentry_' + day);
    if (!el) return;
    el.value = statusVal;
    applyColorByStatus('#dayentry_' + day, statusVal);
    fillRowShiftTime(day, statusVal, true);
    recalcTotals();
    addPresent();
};

window.applyTimeToAllPresent = function() {
    document.querySelectorAll('#dis_output tr.att-day-row').forEach(function(tr){
        var d = parseInt(tr.getAttribute('data-day'), 10);
        var v = String((document.getElementById('dayentry_' + d) || {}).value || '').trim().toUpperCase();
        if (v === 'P' || v === 'HA') {
            fillRowShiftTime(d, v, true);
        }
    });
    recalcTotals();
};

function updateEmpStripUI(e) {
    if (!e) { $('#attEmpStrip').hide(); return; }
    $('#st_name').text(e.name + ' (' + e.emp_code + ')');
    $('#st_dept').text((e.dname || '-') + (e.rname ? (' / ' + e.rname) : ''));
    $('#st_unit').text(e.company_role || '-');
    $('#st_shift').text((e.current_shift || 'A') + ' • ' + (e.shift_status || 'General'));
    $('#st_hrs').text((e.working_hr || '8') + ' hrs (Rest: ' + (e.restday || 'Sun') + ')');
    $('#st_ot').text(e.get_overtime || 'No');
    $('#attEmpStrip').css('display', 'grid');
}

window.onAttEmpPicked = function(empCode) {
    var e = ATT_EMP_MAP[empCode];
    if (!e) { updateEmpStripUI(null); return; }
    $('#erp_id').val(e.id);
    $('#emp_id').val(e.emp_code);
    $('#bio_id').val(e.bio_code);
    $('#emp_name').val(e.name);
    $('#emp_dept').val(e.dname);
    $('#emp_des').val(e.rname);
    $('#company_role').val(e.company_role);
    $('#get_overtime').val(e.get_overtime);
    $('#working_hrs').val(e.working_hr);
    $('#shift_status').val(e.shift_status);
    $('#current_shift').val(e.current_shift);
    updateEmpStripUI(e);
    $('#get_employee_attendance_date_wise').click();
};

window.toggleCsvPanel = function() {
    $('#csv_section').slideToggle(150);
};

window.applyColorByStatus = function(id2, val2) {
    val2 = String(val2 || '').trim().toUpperCase();
    if (val2 === 'P') $(id2).css({'background-color':'#16a34a','color':'#fff','font-weight':'800'});
    else if (val2 === 'HA') $(id2).css({'background-color':'#d97706','color':'#fff','font-weight':'800'});
    else if (val2 === 'A' || val2 === 'L') $(id2).css({'background-color':'#dc2626','color':'#fff','font-weight':'800'});
    else if (val2 === 'H') $(id2).css({'background-color':'#eab308','color':'#111','font-weight':'800'});
    else if (val2 === 'S') $(id2).css({'background-color':'#2563eb','color':'#fff','font-weight':'800'});
    else if (val2 === 'HL') $(id2).css({'background-color':'#db2777','color':'#fff','font-weight':'800'});
    else if (['R','SL','CL','EL','OL','T'].indexOf(val2) !== -1) $(id2).css({'background-color':'#7c3aed','color':'#fff','font-weight':'800'});
    else $(id2).css({'background-color':'','color':'','font-weight':''});
};

window.applyShiftByInTime = function(day, inTime) {
    if (!inTime || inTime === '00:00') return;
    var parts = inTime.split(':');
    if (parts.length < 2) return;
    var hour = parseInt(parts[0], 10);
    if (isNaN(hour)) return;
    var shift = (hour >= 18) ? 'B' : 'A';
    var shiftId = '#shift_' + day;
    if ($(shiftId).length) $(shiftId).val(shift);
};

window.quickFillAtt = function(mode) {
    var meta = document.getElementById('attGridMeta');
    if (!meta) return;
    var defShift = (meta.getAttribute('data-shift') || 'A').toUpperCase();
    var y = parseInt(meta.getAttribute('data-year') || 0);
    var m = parseInt(meta.getAttribute('data-month') || 0);
    var maxDay = parseInt(meta.getAttribute('data-days') || 31);

    var now = new Date();
    var limitDay = maxDay;
    if (mode === 'today' && y === now.getFullYear() && m === (now.getMonth() + 1)) {
        limitDay = now.getDate();
    }

    var stObj = getActiveShiftTimes(null);

    document.querySelectorAll('#dis_output tr.att-day-row').forEach(function(tr){
        var d = parseInt(tr.getAttribute('data-day'));
        var isRest = (tr.getAttribute('data-isrest') === '1');
        var dayEl = document.getElementById('dayentry_' + d);
        var otEl  = document.getElementById('otentry_' + d);
        var inEl  = document.getElementById('intime_' + d);
        var outEl = document.getElementById('outtime_' + d);
        var shEl  = document.getElementById('shift_' + d);
        var hrEl  = document.getElementById('sysHrs_' + d);
        var mnEl  = document.getElementById('sysMin_' + d);

        if (mode === 'clear') {
            if (dayEl) { dayEl.value = ''; applyColorByStatus('#dayentry_' + d, ''); }
            if (otEl)  otEl.value = '';
            if (inEl)  inEl.value = '';
            if (outEl) outEl.value = '';
            if (hrEl)  hrEl.value = '';
            if (mnEl)  mnEl.value = '';
            return;
        }
        if (d > limitDay) return;

        var st = isRest ? 'R' : 'P';
        if (dayEl) { dayEl.value = st; applyColorByStatus('#dayentry_' + d, st); }
        if (shEl)  shEl.value = defShift;
        if (!isRest) {
            if (inEl)  inEl.value  = stObj.in;
            if (outEl) outEl.value = stObj.out;
            var mins = diffMinutes(stObj.in, stObj.out);
            if (mnEl) mnEl.value = mins || '';
            if (hrEl) hrEl.value = mins ? toHours(mins) : '';
        } else {
            if (inEl)  inEl.value = '';
            if (outEl) outEl.value = '';
            if (mnEl)  mnEl.value = '';
            if (hrEl)  hrEl.value = '';
        }
    });
    addPresent();
    recalcTotals();
};

window.downloadSampleAttCsv = function() {
    var bio = ($('#bio_id').val() || $('#emp_id').val() || '1001').trim();
    var y = $('#year_search').val() || '<?php echo $year; ?>';
    var m = String($('#month_search').val() || '<?php echo $month; ?>').padStart(2, '0');
    var lines = ['Employee Code,Date,Status,In Time,Out Time,Duration,OT,MIN'];
    for (var d = 1; d <= 5; d++) {
        var dd = String(d).padStart(2, '0');
        lines.push(bio + ',' + dd + '-' + m + '-' + y + ',P,08:00,16:00,8,0,480');
    }
    var blob = new Blob([lines.join('\n')], { type: 'text/csv;charset=utf-8;' });
    var url = URL.createObjectURL(blob);
    var a = document.createElement('a');
    a.href = url;
    a.download = 'sample_attendance_' + bio + '_' + y + '_' + m + '.csv';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
};

window.readCSV = function() {
    var year_search  = document.getElementById('year_search').value;
    var month_search = document.getElementById('month_search').value;
    var bio_id = ($('#bio_id').val() || '').trim();
    var emp_id = ($('#emp_id').val() || '').trim();
    var fileInput = document.getElementById('csvFile');

    if (!emp_id && !bio_id) { alert('Please select an Employee first.'); return; }
    if (!fileInput.files.length) { alert('Please select a CSV file.'); return; }

    var reader = new FileReader();
    reader.onload = function (e) {
        var rows = e.target.result.split(/\r?\n/).filter(function(r){ return r.trim() !== ''; });
        if (rows.length < 2) { alert('CSV file is empty.'); return; }

        var headers = rows[0].split(',').map(function(h){ return h.trim().toLowerCase(); });
        var idxEmpCode  = headers.findIndex(function(h){ return h.includes('employee') || h.includes('bio') || h === 'code' || h === 'emp_code'; });
        var idxDate     = headers.findIndex(function(h){ return h.includes('date'); });
        var idxStatus   = headers.findIndex(function(h){ return h.includes('status'); });
        var idxIn       = headers.findIndex(function(h){ return h.includes('in time') || h === 'in'; });
        var idxOut      = headers.findIndex(function(h){ return h.includes('out time') || h === 'out'; });
        var idxDuration = headers.findIndex(function(h){ return h.includes('duration') || h.includes('hrs'); });
        var idxOt       = headers.findIndex(function(h){ return h === 'ot' || h.includes('overtime'); });
        var idxMin      = headers.findIndex(function(h){ return h.includes('min'); });

        if (idxEmpCode === -1 || idxDate === -1 || idxStatus === -1) {
            alert('CSV must contain columns: Employee Code, Date, Status (plus optional In Time, Out Time, OT, MIN).');
            return;
        }

        var data = [];
        for (var r = 1; r < rows.length; r++) {
            var cols = rows[r].split(',');
            if (!cols[idxDate]) continue;
            var csvCode = (cols[idxEmpCode] || '').trim();
            if (csvCode !== bio_id && csvCode !== emp_id) continue; // skip other employees in multi-emp CSV

            var dateStr = cols[idxDate].trim();
            var day = 0, month = 0, year = 0;
            if (/^\d{4}-\d{2}-\d{2}$/.test(dateStr)) {
                var p = dateStr.split('-');
                year = parseInt(p[0], 10); month = parseInt(p[1], 10); day = parseInt(p[2], 10);
            } else {
                var p = dateStr.split(/[-\/]/);
                if (p.length !== 3) continue;
                day = parseInt(p[0], 10); month = parseInt(p[1], 10); year = parseInt(p[2], 10);
            }
            if (!day || !month || !year) continue;

            data.push({
                dateStr: dateStr, day: day, month: month, year: year,
                dateObj: new Date(year, month - 1, day),
                status: (cols[idxStatus] || '').trim().toUpperCase(),
                inTime: idxIn >= 0 && cols[idxIn] ? cols[idxIn].trim().substring(0, 5) : '',
                outTime: idxOut >= 0 && cols[idxOut] ? cols[idxOut].trim().substring(0, 5) : '',
                duration: idxDuration >= 0 && cols[idxDuration] ? cols[idxDuration].trim() : '0',
                rowOT: idxOt >= 0 && cols[idxOt] ? cols[idxOt].trim() : '0',
                rowMin: idxMin >= 0 && cols[idxMin] ? cols[idxMin].trim() : '0'
            });
        }

        if (!data.length) {
            alert('No rows matched Bio ID (' + bio_id + ') or Emp Code (' + emp_id + ') in this CSV.');
            return;
        }
        data.sort(function(a, b){ return a.dateObj - b.dateObj; });

        var matchedCnt = 0;
        var table = '<table class="att-tbl"><thead><tr><th>Date</th><th>Status</th><th>In</th><th>Out</th><th>OT</th><th>MIN</th><th>Result</th></tr></thead><tbody>';
        data.forEach(function(row){
            var match = (row.month == month_search && row.year == year_search);
            if (match) {
                matchedCnt++;
                var dv = row.status;
                if (dv === 'WO' || dv === 'WOP') dv = 'R';
                var dayId = '#dayentry_' + row.day;
                if ($(dayId).length) { $(dayId).val(dv); applyColorByStatus(dayId, dv); }
                if ($('#otentry_' + row.day).length) $('#otentry_' + row.day).val(row.status === 'WOP' ? '12' : (parseFloat(row.rowOT) > 0 ? row.rowOT : ''));
                if ($('#intime_' + row.day).length && row.inTime) { $('#intime_' + row.day).val(row.inTime); applyShiftByInTime(row.day, row.inTime); }
                if ($('#outtime_' + row.day).length && row.outTime) $('#outtime_' + row.day).val(row.outTime);
                if ($('#mcMin_' + row.day).length && parseInt(row.rowMin) > 0) $('#mcMin_' + row.day).val(row.rowMin);
                var mins = diffMinutes(row.inTime, row.outTime);
                if (mins > 0) {
                    if ($('#sysMin_' + row.day).length) $('#sysMin_' + row.day).val(mins);
                    if ($('#sysHrs_' + row.day).length) $('#sysHrs_' + row.day).val(toHours(mins));
                }
            }
            table += '<tr><td>' + row.dateStr + '</td><td><strong>' + row.status + '</strong></td><td>' + row.inTime + '</td><td>' + row.outTime + '</td><td>' + row.rowOT + '</td><td>' + row.rowMin + '</td><td style="font-weight:700;color:' + (match ? '#16a34a' : '#dc2626') + ';">' + (match ? 'Filled ✓' : 'Other Month') + '</td></tr>';
        });
        table += '</tbody></table>';
        document.getElementById('csv_result').innerHTML = '<div style="font-size:12px;font-weight:800;color:#16a34a;margin-bottom:6px;">Matched & filled ' + matchedCnt + ' day(s) into the grid below. Click Save Attendance to save!</div>' + table;
        addPresent();
        recalcTotals();
    };
    reader.readAsText(fileInput.files[0]);
};

function addPresent() {
    var total = 0;
    document.querySelectorAll('.emp_entry_at').forEach(function(input){
        var val = input.value.trim().toUpperCase();
        if (!val) return;
        if (['P','H','S','R','SL','CL','EL','OL','1'].indexOf(val) !== -1) total += 1;
        else if (['HA','HL'].indexOf(val) !== -1) total += 0.5;
    });
    var el = document.getElementById('showTotalPresent');
    if (el) el.innerText = total;
}

function toMinutes(h) { h = parseFloat(h); return isNaN(h) ? 0 : Math.round(h * 60); }
function toHours(m)   { m = parseInt(m, 10); return isNaN(m) ? 0 : +(m / 60).toFixed(2); }
function diffMinutes(inT, outT) {
    if (!inT || !outT) return 0;
    var i = new Date('1970-01-01T' + inT + ':00');
    var o = new Date('1970-01-01T' + outT + ':00');
    if (isNaN(i.getTime()) || isNaN(o.getTime())) return 0;
    if (o < i) o.setDate(o.getDate() + 1);
    return Math.round((o - i) / 60000);
}

function recalcTotals() {
    var th = 0, tm = 0, tmc = 0;
    document.querySelectorAll('.sysHrs').forEach(function(e){ var v = parseFloat(e.value); if (!isNaN(v)) th += v; });
    document.querySelectorAll('.sysMin').forEach(function(e){ var v = parseInt(e.value, 10); if (!isNaN(v)) tm += v; });
    document.querySelectorAll('.mcMin').forEach(function(e){ var v = parseInt(e.value, 10); if (!isNaN(v)) tmc += v; });
    var hEl = document.getElementById('showTotalsysHrs'); if (hEl) hEl.innerText = th.toFixed(2);
    var mEl = document.getElementById('showTotalsysMin'); if (mEl) mEl.innerText = tm;
    var dEl = document.getElementById('showTotalsysMinDay'); if (dEl) dEl.innerText = (tm / 60 / 8).toFixed(1);
    var cEl = document.getElementById('showTotalmcMin'); if (cEl) cEl.innerText = tmc;
}

document.addEventListener('input', function(e) {
    if (!e.target || !e.target.id || e.target.id.indexOf('_') === -1) return;
    var i = e.target.id.split('_')[1];

    if (e.target.classList.contains('sysHrs')) {
        var m = toMinutes(e.target.value);
        if (document.getElementById('sysMin_' + i)) document.getElementById('sysMin_' + i).value = m || '';
        recalcTotals();
    } else if (e.target.classList.contains('sysMin')) {
        var h = toHours(e.target.value);
        if (document.getElementById('sysHrs_' + i)) document.getElementById('sysHrs_' + i).value = h || '';
        recalcTotals();
    } else if (e.target.classList.contains('mcMin')) {
        recalcTotals();
    } else if (e.target.classList.contains('intime') || e.target.classList.contains('outtime')) {
        var inT  = (document.getElementById('intime_' + i) || {}).value || '';
        var outT = (document.getElementById('outtime_' + i) || {}).value || '';
        var mins = diffMinutes(inT, outT);
        if (document.getElementById('sysMin_' + i)) document.getElementById('sysMin_' + i).value = mins > 0 ? mins : '';
        if (document.getElementById('sysHrs_' + i)) document.getElementById('sysHrs_' + i).value = mins > 0 ? toHours(mins) : '';
        recalcTotals();
    } else if (e.target.classList.contains('emp_entry_at')) {
        var v = e.target.value.trim().toUpperCase();
        applyColorByStatus('#' + e.target.id, v);
        fillRowShiftTime(i, v, false);
        recalcTotals();
        addPresent();
    } else if (e.target.classList.contains('emp_entry_ot')) {
        var stVal = String((document.getElementById('dayentry_' + i) || {}).value || '').trim().toUpperCase();
        if (stVal === 'P') {
            fillRowShiftTime(i, 'P', true);
            recalcTotals();
        }
    } else if (e.target.classList.contains('shift')) {
        var shCode = e.target.value.trim().toUpperCase();
        var stVal2 = String((document.getElementById('dayentry_' + i) || {}).value || '').trim().toUpperCase();
        if (ATT_SHIFT_TIME[shCode] && (stVal2 === 'P' || stVal2 === 'HA')) {
            fillRowShiftTime(i, stVal2, true);
            recalcTotals();
        }
    }
});

// Auto-populate Quick Time Header whenever attendance sheet finishes loading
$(document).ajaxComplete(function(event, xhr, settings) {
    if (settings && settings.url && settings.url.indexOf('get_employee_attendance_date_wise') !== -1) {
        syncQuickTimeHeader();
    }
});
</script>

<?php $this->load->view('js/hr_js'); ?>
