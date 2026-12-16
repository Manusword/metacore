/* Metalcore Universal AI Form Bridge & Quick Launcher
 * Exposes window.MetalcoreAI on every ERP page so browser AI agents, extensions,
 * and the built-in AI Copilot can inspect forms, auto-fill fields, and jump to Photo Scan.
 */
(function (w, d) {
    'use strict';

    var ROUTE_HINTS = [
        { match: 'Po/add_invoice',           hint: 'create_purchase_invoice', label: 'Scan Supplier Bill' },
        { match: 'Po/add',                   hint: 'create_po',               label: 'AI Create PO' },
        { match: 'Store/issue_request',      hint: 'create_store_issue',      label: 'AI Store Issue' },
        { match: 'Gatepass/add',             hint: 'create_gate_pass',        label: 'AI Gate Pass' },
        { match: 'Production/plan',          hint: 'create_production_plan',  label: 'AI Production Plan' },
        { match: 'Production/rope_pro_add',  hint: 'create_production_entry', label: 'Scan Prod Register' },
        { match: 'Production/add_scrap',     hint: 'create_scrap_entry',      label: 'AI Scrap Entry' },
        { match: 'Qc/long_test_add',         hint: 'create_qc_fg_test',       label: 'Scan Spool QC Sheet' },
        { match: 'Qc/rm_qc_add',             hint: 'create_qc_rm_test',       label: 'Scan Mill TC / RM QC' },
        { match: 'Dispatch/add_schedule',    hint: 'create_customer_order',   label: 'AI Customer Order' },
        { match: 'Dispatch/add_dispatch',    hint: 'create_dispatch_invoice', label: 'AI Sale Invoice' },
        { match: 'Dispatch/sales_return',    hint: 'create_sales_return',     label: 'AI Sales Return' },
        { match: 'Maintenance/add_breakdown',hint: 'create_breakdown',        label: 'AI Log Breakdown' },
        { match: 'Maintenance/add_meter',    hint: 'create_energy_reading',   label: 'Scan Gate Meter' },
        { match: 'Hr/att_entry',             hint: 'create_hr_attendance',    label: 'Scan Attendance Sheet' },
        { match: 'account/voucher',          hint: 'create_account_voucher',  label: 'AI Account Voucher' },
        { match: 'Product/add',              hint: 'create_product',          label: 'AI Add Product' },
        { match: 'Customer/add',             hint: 'create_customer',         label: 'AI Add Customer' },
        { match: 'Supplier/add',             hint: 'create_supplier',         label: 'AI Add Supplier' }
    ];

    function getCurrentRoute() {
        var href = String(w.location.href || '');
        var idx = href.indexOf('?');
        return idx >= 0 ? href.substring(idx + 1).split('&')[0] : '';
    }

    function detectHint() {
        var r = getCurrentRoute().toLowerCase();
        for (var i = 0; i < ROUTE_HINTS.length; i++) {
            if (r.indexOf(ROUTE_HINTS[i].match.toLowerCase()) !== -1) {
                return ROUTE_HINTS[i];
            }
        }
        return { hint: 'auto', label: 'AI Copilot / Scan' };
    }

    function inspectForm() {
        var root = d.getElementById('page_show') || d.body;
        var fields = [];
        var els = root.querySelectorAll('input, select, textarea');
        for (var i = 0; i < els.length; i++) {
            var el = els[i];
            if (el.type === 'hidden' || el.disabled) continue;
            var name = el.getAttribute('name') || el.id || '';
            if (!name) continue;
            var lbl = '';
            if (el.id) {
                var lEl = root.querySelector('label[for="' + el.id + '"]');
                if (lEl) lbl = lEl.textContent.trim();
            }
            if (!lbl && el.closest && el.closest('.form-group, .mb-3, .col-md-3, .col-md-4, .col-md-6')) {
                var pl = el.closest('.form-group, .mb-3, .col-md-3, .col-md-4, .col-md-6').querySelector('label');
                if (pl) lbl = pl.textContent.trim();
            }
            var item = { name: name, id: el.id || '', tag: el.tagName.toLowerCase(), type: el.type || '', label: lbl, value: el.value || '' };
            if (el.tagName === 'SELECT') {
                item.options = [];
                for (var j = 0; j < Math.min(el.options.length, 40); j++) {
                    item.options.push({ value: el.options[j].value, text: el.options[j].text.trim() });
                }
            }
            fields.push(item);
        }
        return { route: getCurrentRoute(), hint: detectHint().hint, field_count: fields.length, fields: fields };
    }

    function fillForm(map) {
        if (!map || typeof map !== 'object') return { filled: 0 };
        var root = d.getElementById('page_show') || d.body;
        var filled = 0;
        Object.keys(map).forEach(function (k) {
            var val = map[k];
            var el = root.querySelector('[name="' + k + '"]') || d.getElementById(k);
            if (!el) return;
            if (el.tagName === 'SELECT') {
                var matched = false;
                for (var i = 0; i < el.options.length; i++) {
                    var o = el.options[i];
                    if (o.value == val || o.text.trim().toLowerCase().indexOf(String(val).toLowerCase()) !== -1) {
                        el.value = o.value; matched = true; break;
                    }
                }
                if (!matched) el.value = val;
            } else {
                el.value = val;
            }
            el.dispatchEvent(new Event('input', { bubbles: true }));
            el.dispatchEvent(new Event('change', { bubbles: true }));
            filled++;
        });
        return { filled: filled, route: getCurrentRoute() };
    }

    function openScanner() {
        var h = detectHint();
        var target = 'Welcome/ai_hub' + (h.hint && h.hint !== 'auto' ? ('?hint=' + encodeURIComponent(h.hint)) : '');
        if (typeof w.showPage === 'function') {
            w.showPage(target);
        } else if (w.METALCORE_BASE_URL) {
            w.location.href = w.METALCORE_BASE_URL + 'index.php/Welcome/home?' + target;
        }
    }

    function updateFabLabel() {
        var btn = d.getElementById('mcAiFabBtn');
        if (!btn) return;
        var r = getCurrentRoute().toLowerCase();
        if (r.indexOf('welcome/ai_hub') !== -1 || r.indexOf('welcome/ai') !== -1) {
            btn.style.display = 'none';
            return;
        }
        btn.style.display = 'inline-flex';
        var h = detectHint();
        btn.innerHTML = '<span>✨</span><span>' + h.label + '</span>';
    }

    function mountFab() {
        if (d.getElementById('mcAiFabBtn')) return;
        var btn = d.createElement('button');
        btn.id = 'mcAiFabBtn';
        btn.type = 'button';
        btn.title = 'Open Metalcore AI Photo Scanner & Copilot for this module';
        btn.setAttribute('style',
            'position:fixed; right:18px; bottom:18px; z-index:9990; display:inline-flex; align-items:center; gap:7px;' +
            'padding:9px 15px; border-radius:999px; border:1px solid rgba(255,255,255,0.22);' +
            'background:linear-gradient(135deg,#e37209,#f59e0b); color:#ffffff; font-size:12.5px; font-weight:800;' +
            'box-shadow:0 8px 24px rgba(227,114,9,0.38); cursor:pointer; transition:transform .15s;'
        );
        btn.onmouseenter = function () { btn.style.transform = 'translateY(-2px)'; };
        btn.onmouseleave = function () { btn.style.transform = 'translateY(0)'; };
        btn.onclick = openScanner;
        d.body.appendChild(btn);
        updateFabLabel();
        // Watch URL changes inside SPA showPage()
        setInterval(updateFabLabel, 1200);
    }

    w.MetalcoreAI = {
        version: '1.0',
        getCurrentRoute: getCurrentRoute,
        detectHint: detectHint,
        inspectForm: inspectForm,
        fillForm: fillForm,
        openScanner: openScanner
    };

    if (d.readyState === 'loading') d.addEventListener('DOMContentLoaded', mountFab);
    else mountFab();
})(window, document);
