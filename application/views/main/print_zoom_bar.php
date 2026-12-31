<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$CI =& get_instance();
$s1 = strtolower(trim((string)$CI->uri->segment(1)));
$s2 = strtolower(trim((string)$CI->uri->segment(2)));
$s3 = strtolower(trim((string)$CI->uri->segment(3)));
$p_key = trim($s1 . ($s2 !== '' ? ('/' . $s2) : '') . ($s2 === 'print_report' && $s3 !== '' ? ('/' . $s3) : ''), '/');
if ($p_key === '') $p_key = 'default_print';

$z_cid = intval($CI->session->userdata('company_id')) ?: 1;
$z_eid = intval($CI->session->userdata('login_emp_id')) ?: 0;
$db_zoom = 0;
if ($CI->db->table_exists('erp_user_page_zoom')) {
    $zrow = $CI->db->get_where('erp_user_page_zoom', array(
        'company_id' => $z_cid,
        'emp_id'     => $z_eid,
        'page_key'   => $p_key,
    ))->row_array();
    if (!empty($zrow['zoom_pct'])) {
        $db_zoom = max(50, min(200, intval($zrow['zoom_pct'])));
    }
}
?>
<style id="erp-print-zoom-style">
    .erp-pzoom-box {
        display: inline-flex; align-items: center; gap: 4px;
        background: #1e293b; border: 1px solid #475569; border-radius: 6px;
        padding: 2px 6px; color: #f8fafc; font-family: 'Segoe UI', Arial, sans-serif;
        font-size: 11px; vertical-align: middle; flex-shrink: 0;
    }
    .erp-pzoom-box.floating {
        position: fixed; bottom: 14px; right: 14px; z-index: 99990;
        background: #0f172a; box-shadow: 0 6px 20px rgba(0,0,0,0.32); padding: 5px 9px;
    }
    .erp-pzoom-btn {
        background: #334155 !important; color: #fff !important; border: none !important;
        border-radius: 4px !important; padding: 2px 8px !important; font-size: 12px !important;
        font-weight: 800 !important; line-height: 1.25 !important; cursor: pointer !important;
        margin: 0 !important; min-width: 24px;
    }
    .erp-pzoom-btn:hover { background: #475569 !important; }
    .erp-pzoom-val {
        min-width: 40px; text-align: center; font-weight: 800; font-size: 11px;
        color: #38bdf8; cursor: pointer; user-select: none;
    }
    .erp-pzoom-save {
        background: #0284c7 !important; color: #fff !important; border: none !important;
        border-radius: 4px !important; padding: 2px 8px !important; font-size: 10.5px !important;
        font-weight: 800 !important; line-height: 1.3 !important; cursor: pointer !important;
        margin: 0 0 0 2px !important; white-space: nowrap;
    }
    .erp-pzoom-save.is-saved {
        background: rgba(22, 163, 74, 0.28) !important; color: #86efac !important;
        border: 1px solid rgba(74, 222, 128, 0.45) !important;
    }
    .erp-pzoom-save.is-dirty {
        background: #ea580c !important; color: #fff !important;
    }
    @media print {
        .erp-pzoom-box { display: none !important; }
        .erp-zoom-target { zoom: 1 !important; transform: none !important; }
    }
</style>
<script>
(function(){
    if (window.__erpPrintZoomInit) return;
    window.__erpPrintZoomInit = true;

    var PAGE_KEY = <?php echo json_encode($p_key); ?>;
    var LS_KEY   = 'erp_page_zoom_' + PAGE_KEY;
    var DB_ZOOM  = <?php echo intval($db_zoom); ?>;
    var SAVE_URL = <?php echo json_encode(site_url('Iso/save_page_zoom')); ?>;

    var savedZoom = DB_ZOOM > 0 ? DB_ZOOM : 0;
    if (!savedZoom) {
        try {
            var lv = parseInt(localStorage.getItem(LS_KEY) || '0', 10);
            if (lv >= 50 && lv <= 200) savedZoom = lv;
        } catch(e){}
    } else {
        try { localStorage.setItem(LS_KEY, String(savedZoom)); } catch(e){}
    }

    var curZoom = savedZoom > 0 ? savedZoom : 100;

    function getTargets() {
        var list = document.querySelectorAll('.page, .sheet, .inv-sheet, .a4-page, .print-sheet, .history-wrap, .hist-box, .container-wrap');
        if (!list.length) {
            var fb = document.querySelectorAll('body > div:not(.toolbar):not(.bar):not(.no-print):not(.top-bar):not(.erp-pzoom-box)');
            return fb;
        }
        return list;
    }

    // Remove any legacy non-saving zoom box so there is only 1 unified zoom widget
    var oldBoxes = document.querySelectorAll('.zoom-box');
    for (var ob = 0; ob < oldBoxes.length; ob++) {
        oldBoxes[ob].parentNode.removeChild(oldBoxes[ob]);
    }

    var box = document.createElement('div');
    box.className = 'erp-pzoom-box';
    box.title = 'Screen Zoom for ' + PAGE_KEY + ' (Print stays 100% A4)';
    box.innerHTML =
        '<button type="button" class="erp-pzoom-btn" data-zd="-5" title="Zoom Out (-5%)">&minus;</button>' +
        '<span class="erp-pzoom-val" title="Click to reset to 100%">' + curZoom + '%</span>' +
        '<button type="button" class="erp-pzoom-btn" data-zd="5" title="Zoom In (+5%)">+</button>' +
        '<button type="button" class="erp-pzoom-save" title="Permanently save this zoom % for this page"></button>';

    var valEl  = box.querySelector('.erp-pzoom-val');
    var saveEl = box.querySelector('.erp-pzoom-save');

    function syncSaveBtn() {
        if (savedZoom > 0 && curZoom === savedZoom) {
            saveEl.className = 'erp-pzoom-save is-saved';
            saveEl.innerHTML = '&#10003; Saved';
        } else if (savedZoom === 0 && curZoom === 100) {
            saveEl.className = 'erp-pzoom-save';
            saveEl.innerHTML = '&#128204; Save Zoom';
        } else {
            saveEl.className = 'erp-pzoom-save is-dirty';
            saveEl.innerHTML = '&#128190; Save ' + curZoom + '%';
        }
    }

    function applyZoom(z) {
        curZoom = Math.max(50, Math.min(200, z));
        valEl.textContent = curZoom + '%';
        var targets = getTargets();
        for (var i = 0; i < targets.length; i++) {
            targets[i].classList.add('erp-zoom-target');
            targets[i].style.zoom = (curZoom / 100).toFixed(2);
        }
        syncSaveBtn();
    }

    box.addEventListener('click', function(e) {
        var t = e.target;
        if (t.hasAttribute('data-zd')) {
            e.preventDefault();
            applyZoom(curZoom + parseInt(t.getAttribute('data-zd'), 10));
        } else if (t === valEl) {
            e.preventDefault();
            applyZoom(100);
        } else if (t === saveEl) {
            e.preventDefault();
            try { localStorage.setItem(LS_KEY, String(curZoom)); } catch(err){}
            saveEl.innerHTML = '...';
            var fd = new FormData();
            fd.append('page_key', PAGE_KEY);
            fd.append('zoom_pct', String(curZoom));
            fetch(SAVE_URL, { method: 'POST', body: fd, credentials: 'same-origin' })
                .then(function(r){ return r.json(); })
                .then(function(){
                    savedZoom = curZoom;
                    syncSaveBtn();
                })
                .catch(function(){
                    savedZoom = curZoom;
                    syncSaveBtn();
                });
        }
    });

    // Mount inside existing toolbar/bar/top-bar if present, else floating bottom-right
    var host = document.querySelector('.toolbar form') ||
               document.querySelector('.top-bar .top-row-1 .ctrl-group') ||
               document.querySelector('.toolbar > div:last-child') ||
               document.querySelector('.toolbar') ||
               document.querySelector('.bar > div:last-child') ||
               document.querySelector('.no-print');

    if (host) {
        var printBtn = host.querySelector('button[onclick*="print"]');
        if (printBtn && printBtn.parentNode === host) {
            host.insertBefore(box, printBtn);
        } else {
            host.appendChild(box);
        }
    } else {
        box.classList.add('floating');
        document.body.appendChild(box);
    }

    applyZoom(curZoom);
})();
</script>
