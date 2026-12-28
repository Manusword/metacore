<?php
$init_tl       = isset($tl) && is_array($tl) ? $tl : array();
$todayYmd      = date('Y-m-d');
$yesterdayYmd  = date('Y-m-d', strtotime('-1 day'));
?>
<style>
    .tld-wrap { color: var(--erp-text); padding-bottom: 40px; }
    .tld-hero {
        background: var(--erp-surface); border: 1px solid var(--erp-border);
        border-radius: 14px; padding: 15px 18px; margin-bottom: 14px;
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;
        box-shadow: var(--erp-shadow);
    }
    .tld-hero h4 { margin: 0; font-size: 18px; font-weight: 800; color: var(--erp-text-strong); display: flex; align-items: center; gap: 9px; flex-wrap: wrap; }
    .tld-hero p  { margin: 3px 0 0; font-size: 12px; color: var(--erp-text-muted); }
    .tld-live-dot {
        display: inline-flex; align-items: center; gap: 5px; padding: 2px 9px; border-radius: 999px;
        font-size: 10.5px; font-weight: 800; background: var(--erp-green-soft); color: var(--erp-green);
    }
    .tld-live-dot::before {
        content: ""; width: 7px; height: 7px; border-radius: 50%; background: #10b981;
        box-shadow: 0 0 0 3px rgba(16,185,129,0.25);
    }
    .tld-controls { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
    .tld-search {
        background: var(--erp-surface-2); border: 1px solid var(--erp-border-strong); color: var(--erp-text-strong);
        border-radius: 9px; padding: 6px 11px; font-size: 12.5px; min-width: 220px;
    }
    .tld-btn {
        display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 8px;
        font-size: 12px; font-weight: 700; text-decoration: none !important; border: 1px solid var(--erp-border-strong);
        background: var(--erp-surface-2); color: var(--erp-text-strong) !important; cursor: pointer;
    }
    .tld-btn:hover { border-color: #e37209; color: var(--erp-accent-text) !important; }
    .tld-btn.primary { background: #e37209 !important; border-color: #e37209 !important; color: #fff !important; }

    .tld-bar {
        background: var(--erp-surface); border: 1px solid var(--erp-border);
        border-radius: 13px; padding: 11px 14px; margin-bottom: 14px; box-shadow: var(--erp-shadow);
    }
    .tld-chips { display: flex; flex-wrap: wrap; gap: 7px; }
    .tld-chip {
        display: inline-flex; align-items: center; gap: 5px; padding: 5px 11px; border-radius: 999px;
        font-size: 11.5px; font-weight: 700; cursor: pointer;
        border: 1px solid var(--erp-border-strong); background: var(--erp-surface-2); color: var(--erp-text);
        transition: all .15s;
    }
    .tld-chip:hover { border-color: #e37209; color: var(--erp-accent-text); }
    .tld-chip.active { background: #e37209; border-color: #e37209; color: #fff; }
    .tld-chip .cnt {
        display: inline-flex; align-items: center; justify-content: center;
        min-width: 18px; height: 18px; padding: 0 5px; border-radius: 999px; font-size: 10px;
        background: rgba(0,0,0,0.18); color: inherit;
    }

    .tld-status-bar {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px;
        font-size: 12px; color: var(--erp-text-muted); margin-bottom: 12px; padding: 0 4px;
    }
    .tld-status-bar b { color: var(--erp-text-strong); }

    /* Timeline Date Group & Vertical Rail (Compact Rows) */
    .tld-day-group { margin-bottom: 12px; }
    .tld-day-header {
        display: inline-flex; align-items: center; gap: 8px;
        background: var(--erp-surface); border: 1px solid var(--erp-border-strong);
        border-left: 4px solid #e37209; border-radius: 8px; padding: 4px 11px; margin-bottom: 6px;
        font-size: 12px; font-weight: 800; color: var(--erp-text-strong); box-shadow: var(--erp-shadow);
    }
    .tld-day-header .dtag {
        padding: 1px 7px; border-radius: 999px; font-size: 10px; font-weight: 700;
        background: var(--erp-accent-soft); color: var(--erp-accent-text);
    }
    .tld-day-header .dcnt {
        font-size: 10.5px; font-weight: 700; color: var(--erp-text-muted);
    }
    .tld-rail {
        position: relative; padding-left: 26px;
    }
    .tld-rail::before {
        content: ""; position: absolute; left: 11px; top: 4px; bottom: 4px; width: 2px;
        background: var(--erp-border-strong);
    }
    .tld-item {
        position: relative; background: var(--erp-surface); border: 1px solid var(--erp-border);
        border-radius: 8px; padding: 5px 10px; margin-bottom: 5px; box-shadow: var(--erp-shadow);
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 6px;
        transition: border-color .15s, transform .15s;
    }
    .tld-item:hover { border-color: #e37209; transform: translateX(2px); }
    .tld-node {
        position: absolute; left: -25px; top: 7px; width: 21px; height: 21px; border-radius: 50%;
        display: flex; align-items: center; justify-content: center; font-size: 10.5px;
        color: #fff; box-shadow: 0 2px 5px rgba(0,0,0,0.22); border: 2px solid var(--erp-surface);
    }
    .tld-item-main { flex: 1; min-width: 220px; line-height: 1.25; }
    .tld-item-top {
        display: flex; flex-wrap: wrap; align-items: center; gap: 5px; margin-bottom: 1px;
        font-size: 10px;
    }
    .tld-dept-tag {
        display: inline-flex; align-items: center; padding: 1px 6px; border-radius: 999px;
        font-size: 9.5px; font-weight: 800; color: #fff; letter-spacing: .2px;
    }
    .tld-cat  { font-weight: 700; color: var(--erp-text-strong); }
    .tld-ref  { font-family: monospace; font-size: 10px; color: var(--erp-text-muted); background: var(--erp-surface-2); padding: 0 5px; border-radius: 4px; }
    .tld-time { color: var(--erp-text-muted); font-weight: 600; }
    .tld-title { font-size: 12px; font-weight: 800; color: var(--erp-text-strong); line-height: 1.2; }
    .tld-sub   { font-size: 10.8px; color: var(--erp-text); margin-top: 1px; display: inline-block; margin-right: 8px; }
    .tld-meta  { font-size: 10.5px; color: var(--erp-text-muted); margin-top: 1px; display: inline-block; }

    .tld-item-right { display: flex; align-items: center; gap: 6px; flex-shrink: 0; }
    .tld-pill {
        display: inline-flex; align-items: center; padding: 2px 7px; border-radius: 999px;
        font-size: 10px; font-weight: 800; white-space: nowrap;
    }
    .tld-pill.ok   { background: var(--erp-green-soft); color: var(--erp-green); }
    .tld-pill.warn { background: var(--erp-amber-soft); color: var(--erp-amber); }
    .tld-pill.bad  { background: var(--erp-red-soft);   color: var(--erp-red); }
    .tld-pill.info { background: var(--erp-cyan-soft);  color: var(--erp-cyan); }

    .tld-footer {
        text-align: center; padding: 20px 10px; color: var(--erp-text-muted); font-size: 12.5px;
    }
    .tld-spinner {
        display: inline-block; width: 18px; height: 18px; border: 3px solid var(--erp-border-strong);
        border-top-color: #e37209; border-radius: 50%; animation: tldSpin .75s linear infinite;
        vertical-align: middle; margin-right: 7px;
    }
    @keyframes tldSpin { to { transform: rotate(360deg); } }
</style>

<div class="main-content tld-wrap">
    <!-- Hero Header -->
    <div class="tld-hero">
        <div>
            <h4>
                <i class="i-Clock-Back text-warning"></i> Live Factory Activity Timeline
                <span class="tld-live-dot">ALL DEPARTMENTS</span>
            </h4>
            <p>Default view shows <b>Yesterday &amp; Today</b> — scroll down for Infinite Scroll history across Production, QC, Dispatch, Purchase, Store, Maintenance, Energy, Gate Pass, Accounts &amp; HR</p>
        </div>
        <div class="tld-controls">
            <input type="text" id="tlSearchInput" class="tld-search" placeholder="Search machine, customer, PO, invoice, batch...">
            <button type="button" class="tld-btn primary" onclick="tlApplyFilters()">Search</button>
            <button type="button" class="tld-btn" onclick="tlResetDefault()">Reset (Kal + Aaj)</button>
        </div>
    </div>

    <!-- Department Filter Chips -->
    <div class="tld-bar">
        <div class="tld-chips" id="tlDeptChips">
            <button type="button" class="tld-chip active" data-dept="ALL">All Departments <span class="cnt" data-cnt="ALL">0</span></button>
            <button type="button" class="tld-chip" data-dept="PRODUCTION">⚙ Production <span class="cnt" data-cnt="PRODUCTION">0</span></button>
            <button type="button" class="tld-chip" data-dept="QC">🔬 Quality / QC <span class="cnt" data-cnt="QC">0</span></button>
            <button type="button" class="tld-chip" data-dept="DISPATCH">🚚 Dispatch &amp; Sales <span class="cnt" data-cnt="DISPATCH">0</span></button>
            <button type="button" class="tld-chip" data-dept="PURCHASE">🛒 Purchase / PO <span class="cnt" data-cnt="PURCHASE">0</span></button>
            <button type="button" class="tld-chip" data-dept="STORE">📦 Store &amp; Issue <span class="cnt" data-cnt="STORE">0</span></button>
            <button type="button" class="tld-chip" data-dept="MAINTENANCE">🔧 Maintenance <span class="cnt" data-cnt="MAINTENANCE">0</span></button>
            <button type="button" class="tld-chip" data-dept="ENERGY">⚡ Energy <span class="cnt" data-cnt="ENERGY">0</span></button>
            <button type="button" class="tld-chip" data-dept="GATEPASS">🚧 Gate Pass <span class="cnt" data-cnt="GATEPASS">0</span></button>
            <button type="button" class="tld-chip" data-dept="ACCOUNTS">💰 Accounts <span class="cnt" data-cnt="ACCOUNTS">0</span></button>
            <button type="button" class="tld-chip" data-dept="HR">👥 HR &amp; Attendance <span class="cnt" data-cnt="HR">0</span></button>
        </div>
    </div>

    <!-- Loaded Range Status -->
    <div class="tld-status-bar">
        <div>Showing <b id="tlTotalEvents">0</b> activities from <b id="tlRangeLbl"><?php echo date('d M Y', strtotime($yesterdayYmd)) . ' — ' . date('d M Y', strtotime($todayYmd)); ?></b></div>
        <div>Scroll down to automatically load older factory events &darr;</div>
    </div>

    <!-- Timeline Container -->
    <div id="tlStreamContainer"></div>

    <!-- Infinite Scroll Sentinel & Loader -->
    <div id="tlSentinel" class="tld-footer">
        <div id="tlLoadingBox" style="display:none;"><span class="tld-spinner"></span> Loading older factory activities...</div>
        <div id="tlMoreBox" style="display:none;">
            <button type="button" class="tld-btn" onclick="tlLoadOlder()">Load Older Days &darr;</button>
        </div>
        <div id="tlEndBox" style="display:none; font-weight:700;">✓ Reached the beginning of factory activity history.</div>
    </div>
</div>

<script>
(function initFactoryTimeline() {
    var BASE_HOME = '<?php echo base_url("index.php/Welcome/home?"); ?>';
    var FEED_URL  = '<?php echo base_url("index.php/Welcome/timeline_feed_ajax"); ?>';
    var TODAY_YMD = '<?php echo $todayYmd; ?>';
    var YEST_YMD  = '<?php echo $yesterdayYmd; ?>';

    var state = {
        dept: 'ALL',
        q: '',
        oldestLoaded: TODAY_YMD,
        newestLoaded: TODAY_YMD,
        nextToDate: '',
        hasMore: true,
        loading: false,
        seenIds: {},
        totalCount: 0,
        deptCounts: {},
        observer: null
    };

    function esc(s) {
        return String(s == null ? '' : s)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function fmtDayLabel(ymd) {
        var d = new Date(ymd + 'T00:00:00');
        if (isNaN(d.getTime())) return { main: ymd, tag: '' };
        var opts = { day: '2-digit', month: 'short', year: 'numeric', weekday: 'short' };
        var main = d.toLocaleDateString('en-GB', opts);
        var tag = '';
        if (ymd === TODAY_YMD) tag = 'TODAY (Aaj)';
        else if (ymd === YEST_YMD) tag = 'YESTERDAY (Kal)';
        return { main: main, tag: tag };
    }

    function updateStatusUI() {
        $('#tlTotalEvents').text(state.totalCount);
        $('#tlRangeLbl').text(state.oldestLoaded + ' to ' + state.newestLoaded);
        $('#tlDeptChips .cnt[data-cnt="ALL"]').text(state.totalCount);
        $('#tlDeptChips .cnt').each(function() {
            var k = $(this).data('cnt');
            if (k !== 'ALL') $(this).text(state.deptCounts[k] || 0);
        });
        $('#tlLoadingBox').toggle(state.loading);
        $('#tlMoreBox').toggle(!state.loading && state.hasMore);
        $('#tlEndBox').toggle(!state.loading && !state.hasMore);
    }

    function renderBatch(batch, isReset) {
        var $container = $('#tlStreamContainer');
        if (isReset) {
            $container.empty();
            state.seenIds = {};
            state.totalCount = 0;
            state.deptCounts = {};
            state.newestLoaded = batch.to_date || TODAY_YMD;
            state.oldestLoaded = batch.from_date || YEST_YMD;
        } else if (batch.from_date && batch.from_date < state.oldestLoaded) {
            state.oldestLoaded = batch.from_date;
        }

        state.nextToDate = batch.next_to_date || '';
        state.hasMore = !!batch.has_more;

        var evs = batch.events || [];
        evs.forEach(function(ev) {
            if (state.seenIds[ev.id]) return;
            state.seenIds[ev.id] = true;
            state.totalCount++;
            state.deptCounts[ev.dept] = (state.deptCounts[ev.dept] || 0) + 1;

            var dayId = 'tl_day_' + ev.date.replace(/-/g, '_');
            var $dayGroup = $('#' + dayId);
            if (!$dayGroup.length) {
                var lbl = fmtDayLabel(ev.date);
                $dayGroup = $(
                    '<div class="tld-day-group" id="' + dayId + '" data-date="' + esc(ev.date) + '">' +
                        '<div class="tld-day-header">' +
                            '<span>📅 ' + esc(lbl.main) + '</span>' +
                            (lbl.tag ? '<span class="dtag">' + esc(lbl.tag) + '</span>' : '') +
                            '<span class="dcnt" data-daycnt="0">0 events</span>' +
                        '</div>' +
                        '<div class="tld-rail"></div>' +
                    '</div>'
                );
                $container.append($dayGroup);
            }

            var $rail = $dayGroup.find('.tld-rail');
            var href = BASE_HOME + (ev.route || 'Welcome/factory_dashboard');
            var itemHtml =
                '<div class="tld-item">' +
                    '<div class="tld-node" style="background:' + esc(ev.color || '#e37209') + ';">' + (ev.icon || '•') + '</div>' +
                    '<div class="tld-item-main">' +
                        '<div class="tld-item-top">' +
                            '<span class="tld-dept-tag" style="background:' + esc(ev.color || '#e37209') + ';">' + esc(ev.dept_label) + '</span>' +
                            '<span class="tld-cat">' + esc(ev.category) + '</span>' +
                            (ev.ref_no ? '<span class="tld-ref">' + esc(ev.ref_no) + '</span>' : '') +
                            '<span class="tld-time">🕒 ' + esc(ev.time) + '</span>' +
                        '</div>' +
                        '<div class="tld-title">' + esc(ev.title) + '</div>' +
                        (ev.subtitle ? '<div class="tld-sub">' + esc(ev.subtitle) + '</div>' : '') +
                        (ev.meta ? '<div class="tld-meta">' + esc(ev.meta) + '</div>' : '') +
                    '</div>' +
                    '<div class="tld-item-right">' +
                        (ev.badge_text ? '<span class="tld-pill ' + esc(ev.badge_tone || 'info') + '">' + esc(ev.badge_text) + '</span>' : '') +
                        '<a class="tld-btn" style="padding:4px 9px; font-size:11px;" href="' + href + '">Open &rarr;</a>' +
                    '</div>' +
                '</div>';
            $rail.append(itemHtml);

            var $dc = $dayGroup.find('.dcnt');
            var nc = (parseInt($dc.attr('data-daycnt'), 10) || 0) + 1;
            $dc.attr('data-daycnt', nc).text(nc + (nc === 1 ? ' event' : ' events'));
        });

        if (isReset && evs.length === 0) {
            $container.html(
                '<div class="tld-bar" style="text-align:center; padding:20px; color:var(--erp-text-muted);">' +
                    'No activity recorded for <b>Yesterday &amp; Today</b>' + (state.dept !== 'ALL' ? (' in <b>' + esc(state.dept) + '</b>') : '') + '.' +
                    (state.hasMore ? ' Scroll down or click <b>Load Older Days</b> below to see earlier records.' : '') +
                '</div>'
            );
        }

        updateStatusUI();
    }

    window.tlLoadOlder = function() {
        if (state.loading || !state.hasMore || !state.nextToDate) return;
        state.loading = true;
        updateStatusUI();

        $.post(FEED_URL, {
            to_date: state.nextToDate,
            chunk_days: 7,
            dept: state.dept,
            q: state.q
        }, function(res) {
            state.loading = false;
            if (res && typeof res === 'object') {
                // Remove empty initial placeholder if older events arrive
                if (state.totalCount === 0 && res.events && res.events.length > 0) {
                    $('#tlStreamContainer').empty();
                }
                renderBatch(res, false);
            } else {
                state.hasMore = false;
                updateStatusUI();
            }
        }, 'json').fail(function() {
            state.loading = false;
            updateStatusUI();
        });
    };

    window.tlApplyFilters = function() {
        state.q = $.trim($('#tlSearchInput').val() || '');
        state.loading = true;
        state.hasMore = true;
        updateStatusUI();

        $.post(FEED_URL, {
            from_date: YEST_YMD,
            to_date: TODAY_YMD,
            dept: state.dept,
            q: state.q
        }, function(res) {
            state.loading = false;
            if (res && typeof res === 'object') {
                renderBatch(res, true);
                // If Yesterday+Today has 0 matches for search/dept filter, auto-fetch 1 older chunk so user sees data immediately
                if ((res.events || []).length === 0 && res.has_more) {
                    tlLoadOlder();
                }
            }
        }, 'json').fail(function() {
            state.loading = false;
            updateStatusUI();
        });
    };

    window.tlResetDefault = function() {
        state.dept = 'ALL';
        state.q = '';
        $('#tlSearchInput').val('');
        $('#tlDeptChips .tld-chip').removeClass('active');
        $('#tlDeptChips .tld-chip[data-dept="ALL"]').addClass('active');
        tlApplyFilters();
    };

    // Chip click handler
    $('#tlDeptChips').off('click', '.tld-chip').on('click', '.tld-chip', function() {
        $('#tlDeptChips .tld-chip').removeClass('active');
        $(this).addClass('active');
        state.dept = $(this).data('dept') || 'ALL';
        tlApplyFilters();
    });

    // Enter key in search
    $('#tlSearchInput').off('keydown').on('keydown', function(e) {
        if (e.key === 'Enter') { e.preventDefault(); tlApplyFilters(); }
    });

    // Render server-supplied initial batch (Yesterday + Today) immediately with zero wait
    var initialData = <?php echo json_encode($init_tl); ?>;
    renderBatch(initialData, true);

    // Setup true Infinite Scroll with IntersectionObserver
    var sentinel = document.getElementById('tlSentinel');
    if (sentinel && typeof IntersectionObserver !== 'undefined') {
        state.observer = new IntersectionObserver(function(entries) {
            entries.forEach(function(entry) {
                if (entry.isIntersecting && !state.loading && state.hasMore) {
                    tlLoadOlder();
                }
            });
        }, { rootMargin: '250px 0px' });
        state.observer.observe(sentinel);
    }
})();
</script>
