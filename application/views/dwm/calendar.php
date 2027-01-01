<?php $ym = $ym ?? date('Y-m'); ?>
<style>
.fcal-wrap { padding: 12px 14px 28px; color: var(--erp-text); }
.fcal-top {
    display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px;
    background: var(--erp-surface); border: 1px solid var(--erp-border); border-left: 4px solid #e37209;
    border-radius: 12px; padding: 11px 16px; margin-bottom: 10px; box-shadow: var(--erp-shadow);
}
.fcal-top h4 { margin: 0; font-size: 16.5px; font-weight: 800; color: var(--erp-text-strong); }
.fcal-top p  { margin: 1px 0 0; font-size: 11.5px; color: var(--erp-text-muted); }

.fcal-filters {
    display: flex; flex-wrap: wrap; align-items: center; gap: 7px;
    background: var(--erp-surface); border: 1px solid var(--erp-border);
    border-radius: 10px; padding: 8px 12px; margin-bottom: 12px; box-shadow: var(--erp-shadow);
}
.fcal-chk {
    display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 999px;
    border: 1px solid var(--erp-border-strong); background: var(--erp-surface-raised);
    font-size: 11.5px; font-weight: 700; color: var(--erp-text-strong); cursor: pointer; margin: 0; user-select: none;
    transition: all .15s ease;
}
.fcal-chk input { width: 14px; height: 14px; cursor: pointer; margin: 0; }
.fcal-dot { width: 9px; height: 9px; border-radius: 50%; display: inline-block; }

