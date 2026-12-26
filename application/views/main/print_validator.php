<?php
/**
 * Universal Print Data Validation & Verification Helper (Screen-Only!)
 *
 * Usage:
 *   Optional: $pv_issues = array(
 *       array('level' => 'error'|'warn', 'section' => 'TC', 'msg' => '...', 'selector' => '#id or .class')
 *   );
 *   $this->load->view('main/print_validator', array('pv_issues' => isset($pv_issues) ? $pv_issues : array()));
 *
 * Guarantees:
 *   - All red highlights & verification banners appear ONLY on screen (@media screen).
 *   - @media print strips every highlight, outline, shadow, and banner so paper/PDF is 100% clean.
 */
$_pv_server_issues = (isset($pv_issues) && is_array($pv_issues)) ? array_values($pv_issues) : array();
?>
<style>
@media screen {
    .erp-pv-banner {
        position: fixed;
        bottom: 14px;
        right: 16px;
        z-index: 99999;
        max-width: 440px;
        font-family: 'Segoe UI', Arial, sans-serif;
        font-size: 12px;
        color: #0f172a;
        border-radius: 10px;
        box-shadow: 0 10px 30px rgba(15, 23, 42, 0.28);
        overflow: hidden;
        border: 1.5px solid #dc2626;
        background: #ffffff;
    }
    .erp-pv-banner.erp-pv-ok {
        border-color: #16a34a;
        max-width: 240px;
    }
    .erp-pv-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 8px 12px;
        background: #fef2f2;
        color: #991b1b;
        font-weight: 800;
        cursor: pointer;
        user-select: none;
    }
    .erp-pv-banner.erp-pv-ok .erp-pv-head {
        background: #f0fdf4;
        color: #166534;
        cursor: default;
        font-weight: 700;
    }
    .erp-pv-head-actions {
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .erp-pv-btn {
        border: 1px solid #fca5a5;
        background: #ffffff;
        color: #991b1b;
        font-size: 10.5px;
        font-weight: 700;
        padding: 2px 7px;
        border-radius: 5px;
        cursor: pointer;
    }
    .erp-pv-btn:hover { background: #fee2e2; }
    .erp-pv-list {
        max-height: 240px;
        overflow-y: auto;
        padding: 6px 10px 8px;
        border-top: 1px solid #fecaca;
        background: #fff;
        display: none;
    }
    .erp-pv-banner.open .erp-pv-list { display: block; }
    .erp-pv-item {
        padding: 5px 6px;
        border-bottom: 1px dashed #fee2e2;
        line-height: 1.35;
        cursor: pointer;
        border-radius: 4px;
    }
    .erp-pv-item:last-child { border-bottom: none; }
    .erp-pv-item:hover { background: #fef2f2; }
    .erp-pv-tag {
        display: inline-block;
        font-size: 9.5px;
        font-weight: 800;
        text-transform: uppercase;
        padding: 1px 5px;
        border-radius: 3px;
        background: #fee2e2;
        color: #b91c1c;
        margin-right: 5px;
    }
    .erp-pv-tag.warn {
        background: #fef3c7;
        color: #b45309;
    }
    .erp-pv-err {
        background: rgba(220, 38, 38, 0.13) !important;
        outline: 1.5px solid #dc2626 !important;
        outline-offset: -1px;
        color: #991b1b !important;
        border-radius: 2px;
        position: relative;
    }
    .erp-pv-warn {
        background: rgba(217, 119, 6, 0.13) !important;
        outline: 1.5px dashed #d97706 !important;
        outline-offset: -1px;
        color: #92400e !important;
        border-radius: 2px;
    }
    .erp-pv-pulse {
        animation: erpPvPulse 0.9s ease-in-out 2;
    }
    @keyframes erpPvPulse {
        0%, 100% { box-shadow: 0 0 0 0 rgba(220, 38, 38, 0.0); }
        50%      { box-shadow: 0 0 0 5px rgba(220, 38, 38, 0.45); }
    }
}
@media print {
    .erp-pv-banner,
    .erp-pv-list,
    .erp-pv-no-print {
        display: none !important;
    }
    .erp-pv-err,
    .erp-pv-warn {
        background: transparent !important;
        outline: none !important;
        box-shadow: none !important;
        color: inherit !important;
        animation: none !important;
    }
}
</style>

<script>
(function() {
    var serverIssues = <?php echo json_encode($_pv_server_issues, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;

    function isHidden(el) {
        if (!el || !el.closest) return true;
        if (el.closest('.print-toolbar, .no-print, script, style, .erp-pv-banner')) return true;
        var cur = el;
        while (cur && cur.nodeType === 1) {
            var st = window.getComputedStyle(cur);
            if (st && (st.display === 'none' || st.visibility === 'hidden')) return true;
            cur = cur.parentElement;
        }
        return false;
    }

    function markEl(el, level, msg) {
        if (!el) return;
        var cls = (level === 'warn') ? 'erp-pv-warn' : 'erp-pv-err';
        el.classList.add(cls);
        var prev = el.getAttribute('title') || '';
        if (prev.indexOf(msg) === -1) {
            el.setAttribute('title', (prev ? prev + ' | ' : '') + '⚠ ' + msg);
        }
    }

    function runPrintValidation() {
        var old = document.getElementById('erpPvBanner');
        if (old && old.parentNode) old.parentNode.removeChild(old);

        var issues = [];
        var seen = {};
        function addIssue(level, section, msg, el) {
            var key = section + '|' + msg;
            if (!seen[key]) {
                seen[key] = true;
                issues.push({ level: level || 'error', section: section || 'CHECK', msg: msg, el: el || null });
            }
            if (el) markEl(el, level, msg);
        }

        // 1. Server-injected validation checks (if any)
        if (Array.isArray(serverIssues)) {
            serverIssues.forEach(function(it) {
                var target = null;
                if (it && it.selector) {
                    try { target = document.querySelector(it.selector); } catch (e) {}
                }
                if (target && isHidden(target)) return;
                addIssue(it.level || 'error', it.section || 'DATA', it.msg || 'Validation issue', target);
            });
        }

        // 2. Explicit inline data-pv-err / data-pv-warn attributes
        document.querySelectorAll('[data-pv-err]').forEach(function(el) {
            if (isHidden(el)) return;
            addIssue('error', el.getAttribute('data-pv-sec') || 'FIELD', el.getAttribute('data-pv-err'), el);
        });
        document.querySelectorAll('[data-pv-warn]').forEach(function(el) {
            if (isHidden(el)) return;
            addIssue('warn', el.getAttribute('data-pv-sec') || 'FIELD', el.getAttribute('data-pv-warn'), el);
        });

        // 3. Universal DOM scan across visible print table cells & blocks
        var badPatterns = [
            { re: /\b0000-00-00\b/,             msg: 'Invalid date (0000-00-00)',        sec: 'DATE',  lvl: 'error' },
            { re: /\b01-01-1970\b|\b1970-01-01\b/, msg: 'Invalid date (01-01-1970)',    sec: 'DATE',  lvl: 'error' },
            { re: /\bNaN\b/,                    msg: 'Invalid numeric value (NaN)',      sec: 'NUM',   lvl: 'error' },
            { re: /\bundefined\b/,              msg: 'Missing JS value (undefined)',     sec: 'DATA',  lvl: 'error' },
            { re: /Not in RM Master/i,          msg: 'Unlinked RM item (Not in RM Master)', sec: 'RM', lvl: 'error' },
            { re: /A PHP Error was encountered|Undefined variable:|Undefined index:|Trying to access array offset/i, msg: 'PHP error text inside print output', sec: 'CODE', lvl: 'error' }
        ];

        var candidates = document.querySelectorAll('td, th, .v, .val, .value, .inv-comp-name, .inv-comp-addr');
        candidates.forEach(function(el) {
            if (isHidden(el)) return;
            // Skip container cells with many children tables
            if (el.querySelector && el.querySelector('table')) return;
            var txt = (el.textContent || '').replace(/\s+/g, ' ').trim();
            if (!txt) return;
            badPatterns.forEach(function(bp) {
                if (bp.re.test(txt)) {
                    addIssue(bp.lvl, bp.sec, bp.msg + ': "' + txt.slice(0, 45) + '"', el);
                }
            });
        });

        // 4. Build floating screen-only banner
        var banner = document.createElement('div');
        banner.id = 'erpPvBanner';
        if (issues.length === 0) {
            banner.className = 'erp-pv-banner erp-pv-ok erp-pv-no-print';
            banner.innerHTML =
                '<div class="erp-pv-head">' +
                    '<span>&#10003; Verified &mdash; Ready to Print</span>' +
                    '<button type="button" class="erp-pv-btn" style="border-color:#86efac;color:#166534;" onclick="this.closest(\'.erp-pv-banner\').style.display=\'none\';">&times;</button>' +
                '</div>';
            document.body.appendChild(banner);
            return;
        }

        banner.className = 'erp-pv-banner erp-pv-no-print open';
        var errCount = issues.filter(function(x) { return x.level !== 'warn'; }).length;
        var warnCount = issues.length - errCount;
        var summaryTxt = '&#9888; ' + issues.length + ' Print Issue(s)';
        if (errCount > 0 && warnCount > 0) {
            summaryTxt = '&#9888; ' + errCount + ' Error(s), ' + warnCount + ' Warning(s)';
        }

        var listHtml = '';
        issues.forEach(function(it, idx) {
            var tagCls = (it.level === 'warn') ? 'erp-pv-tag warn' : 'erp-pv-tag';
            listHtml += '<div class="erp-pv-item" data-pv-idx="' + idx + '">' +
                            '<span class="' + tagCls + '">' + it.section + '</span>' +
                            '<span>' + it.msg.replace(/</g, '&lt;').replace(/>/g, '&gt;') + '</span>' +
                        '</div>';
        });

        banner.innerHTML =
            '<div class="erp-pv-head" id="erpPvToggle">' +
                '<span>' + summaryTxt + '</span>' +
                '<span class="erp-pv-head-actions">' +
                    '<button type="button" class="erp-pv-btn" id="erpPvMinBtn">Hide</button>' +
                    '<button type="button" class="erp-pv-btn" id="erpPvCloseBtn">&times;</button>' +
                '</span>' +
            '</div>' +
            '<div class="erp-pv-list">' + listHtml + '</div>';

        document.body.appendChild(banner);

        var toggle = document.getElementById('erpPvToggle');
        var minBtn = document.getElementById('erpPvMinBtn');
        var closeBtn = document.getElementById('erpPvCloseBtn');
        if (toggle) {
            toggle.addEventListener('click', function(e) {
                if (e.target === closeBtn) return;
                banner.classList.toggle('open');
                if (minBtn) minBtn.textContent = banner.classList.contains('open') ? 'Hide' : 'View';
            });
        }
        if (closeBtn) {
            closeBtn.addEventListener('click', function(e) {
                e.stopPropagation();
                banner.style.display = 'none';
            });
        }

        banner.querySelectorAll('.erp-pv-item').forEach(function(row) {
            row.addEventListener('click', function() {
                var i = parseInt(row.getAttribute('data-pv-idx'), 10);
                var it = issues[i];
                if (it && it.el) {
                    it.el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    it.el.classList.remove('erp-pv-pulse');
                    void it.el.offsetWidth;
                    it.el.classList.add('erp-pv-pulse');
                }
            });
        });
    }

    function erpFormatIndianStr(numStr) {
        var neg = numStr.charAt(0) === '-';
        var clean = numStr.replace(/[, -]/g, '');
        var parts = clean.split('.');
        var intP = parts[0] || '0';
        var decP = parts.length > 1 ? '.' + parts[1] : '';
        if (intP.length > 3) {
            var last3 = intP.slice(-3);
            var rest = intP.slice(0, -3).replace(/\B(?=(\d{2})+(?!\d))/g, ',');
            intP = rest + ',' + last3;
        }
        return (neg ? '-' : '') + intP + decP;
    }
    var erpWestRe = /\b(?:\d{3},\d{3}(?:,\d{3})*|\d{1,2}(?:,\d{3}){2,})(?:\.\d+)?\b/g;
    function erpApplyIndianNumbers(root) {
        if (!root || !document.createTreeWalker) return;
        var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, null, false);
        var node;
        while ((node = walker.nextNode())) {
            var p = node.parentNode;
            if (!p || p.nodeType !== 1) continue;
            var tag = p.tagName;
            if (tag === 'SCRIPT' || tag === 'STYLE' || tag === 'TEXTAREA' || tag === 'INPUT' || tag === 'SELECT' || tag === 'CODE' || tag === 'PRE') continue;
            if (p.isContentEditable) continue;
            var v = node.nodeValue;
            if (v && v.indexOf(',') !== -1 && erpWestRe.test(v)) {
                erpWestRe.lastIndex = 0;
                node.nodeValue = v.replace(erpWestRe, erpFormatIndianStr);
            }
            erpWestRe.lastIndex = 0;
        }
    }
    window.erpApplyIndianNumbers = erpApplyIndianNumbers;

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function() { erpApplyIndianNumbers(document.body); runPrintValidation(); });
    } else {
        erpApplyIndianNumbers(document.body);
        runPrintValidation();
    }
    window.erpRunPrintValidation = runPrintValidation;
})();
</script>
