<?php $ym = $ym ?? date('Y-m'); ?>
<style>
.fcal-wrap { padding: 12px 14px 28px; color: var(--erp-text); }
.fcal-top {
    display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px;
    background: var(--erp-surface); border: 1px solid var(--erp-border); border-left: 4px solid #e37209;
    border-radius: 12px; padding: 11px 16px; margin-bottom: 12px; box-shadow: var(--erp-shadow);
}
.fcal-top h4 { margin: 0; font-size: 16.5px; font-weight: 800; color: var(--erp-text-strong); }
.fcal-top p  { margin: 1px 0 0; font-size: 11.5px; color: var(--erp-text-muted); }
.fcal-legend { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; font-size: 11px; font-weight: 700; }
.fcal-dot { width: 9px; height: 9px; border-radius: 50%; display: inline-block; margin-right: 4px; }

.fcal-layout { display: grid; grid-template-columns: minmax(0, 1fr) 320px; gap: 12px; align-items: start; }
@media (max-width: 980px) { .fcal-layout { grid-template-columns: 1fr; } }

.fcal-card {
    background: var(--erp-surface); border: 1px solid var(--erp-border);
    border-radius: 12px; padding: 12px; box-shadow: var(--erp-shadow);
}
.fcal-grid { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 5px; }
.fcal-dow {
    text-align: center; font-size: 11px; font-weight: 800; text-transform: uppercase;
    color: var(--erp-text-muted); padding: 4px 0 6px;
}
.fcal-cell {
    min-height: 92px; border: 1px solid var(--erp-border); border-radius: 8px;
    background: var(--erp-surface-raised); padding: 5px 6px; cursor: pointer;
    transition: border-color .15s, box-shadow .15s; display: flex; flex-direction: column; gap: 3px;
}
.fcal-cell:hover { border-color: #e37209; }
.fcal-cell.empty { background: transparent; border-color: transparent; cursor: default; }
.fcal-cell.today { border: 2px solid #e37209; background: rgba(227,114,9,0.06); }
.fcal-cell.selected { box-shadow: 0 0 0 2px rgba(2,132,199,0.45); border-color: #0284c7; }
.fcal-daynum {
    display: flex; justify-content: space-between; align-items: center;
    font-size: 11.5px; font-weight: 800; color: var(--erp-text-strong); margin-bottom: 2px;
}
.fcal-chip {
    font-size: 10px; font-weight: 700; line-height: 1.25; padding: 2px 5px; border-radius: 4px;
    white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
}
.fcal-chip.dwm_w    { background: rgba(2,132,199,0.14); color: #0284c7; }
.fcal-chip.dwm_m    { background: rgba(124,58,237,0.14); color: #7c3aed; }
.fcal-chip.reminder { background: rgba(245,158,11,0.16); color: #d97706; }
.fcal-chip.cal      { background: rgba(239,68,68,0.14); color: #dc2626; }
.fcal-chip.dispatch { background: rgba(16,185,129,0.15); color: #059669; }
.fcal-chip.done     { opacity: 0.55; text-decoration: line-through; }

.fcal-side-title { font-size: 14px; font-weight: 800; color: var(--erp-text-strong); margin-bottom: 8px; display: flex; justify-content: space-between; align-items: center; }
.fcal-ev-row {
    display: flex; align-items: flex-start; justify-content: space-between; gap: 6px;
    padding: 6px 8px; border-radius: 7px; border: 1px solid var(--erp-border);
    background: var(--erp-surface-raised); margin-bottom: 5px; font-size: 11.8px;
}
</style>

<div class="main-content fcal-wrap">
    <div class="fcal-top">
        <div>
            <h4>📅 Factory Calendar (DWM, Reminders, Calibration &amp; Dispatch)</h4>
            <p>Click any date to see tasks or add a quick reminder — ready for Google Calendar sync later</p>
        </div>
        <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="fcalShift(-1)">&laquo; Prev</button>
            <strong id="fcalMonthLabel" style="min-width:130px; text-align:center; font-size:14px; color:var(--erp-text-strong);">Loading...</strong>
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="fcalShift(1)">Next &raquo;</button>
            <button type="button" class="btn btn-sm btn-outline-primary" onclick="fcalGoToday()">Today</button>
        </div>
    </div>

    <div class="fcal-layout">
        <div class="fcal-card">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:8px;">
                <div class="fcal-legend">
                    <span><i class="fcal-dot" style="background:#0284c7;"></i>Weekly DWM</span>
                    <span><i class="fcal-dot" style="background:#7c3aed;"></i>Monthly DWM</span>
                    <span><i class="fcal-dot" style="background:#f59e0b;"></i>Reminder</span>
                    <span><i class="fcal-dot" style="background:#dc2626;"></i>Cal / MSA</span>
                    <span><i class="fcal-dot" style="background:#059669;"></i>Dispatch Due</span>
                </div>
                <span id="fcalDailyInfo" style="font-size:11px; color:var(--erp-text-muted); font-weight:700;"></span>
            </div>
            <div class="fcal-grid">
                <div class="fcal-dow">Mon</div><div class="fcal-dow">Tue</div><div class="fcal-dow">Wed</div>
                <div class="fcal-dow">Thu</div><div class="fcal-dow">Fri</div><div class="fcal-dow">Sat</div><div class="fcal-dow">Sun</div>
            </div>
            <div class="fcal-grid" id="fcalGrid">
                <div style="grid-column:span 7; text-align:center; padding:30px; color:var(--erp-text-muted);">Loading calendar...</div>
            </div>
        </div>

        <div class="fcal-card">
            <div class="fcal-side-title">
                <span id="fcalSelTitle">Select a Date</span>
                <button type="button" class="btn btn-xs btn-outline-primary" style="font-size:10.5px; padding:2px 7px;" onclick="if(typeof openDwmModal==='function') openDwmModal();">☑ Open DWM</button>
            </div>
            <div id="fcalDayList" style="max-height:360px; overflow-y:auto; margin-bottom:10px;">
                <div style="font-size:12px; color:var(--erp-text-muted);">Click any date on the calendar to view its tasks.</div>
            </div>
            <form id="fcalAddForm" onsubmit="return fcalAddEvent(event);" style="border-top:1px solid var(--erp-border); padding-top:10px;">
                <div style="font-size:11px; font-weight:800; color:#e37209; margin-bottom:5px;">+ Quick Add Task / Reminder</div>
                <input type="hidden" name="date" id="fcal_ev_date" value="<?php echo date('Y-m-d'); ?>">
                <input type="text" name="title" id="fcal_ev_title" class="form-control form-control-sm mb-2" placeholder="e.g. Renew Factory License / Call Supplier" required>
                <div style="display:flex; gap:6px;">
                    <select name="dept" class="form-control form-control-sm">
                        <option value="General">General</option><option value="Production">Production</option>
                        <option value="QC">QC</option><option value="Maintenance">Maintenance</option>
                        <option value="Dispatch">Dispatch</option><option value="Account">Account</option><option value="HR">HR</option>
                    </select>
                    <button type="submit" class="btn btn-sm btn-primary" style="white-space:nowrap;">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
(function(){
    var curYm = "<?php echo htmlspecialchars($ym); ?>";
    var curData = null;
    var selDate = "<?php echo date('Y-m-d'); ?>";
    var BASE = "<?php echo base_url('index.php/Dwm/'); ?>";

    function esc(s){ return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }

    function loadMonth(ym) {
        curYm = ym;
        jQuery.getJSON(BASE + 'calendar_json?ym=' + encodeURIComponent(ym), function(res) {
            if (!res || !res.ok) return;
            curData = res;
            jQuery('#fcalMonthLabel').text(res.month_label);
            jQuery('#fcalDailyInfo').text('Daily DWM: ' + (res.daily_cnt || 0) + ' tasks/day (see header ☑ DWM)');
            renderGrid(res);
            if (selDate.indexOf(ym) === 0) selectDay(selDate);
            else selectDay(ym + '-01');
        });
    }

    function renderGrid(res) {
        var h = '';
        var pad = (res.first_dow || 1) - 1;
        for (var i = 0; i < pad; i++) h += '<div class="fcal-cell empty"></div>';
        for (var d = 1; d <= res.days_in_month; d++) {
            var ds = res.ym + '-' + (d < 10 ? '0' + d : d);
            var evs = (res.events && res.events[ds]) ? res.events[ds] : [];
            var cls = 'fcal-cell' + (ds === res.today ? ' today' : '') + (ds === selDate ? ' selected' : '');
            h += '<div class="' + cls + '" data-dt="' + ds + '" onclick="fcalSelectDay(\'' + ds + '\')">';
            h += '  <div class="fcal-daynum"><span>' + d + '</span>' + (evs.length ? '<span style="font-size:9.5px;color:var(--erp-text-muted);">' + evs.length + '</span>' : '') + '</div>';
            for (var k = 0; k < Math.min(3, evs.length); k++) {
                var e = evs[k];
                h += '<div class="fcal-chip ' + esc(e.type) + (e.done ? ' done' : '') + '" title="' + esc(e.title) + '">' + esc(e.title) + '</div>';
            }
            if (evs.length > 3) {
                h += '<div style="font-size:9.5px;font-weight:700;color:#e37209;">+' + (evs.length - 3) + ' more</div>';
            }
            h += '</div>';
        }
        jQuery('#fcalGrid').html(h);
    }

    function selectDay(ds) {
        selDate = ds;
        jQuery('#fcal_ev_date').val(ds);
        jQuery('.fcal-cell.selected').removeClass('selected');
        jQuery('.fcal-cell[data-dt="' + ds + '"]').addClass('selected');

        var dtObj = new Date(ds + 'T00:00:00');
        var lbl = isNaN(dtObj) ? ds : dtObj.toLocaleDateString('en-IN', { weekday:'short', day:'2-digit', month:'short', year:'numeric' });
        jQuery('#fcalSelTitle').text('📅 ' + lbl);

        var evs = (curData && curData.events && curData.events[ds]) ? curData.events[ds] : [];
        if (!evs.length) {
            jQuery('#fcalDayList').html('<div style="padding:14px 8px;text-align:center;font-size:12px;color:var(--erp-text-muted);">No special Weekly/Monthly tasks or reminders on this date.<br><small>Daily DWM tasks are in header ☑ DWM.</small></div>');
            return;
        }
        var h = '';
        evs.forEach(function(e) {
            h += '<div class="fcal-ev-row">';
            h += '  <div style="min-width:0;flex:1;">';
            h += '    <div style="font-weight:700;color:var(--erp-text-strong);' + (e.done ? 'text-decoration:line-through;opacity:.6;' : '') + '">' + esc(e.title) + '</div>';
            h += '    <div style="font-size:10px;color:var(--erp-text-muted);margin-top:2px;"><span class="fcal-chip ' + esc(e.type) + '" style="display:inline-block;">' + esc(e.badge) + '</span> &nbsp;' + esc(e.dept) + (e.done ? ' • ✔ Done' : '') + '</div>';
            h += '  </div>';
            if (e.route) {
                h += '<a href="javascript:void(0)" onclick="if(typeof showPage===\'function\'){showPage(\'' + esc(e.route) + '\');}" style="font-size:10.5px;font-weight:700;color:#e37209;white-space:nowrap;">Open &rarr;</a>';
            }
            h += '</div>';
        });
        jQuery('#fcalDayList').html(h);
    }

    window.fcalSelectDay = selectDay;
    window.fcalShift = function(delta) {
        var p = curYm.split('-');
        var d = new Date(parseInt(p[0],10), parseInt(p[1],10) - 1 + delta, 1);
        var ym = d.getFullYear() + '-' + (d.getMonth() + 1 < 10 ? '0' : '') + (d.getMonth() + 1);
        loadMonth(ym);
    };
    window.fcalGoToday = function() {
        selDate = "<?php echo date('Y-m-d'); ?>";
        loadMonth("<?php echo date('Y-m'); ?>");
    };
    window.fcalAddEvent = function(e) {
        e.preventDefault();
        jQuery.post(BASE + 'calendar_add_event', jQuery('#fcalAddForm').serialize(), function(res) {
            if (res && res.ok) {
                jQuery('#fcal_ev_title').val('');
                loadMonth(curYm);
            } else {
                alert((res && res.message) || 'Could not save');
            }
        }, 'json');
        return false;
    };

    loadMonth(curYm);
})();
</script>