.fcal-layout { display: grid; grid-template-columns: minmax(0, 1fr) 320px; gap: 12px; align-items: start; margin-bottom: 14px; }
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
    transition: border-color .15s, box-shadow .15s; display: flex; flex-direction: column; gap: 2.5px;
}
.fcal-cell:hover { border-color: #e37209; }
.fcal-cell.empty { background: transparent; border-color: transparent; cursor: default; }
.fcal-cell.today { border: 2px solid #e37209; background: rgba(227,114,9,0.06); }
.fcal-cell.selected { box-shadow: 0 0 0 2px rgba(2,132,199,0.45); border-color: #0284c7; }
.fcal-daynum {
    display: flex; justify-content: space-between; align-items: center;
    font-size: 11.5px; font-weight: 800; color: var(--erp-text-strong); margin-bottom: 1px;
}
.fcal-nav-btn {
    background: var(--erp-surface-2); color: var(--erp-text-strong); border: 1px solid var(--erp-border-strong);
    border-radius: 7px; padding: 4px 11px; font-size: 12px; font-weight: 700; cursor: pointer; transition: all .15s;
}
.fcal-nav-btn:hover { background: #e37209 !important; color: #ffffff !important; border-color: #e37209 !important; }
.fcal-nav-btn.tg { background: #0284c7; color: #ffffff; border-color: #0284c7; }
.fcal-nav-btn.tg:hover { background: #0369a1 !important; border-color: #0369a1 !important; }

.fcal-kpis { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 8px; margin-bottom: 10px; }
@media (max-width: 1100px) { .fcal-kpis { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
@media (max-width: 600px)  { .fcal-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
.fcal-kpi {
    background: var(--erp-surface); border: 1px solid var(--erp-border); border-left: 3px solid #e37209;
    border-radius: 9px; padding: 7px 10px; box-shadow: var(--erp-shadow);
}
.fcal-kpi .kl { font-size: 9.8px; font-weight: 800; text-transform: uppercase; color: var(--erp-text-muted); }
.fcal-kpi .kv { font-size: 15px; font-weight: 800; color: var(--erp-text-strong); margin-top: 2px; }
.fcal-kpi .ks { font-size: 10px; color: var(--erp-text-muted); }

.fcal-chip {
    font-size: 10px; font-weight: 700; line-height: 1.3; padding: 2px 5px; border-radius: 4px;
    white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
}
/* High-Contrast Dark Theme Chips (Default) */
.fcal-chip.dwm_w      { background: rgba(147,51,234,0.28); color: #e9d5ff; border: 1px solid rgba(192,132,252,0.35); }
.fcal-chip.dwm_m      { background: rgba(147,51,234,0.34); color: #f3e8ff; border: 1px solid rgba(192,132,252,0.45); }
.fcal-chip.reminder   { background: rgba(14,165,233,0.24); color: #bae6fd; }
.fcal-chip.cal        { background: rgba(236,72,153,0.26); color: #fbcfe8; }
.fcal-chip.dispatch   { background: rgba(6,182,212,0.24);  color: #a5f3fc; }
.fcal-chip.purchase   { background: rgba(59,130,246,0.26); color: #bfdbfe; }
.fcal-chip.sale       { background: rgba(16,185,129,0.26); color: #a7f3d0; }
.fcal-chip.production { background: rgba(234,88,12,0.28);  color: #fed7aa; }
.fcal-chip.scrap      { background: rgba(245,158,11,0.28); color: #fde68a; }
.fcal-chip.breakdown  { background: rgba(239,68,68,0.28);  color: #fecaca; }
.fcal-chip.gatepass   { background: rgba(20,184,166,0.26); color: #99f6e4; border: 1px solid rgba(45,212,191,0.4); }

/* High-Contrast Light Theme Chips */
html[data-theme="light"] .fcal-chip.dwm_w      { background: #f3e8ff; color: #581c87; border: 1px solid #d8b4fe; }
html[data-theme="light"] .fcal-chip.dwm_m      { background: #ede9fe; color: #4c1d95; border: 1px solid #c4b5fd; }
html[data-theme="light"] .fcal-chip.reminder   { background: #e0f2fe; color: #0369a1; }
html[data-theme="light"] .fcal-chip.cal        { background: #fce7f3; color: #9d174d; }
html[data-theme="light"] .fcal-chip.dispatch   { background: #cffafe; color: #0e7490; }
html[data-theme="light"] .fcal-chip.purchase   { background: #dbeafe; color: #1d4ed8; }
html[data-theme="light"] .fcal-chip.sale       { background: #d1fae5; color: #047857; }
html[data-theme="light"] .fcal-chip.production { background: #ffedd5; color: #9a3412; }
html[data-theme="light"] .fcal-chip.scrap      { background: #fef3c7; color: #92400e; }
html[data-theme="light"] .fcal-chip.breakdown  { background: #fee2e2; color: #b91c1c; }
html[data-theme="light"] .fcal-chip.gatepass   { background: #ccfbf1; color: #0f766e; border: 1px solid #5eead4; }

.fcal-chip.done       { opacity: 0.6; text-decoration: line-through; }
.fcal-chip.ovd-alert  { background: rgba(239,68,68,0.34) !important; color: #fecaca !important; border: 1px solid rgba(248,113,113,0.75) !important; font-weight: 800; }
.fcal-chip.due-warn   { background: rgba(245,158,11,0.30) !important; color: #fde68a !important; border: 1px solid rgba(251,191,36,0.65) !important; font-weight: 800; }
html[data-theme="light"] .fcal-chip.ovd-alert { background: #fee2e2 !important; color: #991b1b !important; border: 1px solid #f87171 !important; }
html[data-theme="light"] .fcal-chip.due-warn  { background: #fef3c7 !important; color: #92400e !important; border: 1px solid #fbbf24 !important; }
.fcal-cell.has-ovd    { border-color: rgba(239,68,68,0.65); background: rgba(239,68,68,0.06); }
.fcal-cell.has-warn   { border-color: rgba(245,158,11,0.55); }
.fcal-attn-bar {
    display: none; flex-wrap: wrap; align-items: center; gap: 6px;
    background: rgba(239,68,68,0.10); border: 1px solid rgba(239,68,68,0.40); border-left: 4px solid #ef4444;
    border-radius: 10px; padding: 8px 12px; margin-bottom: 12px;
}
html[data-theme="light"] .fcal-attn-bar { background: #fef2f2; border-color: #fca5a5; }
.fcal-attn-pill {
    display: inline-flex; align-items: center; gap: 4px; padding: 3px 9px; border-radius: 999px;
    font-size: 11px; font-weight: 800; cursor: pointer; text-decoration: none !important;
}
.fcal-attn-pill.red   { background: rgba(239,68,68,0.22); color: #fecaca; border: 1px solid rgba(248,113,113,0.55); }
.fcal-attn-pill.amber { background: rgba(245,158,11,0.22); color: #fde68a; border: 1px solid rgba(251,191,36,0.55); }
html[data-theme="light"] .fcal-attn-pill.red   { background: #fee2e2; color: #991b1b; border-color: #f87171; }
html[data-theme="light"] .fcal-attn-pill.amber { background: #fef3c7; color: #92400e; border-color: #fbbf24; }

.fcal-side-title { font-size: 13.5px; font-weight: 800; color: var(--erp-text-strong); margin-bottom: 8px; display: flex; justify-content: space-between; align-items: center; }
.fcal-ev-row {
    display: flex; align-items: flex-start; justify-content: space-between; gap: 6px;
    padding: 5px 8px; border-radius: 7px; border: 1px solid var(--erp-border);
    background: var(--erp-surface-raised); margin-bottom: 4px; font-size: 11.5px;
}

/* Analytics Summary Cards + Date-Wise Chart */
.fcal-stat-grid {
    display: grid; grid-template-columns: repeat(auto-fit, minmax(205px, 1fr)); gap: 10px; margin-bottom: 12px;
}
.fcal-stat-box {
    background: var(--erp-surface-raised); border: 1px solid var(--erp-border); border-left: 4px solid #e37209;
    border-radius: 10px; padding: 9px 12px;
}
.fcal-stat-hd { display: flex; justify-content: space-between; align-items: center; font-size: 11px; font-weight: 800; text-transform: uppercase; color: var(--erp-text-muted); }
.fcal-stat-tot { font-size: 17px; font-weight: 800; color: var(--erp-text-strong); margin: 3px 0 5px; }
.fcal-stat-meta { display: grid; grid-template-columns: repeat(3, 1fr); gap: 4px; font-size: 10px; border-top: 1px dashed var(--erp-border); padding-top: 5px; }
.fcal-stat-meta div strong { display: block; font-size: 11px; color: var(--erp-text-strong); }
.fcal-stat-meta div span   { color: var(--erp-text-muted); }
</style>

<div class="main-content fcal-wrap">
    <div class="fcal-top">
        <div>
            <h4>📅 Factory Calendar &amp; Date-Wise Analytics</h4>
            <p>Check any layer below to view Purchase, Sale, Production, Scrap, Breakdown &amp; DWM on calendar dates + live graph</p>
        </div>
        <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
            <button type="button" class="fcal-nav-btn" onclick="fcalShift(-1)">&laquo; Prev</button>
            <strong id="fcalMonthLabel" style="min-width:130px; text-align:center; font-size:14px; color:var(--erp-text-strong);">Loading...</strong>
            <button type="button" class="fcal-nav-btn" onclick="fcalShift(1)">Next &raquo;</button>
            <button type="button" class="fcal-nav-btn" onclick="fcalGoToday()">Today</button>
            <button type="button" class="fcal-nav-btn tg" onclick="fcalSendTelegram(this)" title="Send Today's Calendar, DWM &amp; Factory Summary to Telegram now">📲 Telegram Summary</button>
        </div>
    </div>

    <!-- Interactive Layer Checkboxes -->
    <div class="fcal-filters">
        <span style="font-size:11px; font-weight:800; text-transform:uppercase; color:var(--erp-text-muted); margin-right:4px;">Show Layers:</span>
        <label class="fcal-chk"><input type="checkbox" class="fcal-layer-cb" value="dwm" checked onchange="fcalApplyFilters()"><i class="fcal-dot" style="background:#7c3aed;"></i> DWM</label>
        <label class="fcal-chk"><input type="checkbox" class="fcal-layer-cb" value="reminder" checked onchange="fcalApplyFilters()"><i class="fcal-dot" style="background:#0284c7;"></i> Reminders / Cal / PM / License</label>
        <label class="fcal-chk"><input type="checkbox" class="fcal-layer-cb" value="purchase" checked onchange="fcalApplyFilters()"><i class="fcal-dot" style="background:#2563eb;"></i> Purchase (Rs)</label>
        <label class="fcal-chk"><input type="checkbox" class="fcal-layer-cb" value="sale" checked onchange="fcalApplyFilters()"><i class="fcal-dot" style="background:#10b981;"></i> Sale (Rs)</label>
        <label class="fcal-chk"><input type="checkbox" class="fcal-layer-cb" value="production" checked onchange="fcalApplyFilters()"><i class="fcal-dot" style="background:#e37209;"></i> Production (Kg)</label>
        <label class="fcal-chk"><input type="checkbox" class="fcal-layer-cb" value="scrap" checked onchange="fcalApplyFilters()"><i class="fcal-dot" style="background:#f59e0b;"></i> Scrap (Kg)</label>
        <label class="fcal-chk"><input type="checkbox" class="fcal-layer-cb" value="breakdown" checked onchange="fcalApplyFilters()"><i class="fcal-dot" style="background:#ef4444;"></i> Breakdown</label>
        <label class="fcal-chk"><input type="checkbox" class="fcal-layer-cb" value="gatepass" checked onchange="fcalApplyFilters()"><i class="fcal-dot" style="background:#14b8a6;"></i> RGP / NRGP</label>
        <div style="display:inline-flex; gap:4px; margin-left:4px;">
            <button type="button" class="btn btn-xs btn-outline-primary" style="font-size:10.5px; padding:2px 8px; border-radius:999px; font-weight:700;" onclick="fcalToggleAll(true)">Check All</button>
            <button type="button" class="btn btn-xs btn-outline-secondary" style="font-size:10.5px; padding:2px 8px; border-radius:999px; font-weight:700;" onclick="fcalToggleAll(false)">Uncheck All</button>
            <button type="button" class="btn btn-xs btn-outline-warning" style="font-size:10.5px; padding:2px 8px; border-radius:999px; font-weight:700;" onclick="if(typeof showPage==='function'){showPage('Dwm/checklist');}">☑ DWM Checklist</button>
        </div>
        <span id="fcalDailyInfo" style="margin-left:auto; font-size:11px; color:var(--erp-text-muted); font-weight:700;"></span>
    </div>

    <!-- Live Overdue / Upcoming 7-Day Attention Banner -->
    <div id="fcalAttentionBar" class="fcal-attn-bar"></div>

    <div class="fcal-layout">
        <div class="fcal-card">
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
                <div style="font-size:12px; color:var(--erp-text-muted);">Click any date on the calendar to view its details.</div>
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

    <!-- Date-Wise Graph + Total / Avg / Max / Min Summary -->
    <div class="fcal-card">
        <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:8px; margin-bottom:10px;">
            <div>
                <h5 style="margin:0; font-size:14.5px; font-weight:800; color:var(--erp-text-strong);">📊 Date-Wise Monthly Graph — Total, Avg, Max &amp; Min</h5>
                <div style="font-size:11px; color:var(--erp-text-muted);">Automatically reflects your checked layers above</div>
            </div>
            <div style="display:flex; gap:5px; flex-wrap:wrap;" id="fcalChartModeBtns">
                <button type="button" class="btn btn-xs btn-primary fcal-cm" data-mode="auto" onclick="fcalSetChartMode('auto', this)">All Checked</button>
                <button type="button" class="btn btn-xs btn-outline-secondary fcal-cm" data-mode="rs" onclick="fcalSetChartMode('rs', this)">Rs Purchase vs Sale</button>
                <button type="button" class="btn btn-xs btn-outline-secondary fcal-cm" data-mode="kg" onclick="fcalSetChartMode('kg', this)">Kg Production vs Scrap</button>
                <button type="button" class="btn btn-xs btn-outline-secondary fcal-cm" data-mode="cnt" onclick="fcalSetChartMode('cnt', this)">Breakdown, RGP/NRGP &amp; DWM</button>
            </div>
        </div>
        <div id="fcalStatsStrip" class="fcal-stat-grid"></div>
        <div id="fcalApexChart" style="min-height:270px;"></div>
    </div>
</div>

<script>
(function(){
    var curYm = "<?php echo htmlspecialchars($ym); ?>";
    var curData = null;
    var selDate = "<?php echo date('Y-m-d'); ?>";
    var chartMode = 'auto';
    var apexInst = null;
    var BASE = "<?php echo base_url('index.php/Dwm/'); ?>";

    function esc(s){ return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }

    function fmtIndNum(n, dec) {
        var num = Number(n || 0);
        var neg = num < 0 ? '-' : '';
        var fixed = Math.abs(num).toFixed(dec || 0);
        var parts = fixed.split('.');
        var intPart = parts[0];
        if (intPart.length > 3) {
            var last3 = intPart.slice(-3);
            var rest = intPart.slice(0, -3).replace(/\B(?=(\d{2})+(?!\d))/g, ',');
            intPart = rest + ',' + last3;
        }
        var out = (parts.length > 1 && dec > 0) ? (intPart + '.' + parts[1].replace(/0+$/, '')) : intPart;
        if (out.slice(-1) === '.') out = out.slice(0, -1);
        return neg + out;
    }

    function fmtInd(n, unit) {
        var isCurr = (unit === 'Rs' || unit === '₹');
        var dec = (isCurr || unit === 'BD' || unit === 'Tasks' || unit === 'GP') ? 0 : 1;
        var s = fmtIndNum(n, dec);
        if (isCurr) return 'Rs ' + s;
        return s + (unit ? ' ' + unit : '');
    }

    function getActiveLayers() {
        var map = {};
        jQuery('.fcal-layer-cb:checked').each(function(){ map[this.value] = true; });
        return map;
    }

    function eventLayer(e) {
        if (e.layer) return e.layer;
        if (e.type === 'dwm_w' || e.type === 'dwm_m') return 'dwm';
        if (e.type === 'reminder' || e.type === 'cal' || e.type === 'dispatch') return 'reminder';
        return e.type || 'reminder';
    }

    function filterEvents(evs, active) {
        var out = [];
        for (var i = 0; i < evs.length; i++) {
            if (active[eventLayer(evs[i])]) out.push(evs[i]);
        }
        return out;
    }

    function loadMonth(ym) {
        curYm = ym;
        jQuery.getJSON(BASE + 'calendar_json?ym=' + encodeURIComponent(ym), function(res) {
            if (!res || !res.ok) return;
            curData = res;
            jQuery('#fcalMonthLabel').text(res.month_label);
            jQuery('#fcalDailyInfo').text('Daily DWM: ' + (res.daily_cnt || 0) + ' tasks/day');
            if (selDate.indexOf(ym) !== 0) selDate = ym + '-01';
            fcalApplyFilters();
        });
    }

    window.fcalSendTelegram = function(btn) {
        var $b = jQuery(btn);
        $b.prop('disabled', true).text('⏳ Sending...');
        jQuery.post("<?php echo base_url('index.php/Ai_telegram/send_digest_now'); ?>", {}, function(res) {
            $b.prop('disabled', false).text('📲 Telegram Summary');
            if (res && res.ok) {
                if (typeof fun_message === 'function') fun_message('success', 'Telegram Sent', 'Today\'s Calendar & DWM summary sent! Recipients: ' + (res.telegram_sent || 0), 'toast-bottom-right');
                else alert('Telegram Summary sent! Recipients: ' + (res.telegram_sent || 0));
            } else {
                alert((res && res.error) ? res.error : 'Could not send Telegram summary (check Telegram Master Switch in AI Hub).');
            }
        }, 'json').fail(function(){
            $b.prop('disabled', false).text('📲 Telegram Summary');
        });
    };

    window.fcalApplyFilters = function() {
        if (!curData) return;
        renderAttention(curData);
        renderGrid(curData);
        selectDay(selDate);
        renderAnalytics(curData);
    };

    function renderAttention(res) {
        var attn = res.attention || [];
        var $bar = jQuery('#fcalAttentionBar');
        if (!attn.length) { $bar.hide().empty(); return; }
        var h = '<strong style="font-size:11.5px; color:#ef4444; margin-right:4px;">⚠ Action Needed (' + attn.length + '):</strong>';
        attn.slice(0, 8).forEach(function(a) {
            h += '<span class="fcal-attn-pill ' + (a.sev === 'red' ? 'red' : 'amber') + '" onclick="fcalSelectDay(\'' + esc(a.date) + '\')" title="Click to inspect ' + esc(a.date) + '">'
               + esc(a.title) + ' (' + esc(a.date.slice(8,10) + '/' + a.date.slice(5,7)) + ')</span>';
        });
        $bar.html(h).css('display', 'flex');
    }

    window.fcalToggleAll = function(state) {
        jQuery('.fcal-layer-cb').prop('checked', !!state);
        fcalApplyFilters();
    };

    window.fcalSetChartMode = function(mode, btn) {
        chartMode = mode;
        jQuery('.fcal-cm').removeClass('btn-primary').addClass('btn-outline-secondary');
        jQuery(btn).removeClass('btn-outline-secondary').addClass('btn-primary');
        if (curData) renderAnalytics(curData);
    };

    function renderGrid(res) {
        var active = getActiveLayers();
        var h = '';
        var pad = (res.first_dow || 1) - 1;
        for (var i = 0; i < pad; i++) h += '<div class="fcal-cell empty"></div>';
        for (var d = 1; d <= res.days_in_month; d++) {
            var ds = res.ym + '-' + (d < 10 ? '0' + d : d);
            var raw = (res.events && res.events[ds]) ? res.events[ds] : [];
            var evs = filterEvents(raw, active);
            var hasOvd = false, hasWarn = false;
            for (var m = 0; m < evs.length; m++) {
                if (evs[m].overdue) hasOvd = true;
                else if (evs[m].due_soon) hasWarn = true;
            }
            var cls = 'fcal-cell' + (ds === res.today ? ' today' : '') + (ds === selDate ? ' selected' : '') + (hasOvd ? ' has-ovd' : (hasWarn ? ' has-warn' : ''));
            h += '<div class="' + cls + '" data-dt="' + ds + '" onclick="fcalSelectDay(\'' + ds + '\')">';
            h += '  <div class="fcal-daynum"><span>' + d + (hasOvd ? ' <span style="color:#ef4444;font-size:10px;" title="Overdue / Open Breakdown">⚠</span>' : '') + '</span>' + (evs.length ? '<span style="font-size:9.5px;color:var(--erp-text-muted);">' + evs.length + '</span>' : '') + '</div>';
            for (var k = 0; k < Math.min(3, evs.length); k++) {
                var e = evs[k];
                var xCls = e.overdue ? ' ovd-alert' : (e.due_soon ? ' due-warn' : '');
                h += '<div class="fcal-chip ' + esc(e.type) + (e.done ? ' done' : '') + xCls + '" title="' + esc(e.title) + '">' + esc(e.title) + '</div>';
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

        var active = getActiveLayers();
        var raw = (curData && curData.events && curData.events[ds]) ? curData.events[ds] : [];
        var evs = filterEvents(raw, active);
        if (!evs.length) {
            jQuery('#fcalDayList').html('<div style="padding:14px 8px;text-align:center;font-size:12px;color:var(--erp-text-muted);">No matching records on this date for checked layers.</div>');
            return;
        }
        var h = '';
        evs.forEach(function(e) {
            var bStyle = e.overdue ? 'border-left:3px solid #ef4444;' : (e.due_soon ? 'border-left:3px solid #f59e0b;' : '');
            var xCls = e.overdue ? ' ovd-alert' : (e.due_soon ? ' due-warn' : '');
            h += '<div class="fcal-ev-row" style="' + bStyle + '">';
            h += '  <div style="min-width:0;flex:1;">';
            h += '    <div style="font-weight:700;color:var(--erp-text-strong);' + (e.done ? 'text-decoration:line-through;opacity:.6;' : '') + '">' + esc(e.title) + '</div>';
            h += '    <div style="font-size:10px;color:var(--erp-text-muted);margin-top:2px;"><span class="fcal-chip ' + esc(e.type) + xCls + '" style="display:inline-block;">' + esc(e.badge) + '</span> &nbsp;' + esc(e.dept) + (e.done ? ' • ✔ Done' : '') + '</div>';
            h += '  </div>';
            if (e.route) {
                h += '<a href="javascript:void(0)" onclick="if(typeof showPage===\'function\'){showPage(\'' + esc(e.route) + '\');}" style="font-size:10.5px;font-weight:700;color:#e37209;white-space:nowrap;">Open &rarr;</a>';
            }
            h += '</div>';
        });
        jQuery('#fcalDayList').html(h);
    }

    function renderAnalytics(res) {
        var active = getActiveLayers();
        var allSeries = res.series || {};
        var keys = [];
        if (chartMode === 'rs') keys = ['purchase', 'sale'];
        else if (chartMode === 'kg') keys = ['production', 'scrap'];
        else if (chartMode === 'cnt') keys = ['breakdown', 'gatepass', 'dwm'];
        else {
            ['purchase', 'sale', 'production', 'scrap', 'breakdown', 'gatepass', 'dwm'].forEach(function(k) {
                if (active[k] && allSeries[k]) keys.push(k);
            });
        }

        // 1. Render Total / Avg / Max / Min summary cards
        var sh = '';
        keys.forEach(function(k) {
            var s = allSeries[k];
            if (!s) return;
            sh += '<div class="fcal-stat-box" style="border-left-color:' + esc(s.color) + ';">';
            sh += '  <div class="fcal-stat-hd"><span>' + esc(s.label) + '</span><span>' + (s.active_days || 0) + ' active d</span></div>';
            sh += '  <div class="fcal-stat-tot" style="color:' + esc(s.color) + ';">' + fmtInd(s.total, s.unit) + '</div>';
            sh += '  <div class="fcal-stat-meta">';
            sh += '    <div><span>Avg/Day</span><strong>' + fmtInd(s.avg_active, s.unit) + '</strong></div>';
            sh += '    <div><span>Max' + (s.max_date ? ' (' + esc(s.max_date) + ')' : '') + '</span><strong>' + fmtInd(s.max, s.unit) + '</strong></div>';
            sh += '    <div><span>Min' + (s.min_date ? ' (' + esc(s.min_date) + ')' : '') + '</span><strong>' + fmtInd(s.min, s.unit) + '</strong></div>';
            sh += '  </div>';
            sh += '</div>';
        });
        if (!sh) sh = '<div style="font-size:12px;color:var(--erp-text-muted);">Check at least one data layer (Purchase, Sale, Production, Scrap, Breakdown or DWM) to view graph &amp; stats.</div>';
        jQuery('#fcalStatsStrip').html(sh);

        // 2. Render Date-Wise ApexChart
        var chartEl = document.getElementById('fcalApexChart');
        if (!chartEl) return;
        if (apexInst) { try { apexInst.destroy(); } catch(e){} apexInst = null; }
        chartEl.innerHTML = '';

        if (!keys.length || typeof ApexCharts === 'undefined') {
            if (typeof ApexCharts === 'undefined') {
                chartEl.innerHTML = '<div style="padding:18px;text-align:center;font-size:12px;color:var(--erp-text-muted);">Chart library loading...</div>';
            }
            return;
        }

        var isDark = document.documentElement.getAttribute('data-theme') !== 'light';
        var seriesArr = [];
        var colorsArr = [];
        keys.forEach(function(k) {
            var s = allSeries[k];
            if (!s) return;
            seriesArr.push({ name: s.label + ' (' + s.unit + ')', data: s.data || [] });
            colorsArr.push(s.color);
        });

        var opts = {
            chart: {
                type: 'bar',
                height: 280,
                background: 'transparent',
                toolbar: { show: true, tools: { download: true, selection: false, zoom: false, zoomin: false, zoomout: false, pan: false, reset: false } },
                foreColor: isDark ? '#cbd5e1' : '#334155',
            },
            theme: { mode: isDark ? 'dark' : 'light' },
            colors: colorsArr,
            series: seriesArr,
            xaxis: { categories: res.chart_labels || [], title: { text: 'Day of ' + (res.month_label || 'Month') } },
            yaxis: { labels: { formatter: function(v){ return fmtIndNum(v, 1); } } },
            plotOptions: { bar: { borderRadius: 3, columnWidth: '65%' } },
            dataLabels: { enabled: false },
            grid: { borderColor: isDark ? 'rgba(255,255,255,0.08)' : 'rgba(0,0,0,0.08)' },
            legend: { position: 'top' },
            tooltip: {
                shared: true,
                intersect: false,
                y: {
                    formatter: function(v, opts) {
                        var sName = (opts && opts.w && opts.w.globals && opts.w.globals.seriesNames && opts.w.globals.seriesNames[opts.seriesIndex]) || '';
                        var isRs = (sName.indexOf('(Rs)') !== -1 || sName.indexOf('₹') !== -1);
                        var s = fmtIndNum(v, isRs ? 0 : 1);
                        return isRs ? ('Rs ' + s) : s;
                    }
                }
            }
        };
        apexInst = new ApexCharts(chartEl, opts);
        apexInst.render();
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
