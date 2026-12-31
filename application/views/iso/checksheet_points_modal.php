<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$def_scode = isset($default_sheet_code) ? trim((string)$default_sheet_code) : '';
?>
<style id="erp-cp-modal-style">
    /* Inline Row Photo Thumbnail inside Checksheets & Daily Entry */
    .cp-work-wrap {
        display: flex; align-items: center; gap: 6px;
    }
    .cp-row-thumb {
        width: 28px; height: 28px; object-fit: cover; border-radius: 4px;
        border: 1px solid #64748b; flex-shrink: 0; cursor: zoom-in; background: #fff;
    }
    .cp-row-thumb.lg {
        width: 34px; height: 34px; border-radius: 5px;
    }
    .toolbar .cp-manage-btn {
        background: #7c3aed !important; color: #fff !important; border: none !important;
        border-radius: 5px !important; padding: 5px 11px !important; font-weight: 800 !important;
        font-size: 11.5px !important; cursor: pointer !important; display: inline-flex;
        align-items: center; gap: 5px; white-space: nowrap;
    }
    .toolbar .cp-manage-btn:hover { background: #6d28d9 !important; }

    /* Modal Backdrop & Dialog (Standalone — no Bootstrap needed) */
    .cp-modal-backdrop {
        display: none; position: fixed; inset: 0; z-index: 99995;
        background: rgba(15, 23, 42, 0.72); align-items: center; justify-content: center;
        padding: 14px; font-family: 'Segoe UI', 'Nirmala UI', Arial, sans-serif;
    }
    .cp-modal-backdrop.open { display: flex; }
    .cp-modal-card {
        width: 96vw; max-width: 1480px; max-height: 94vh; background: #ffffff; color: #0f172a;
        border-radius: 12px; box-shadow: 0 20px 50px rgba(0,0,0,0.45);
        display: flex; flex-direction: column; overflow: hidden; border: 1px solid #cbd5e1;
    }
    html[data-theme="dark"] .cp-modal-card {
        background: #111827; color: #f1f5f9; border-color: #334155;
    }
    .cp-modal-hdr {
        background: #0f172a; color: #fff; padding: 11px 16px;
        display: flex; align-items: center; justify-content: space-between; gap: 10px;
    }
    .cp-modal-hdr h4 { margin: 0; font-size: 14.5px; font-weight: 800; }
    .cp-modal-body { padding: 14px 16px; overflow-y: auto; flex: 1; font-size: 12px; }
    .cp-form-box {
        background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 9px;
        padding: 12px; margin-bottom: 14px;
    }
    html[data-theme="dark"] .cp-form-box { background: #1e293b; border-color: #334155; }
    .cp-grid { display: grid; grid-template-columns: repeat(12, 1fr); gap: 8px; align-items: end; }
    .cp-lbl { display: block; font-size: 11px; font-weight: 800; margin-bottom: 3px; color: #334155; }
    html[data-theme="dark"] .cp-lbl { color: #cbd5e1; }
    .cp-inp, .cp-sel {
        width: 100%; padding: 6px 8px; border-radius: 6px; border: 1px solid #94a3b8;
        background: #fff; color: #0f172a; font-size: 12px; font-family: inherit;
    }
    html[data-theme="dark"] .cp-inp, html[data-theme="dark"] .cp-sel {
        background: #0f172a; color: #f1f5f9; border-color: #475569;
    }
    .cp-btn {
        border: none; border-radius: 6px; padding: 6px 12px; font-size: 12px; font-weight: 800;
        cursor: pointer; display: inline-flex; align-items: center; gap: 5px;
    }
    .cp-btn-pri { background: #16a34a; color: #fff; }
    .cp-btn-pri:hover { background: #15803d; }
    .cp-btn-sec { background: #e2e8f0; color: #0f172a; }
    html[data-theme="dark"] .cp-btn-sec { background: #334155; color: #f1f5f9; }

    table.cp-list-tbl { width: 100%; border-collapse: collapse; font-size: 11.8px; }
    table.cp-list-tbl th, table.cp-list-tbl td {
        border: 1px solid #cbd5e1; padding: 6px 7px; vertical-align: middle; text-align: left;
    }
    html[data-theme="dark"] table.cp-list-tbl th, html[data-theme="dark"] table.cp-list-tbl td { border-color: #334155; }
    table.cp-list-tbl th { background: #f1f5f9; font-weight: 800; color: #0f172a; }
    html[data-theme="dark"] table.cp-list-tbl th { background: #1e293b; color: #f1f5f9; }
    table.cp-list-tbl tr.is-deact td { opacity: 0.58; background: rgba(239, 68, 68, 0.05); }

    .cp-pill-act {
        background: #dcfce7; color: #15803d; border: 1px solid #86efac;
        border-radius: 999px; padding: 2px 9px; font-size: 10.5px; font-weight: 800; cursor: pointer;
    }
    .cp-pill-off {
        background: #fee2e2; color: #b91c1c; border: 1px solid #fca5a5;
        border-radius: 999px; padding: 2px 9px; font-size: 10.5px; font-weight: 800; cursor: pointer;
    }

    /* Full-size Photo Lightbox */
    .cp-lightbox {
        display: none; position: fixed; inset: 0; z-index: 99999;
        background: rgba(0, 0, 0, 0.85); align-items: center; justify-content: center;
        flex-direction: column; padding: 18px; cursor: zoom-out;
    }
    .cp-lightbox.open { display: flex; }
    .cp-lightbox img {
        max-width: 92vw; max-height: 82vh; border-radius: 8px; background: #fff;
        box-shadow: 0 10px 36px rgba(0,0,0,0.6);
    }
    .cp-lightbox-cap {
        color: #f8fafc; font-size: 13px; font-weight: 700; margin-top: 10px;
        text-align: center; max-width: 720px; font-family: 'Segoe UI', Arial, sans-serif;
    }

    @media print {
        .cp-manage-btn, .cp-modal-backdrop, .cp-lightbox { display: none !important; }
        .cp-row-thumb { width: 22px; height: 22px; border-color: #333; }
    }
</style>

<div class="cp-modal-backdrop" id="cpModalBackdrop">
    <div class="cp-modal-card">
        <div class="cp-modal-hdr">
            <div>
                <h4 id="cpModalTitle">&#9881; Manage Check Sheet Points &amp; Reference Photos</h4>
                <div id="cpModalSub" style="font-size:11px; color:#94a3b8; margin-top:1px;">Only Active points appear on Print Sheet &amp; Daily All-Machine Entry</div>
            </div>
            <button type="button" class="cp-btn" style="background:#334155;color:#fff;" onclick="closeCheckPointsModal()">&#10005; Close</button>
        </div>

        <div class="cp-modal-body">
            <!-- Add / Edit Form -->
            <form class="cp-form-box" id="cpEditForm" onsubmit="return saveCheckPointForm(event)">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                    <strong id="cpFormHeading" style="font-size:12.5px; color:#0284c7;">&#10133; Add New Check Point</strong>
                    <span id="cpSaveMsg" style="font-size:11.5px; font-weight:800; color:#16a34a;"></span>
                </div>
                <input type="hidden" id="cp_id" value="0">
                <input type="hidden" id="cp_sheet_code" value="<?php echo htmlspecialchars($def_scode); ?>">
                <input type="hidden" id="cp_remove_photo" value="0">

                <div class="cp-grid">
                    <div id="cp_cat_wrap" style="grid-column: span 2; display:none;">
                        <label class="cp-lbl" id="cp_cat_lbl">Cat / Sys</label>
                        <input type="text" id="cp_cat_tag" class="cp-inp" placeholder="C / L / I / T">
                    </div>

                    <div id="cp_work_wrap" style="grid-column: span 10;">
                        <label class="cp-lbl">Work / Check Point Description (Hindi / English) *</label>
                        <input type="text" id="cp_work_text" class="cp-inp" placeholder="Enter check point work description..." required>
                    </div>

                    <div id="cp_std_wrap" style="grid-column: span 6;">
                        <label class="cp-lbl">Standard / Method (Optional)</label>
                        <input type="text" id="cp_std_method" class="cp-inp" placeholder="e.g. Clean, no oil leak / Visual">
                    </div>

                    <div style="grid-column: span 2;">
                        <label class="cp-lbl">Frequency</label>
                        <select id="cp_freq_tag" class="cp-sel">
                            <option value="Daily">Daily</option>
                            <option value="Weekly">Weekly</option>
                            <option value="15 Days">15 Days</option>
                            <option value="Monthly">Monthly</option>
                        </select>
                    </div>

                    <div style="grid-column: span 2;">
                        <label class="cp-lbl">Sort Order</label>
                        <input type="number" id="cp_sort_order" class="cp-inp" placeholder="Auto">
                    </div>

                    <div style="grid-column: span 2;">
                        <label class="cp-lbl">Status</label>
                        <select id="cp_is_active" class="cp-sel">
                            <option value="1">Active (Show)</option>
                            <option value="0">Deactive (Hide)</option>
                        </select>
                    </div>

                    <div style="grid-column: span 12; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; margin-top:4px; padding-top:8px; border-top:1px dashed #cbd5e1;">
                        <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                            <label class="cp-btn cp-btn-sec" style="margin:0; cursor:pointer;">
                                &#128247; Upload Photo (Auto-Compress)
                                <input type="file" id="cp_photo_file" accept="image/*" style="display:none;" onchange="onCpPhotoSelected(this)">
                            </label>
                            <img id="cp_photo_preview" src="" alt="Preview" style="display:none; width:42px; height:42px; object-fit:cover; border-radius:6px; border:1px solid #64748b;">
                            <span id="cp_photo_info" style="font-size:11px; color:#64748b; font-weight:700;">No photo selected</span>
                            <button type="button" id="cp_btn_rem_photo" class="cp-btn" style="display:none; background:#fee2e2; color:#b91c1c; padding:4px 8px; font-size:11px;" onclick="clearCpPhoto()">&#128465; Remove Photo</button>
                        </div>

                        <div style="display:flex; gap:6px;">
                            <button type="button" class="cp-btn cp-btn-sec" onclick="resetCpForm()">Reset / + New</button>
                            <button type="submit" id="cp_save_btn" class="cp-btn cp-btn-pri">&#128190; Save Check Point</button>
                        </div>
                    </div>
                </div>
            </form>

            <!-- Existing Points Table -->
            <div style="overflow-x:auto;">
                <table class="cp-list-tbl">
                    <thead>
                        <tr>
                            <th style="width:50px; text-align:center;">#</th>
                            <th style="width:64px; text-align:center;">Photo</th>
                            <th id="cp_th_cat" style="width:85px; display:none; text-align:center;">Cat</th>
                            <th>Work / Check Point</th>
                            <th style="width:240px;">Standard / Freq</th>
                            <th style="width:68px; text-align:center;">Order</th>
                            <th style="width:108px; text-align:center;">Status</th>
                            <th style="width:82px; text-align:center;">Edit</th>
                        </tr>
                    </thead>
                    <tbody id="cpPointsTbody">
                        <tr><td colspan="8" style="text-align:center; padding:16px;">Loading check points...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="cp-lightbox" id="cpPhotoLightbox" onclick="this.classList.remove('open')">
    <img id="cpLightboxImg" src="" alt="Check Point Photo">
    <div class="cp-lightbox-cap" id="cpLightboxCap"></div>
</div>

<script>
(function(){
    if (window.__erpCpModalInit) return;
    window.__erpCpModalInit = true;

    var DEFAULT_SCODE = <?php echo json_encode($def_scode); ?>;
    var LIST_URL   = <?php echo json_encode(site_url('Iso/checksheet_points_list')); ?>;
    var SAVE_URL   = <?php echo json_encode(site_url('Iso/checksheet_point_save')); ?>;
    var TOGGLE_URL = <?php echo json_encode(site_url('Iso/checksheet_point_toggle')); ?>;

    var curSheetCode = DEFAULT_SCODE;
    var curPoints    = [];
    var curMeta      = {};
    var compressedB64 = '';
    var hasChanges   = false;

    // Auto-mount "⚙ Manage Points" button in print sheet toolbar when default_sheet_code is set
    if (DEFAULT_SCODE) {
        var host = document.querySelector('.toolbar form') || document.querySelector('.toolbar > div:last-child') || document.querySelector('.toolbar');
        if (host) {
            var mbtn = document.createElement('button');
            mbtn.type = 'button';
            mbtn.className = 'cp-manage-btn';
            mbtn.innerHTML = '&#9881; Manage Points / Photo';
            mbtn.title = 'Add, Edit, Upload Photo or Activate/Deactivate Check Points';
            mbtn.onclick = function() { window.openCheckPointsModal(DEFAULT_SCODE); };
            var firstSel = host.querySelector('input[type="month"], select');
            if (firstSel && firstSel.parentNode === host) {
                host.insertBefore(mbtn, firstSel);
            } else {
                host.insertBefore(mbtn, host.firstChild);
            }
        }
    }

    window.showCpPhotoZoom = function(url, caption) {
        if (!url) return;
        document.getElementById('cpLightboxImg').src = url;
        document.getElementById('cpLightboxCap').textContent = caption || '';
        document.getElementById('cpPhotoLightbox').classList.add('open');
    };

    window.openCheckPointsModal = function(scode) {
        curSheetCode = scode || DEFAULT_SCODE;
        if (!curSheetCode) return;
        document.getElementById('cp_sheet_code').value = curSheetCode;
        document.getElementById('cpModalBackdrop').classList.add('open');
        resetCpForm();
        loadSheetPoints();
    };

    window.closeCheckPointsModal = function() {
        document.getElementById('cpModalBackdrop').classList.remove('open');
        if (hasChanges) {
            window.location.reload();
        }
    };

    function escH(s) {
        var d = document.createElement('div');
        d.textContent = s == null ? '' : String(s);
        return d.innerHTML;
    }

    function applyMetaLayout(meta) {
        curMeta = meta || {};
        var hasCat = !!curMeta.has_cat;
        var catWrap = document.getElementById('cp_cat_wrap');
        var workWrap = document.getElementById('cp_work_wrap');
        var thCat = document.getElementById('cp_th_cat');
        if (hasCat) {
            catWrap.style.display = '';
            workWrap.style.gridColumn = 'span 10';
            thCat.style.display = '';
            document.getElementById('cp_cat_tag').placeholder = curMeta.cat_hint || 'Category';
        } else {
            catWrap.style.display = 'none';
            workWrap.style.gridColumn = 'span 12';
            thCat.style.display = 'none';
        }
        if (curMeta.title) {
            document.getElementById('cpModalTitle').textContent = '⚙ Manage Points — ' + curMeta.title;
        }
    }

    function loadSheetPoints() {
        var tb = document.getElementById('cpPointsTbody');
        tb.innerHTML = '<tr><td colspan="8" style="text-align:center;padding:16px;">Loading...</td></tr>';
        fetch(LIST_URL + '?sheet_code=' + encodeURIComponent(curSheetCode), { credentials: 'same-origin' })
            .then(function(r){ return r.json(); })
            .then(function(res){
                if (res && res.status === 'success') {
                    applyMetaLayout(res.meta || {});
                    curPoints = res.points || [];
                    renderPointsTable();
                }
            });
    }

    function renderPointsTable() {
        var tb = document.getElementById('cpPointsTbody');
        var hasCat = !!curMeta.has_cat;
        if (!curPoints.length) {
            tb.innerHTML = '<tr><td colspan="8" style="text-align:center;padding:14px;">No points found. Add your first point above.</td></tr>';
            return;
        }
        var html = '';
        var visSno = 1;
        for (var i = 0; i < curPoints.length; i++) {
            var p = curPoints[i];
            var isAct = parseInt(p.is_active, 10) === 1;
            var snoTxt = isAct ? (visSno++) : '—';
            var thumb = p.photo_url
                ? '<img src="' + escH(p.photo_url) + '" class="cp-row-thumb" onclick="showCpPhotoZoom(\'' + escH(p.photo_url) + '\', \'' + escH(p.work_text).replace(/'/g, "\\'") + '\')" title="Click to enlarge">'
                : '<span style="color:#94a3b8;font-size:10.5px;">—</span>';
            html += '<tr class="' + (isAct ? '' : 'is-deact') + '">' +
                '<td style="text-align:center;font-weight:800;">' + snoTxt + '<div style="font-size:9.5px;color:#94a3b8;">ID#' + p.item_idx + '</div></td>' +
                '<td style="text-align:center;">' + thumb + '</td>' +
                (hasCat ? '<td style="font-weight:800;text-align:center;">' + escH(p.cat_tag || '') + '</td>' : '') +
                '<td style="font-weight:600;">' + escH(p.work_text) + '</td>' +
                '<td style="font-size:11px;"><div><b>' + escH(p.freq_tag || 'Daily') + '</b></div><div style="color:#64748b;">' + escH(p.std_method || '') + '</div></td>' +
                '<td style="text-align:center;">' + parseInt(p.sort_order, 10) + '</td>' +
                '<td style="text-align:center;">' +
                    '<button type="button" class="' + (isAct ? 'cp-pill-act' : 'cp-pill-off') + '" onclick="toggleCpActive(' + p.id + ',' + (isAct ? 0 : 1) + ')" title="Click to ' + (isAct ? 'Deactivate' : 'Activate') + '">' +
                        (isAct ? '● Active' : '○ Deactive') +
                    '</button>' +
                '</td>' +
                '<td style="text-align:center;">' +
                    '<button type="button" class="cp-btn cp-btn-sec" style="padding:3px 9px;font-size:11px;" onclick="editCpRow(' + p.id + ')">&#9998; Edit</button>' +
                '</td>' +
            '</tr>';
        }
        tb.innerHTML = html;
    }

    window.resetCpForm = function() {
        document.getElementById('cp_id').value = '0';
        document.getElementById('cp_cat_tag').value = '';
        document.getElementById('cp_work_text').value = '';
        document.getElementById('cp_std_method').value = '';
        document.getElementById('cp_freq_tag').value = (curSheetCode === 'tpm') ? '15 Days' : 'Daily';
        document.getElementById('cp_sort_order').value = '';
        document.getElementById('cp_is_active').value = '1';
        document.getElementById('cp_remove_photo').value = '0';
        document.getElementById('cp_photo_file').value = '';
        compressedB64 = '';
        document.getElementById('cp_photo_preview').style.display = 'none';
        document.getElementById('cp_btn_rem_photo').style.display = 'none';
        document.getElementById('cp_photo_info').textContent = 'Optional: Upload photo (auto-compressed to ~30 KB)';
        document.getElementById('cpFormHeading').textContent = '➕ Add New Check Point';
        document.getElementById('cp_save_btn').innerHTML = '&#128190; Add Check Point';
    };

    window.editCpRow = function(id) {
        var found = null;
        for (var i = 0; i < curPoints.length; i++) {
            if (parseInt(curPoints[i].id, 10) === parseInt(id, 10)) { found = curPoints[i]; break; }
        }
        if (!found) return;
        document.getElementById('cp_id').value = found.id;
        document.getElementById('cp_cat_tag').value = found.cat_tag || '';
        document.getElementById('cp_work_text').value = found.work_text || '';
        document.getElementById('cp_std_method').value = found.std_method || '';
        document.getElementById('cp_freq_tag').value = found.freq_tag || 'Daily';
        document.getElementById('cp_sort_order').value = found.sort_order || '';
        document.getElementById('cp_is_active').value = String(parseInt(found.is_active, 10) === 1 ? 1 : 0);
        document.getElementById('cp_remove_photo').value = '0';
        document.getElementById('cp_photo_file').value = '';
        compressedB64 = '';

        var prev = document.getElementById('cp_photo_preview');
        var rbtn = document.getElementById('cp_btn_rem_photo');
        var info = document.getElementById('cp_photo_info');
        if (found.photo_url) {
            prev.src = found.photo_url;
            prev.style.display = 'inline-block';
            rbtn.style.display = 'inline-flex';
            info.textContent = 'Current photo attached';
        } else {
            prev.style.display = 'none';
            rbtn.style.display = 'none';
            info.textContent = 'No photo attached';
        }
        document.getElementById('cpFormHeading').textContent = '✎ Update Check Point (ID #' + found.item_idx + ')';
        document.getElementById('cp_save_btn').innerHTML = '&#128190; Update Point';
        document.getElementById('cp_work_text').focus();
    };

    window.clearCpPhoto = function() {
        compressedB64 = '';
        document.getElementById('cp_photo_file').value = '';
        document.getElementById('cp_remove_photo').value = '1';
        document.getElementById('cp_photo_preview').style.display = 'none';
        document.getElementById('cp_btn_rem_photo').style.display = 'none';
        document.getElementById('cp_photo_info').textContent = 'Photo will be removed on Save';
    };

    // Fast Browser HTML5 Canvas Compression (resizes to max 420x420px, JPEG 0.74 -> ~20-45 KB!)
    window.onCpPhotoSelected = function(inp) {
        var file = inp.files && inp.files[0];
        if (!file) return;
        var info = document.getElementById('cp_photo_info');
        info.textContent = 'Compressing photo...';

        var reader = new FileReader();
        reader.onload = function(ev) {
            var img = new Image();
            img.onload = function() {
                var maxD = 420;
                var w = img.width || 1, h = img.height || 1;
                if (w > maxD || h > maxD) {
                    var ratio = Math.min(maxD / w, maxD / h);
                    w = Math.max(1, Math.round(w * ratio));
                    h = Math.max(1, Math.round(h * ratio));
                }
                var canvas = document.createElement('canvas');
                canvas.width = w;
                canvas.height = h;
                var ctx = canvas.getContext('2d');
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, w, h);
                ctx.drawImage(img, 0, 0, w, h);

                compressedB64 = canvas.toDataURL('image/jpeg', 0.74);
                var kb = Math.max(1, Math.round((compressedB64.length * 0.75) / 1024));
                var prev = document.getElementById('cp_photo_preview');
                prev.src = compressedB64;
                prev.style.display = 'inline-block';
                document.getElementById('cp_remove_photo').value = '0';
                document.getElementById('cp_btn_rem_photo').style.display = 'inline-flex';
                info.textContent = '✓ Compressed (' + w + '×' + h + ', ~' + kb + ' KB)';
            };
            img.src = ev.target.result;
        };
        reader.readAsDataURL(file);
    };

    window.saveCheckPointForm = function(e) {
        e.preventDefault();
        var work = document.getElementById('cp_work_text').value.trim();
        if (!work) return false;

        var btn = document.getElementById('cp_save_btn');
        btn.disabled = true;
        btn.textContent = 'Saving...';

        var fd = new FormData();
        fd.append('id', document.getElementById('cp_id').value);
        fd.append('sheet_code', curSheetCode);
        fd.append('cat_tag', document.getElementById('cp_cat_tag').value.trim());
        fd.append('work_text', work);
        fd.append('std_method', document.getElementById('cp_std_method').value.trim());
        fd.append('freq_tag', document.getElementById('cp_freq_tag').value);
        fd.append('sort_order', document.getElementById('cp_sort_order').value);
        fd.append('is_active', document.getElementById('cp_is_active').value);
        fd.append('remove_photo', document.getElementById('cp_remove_photo').value);
        if (compressedB64) {
            fd.append('compressed_photo_b64', compressedB64);
        }

        fetch(SAVE_URL, { method: 'POST', body: fd, credentials: 'same-origin' })
            .then(function(r){ return r.json(); })
            .then(function(res){
                btn.disabled = false;
                if (res && res.status === 'success') {
                    hasChanges = true;
                    curPoints = res.points || [];
                    renderPointsTable();
                    resetCpForm();
                    var msg = document.getElementById('cpSaveMsg');
                    msg.textContent = '✓ Saved! (Close popup to refresh sheet)';
                    setTimeout(function(){ msg.textContent = ''; }, 3500);
                } else {
                    btn.innerHTML = '&#128190; Save Check Point';
                    alert((res && res.message) ? res.message : 'Error saving check point.');
                }
            })
            .catch(function(){
                btn.disabled = false;
                btn.innerHTML = '&#128190; Save Check Point';
                alert('Network error while saving check point.');
            });
        return false;
    };

    window.toggleCpActive = function(id, makeActive) {
        var fd = new FormData();
        fd.append('sheet_code', curSheetCode);
        fd.append('id', String(id));
        fd.append('is_active', String(makeActive));
        fetch(TOGGLE_URL, { method: 'POST', body: fd, credentials: 'same-origin' })
            .then(function(r){ return r.json(); })
            .then(function(res){
                if (res && res.status === 'success') {
                    hasChanges = true;
                    curPoints = res.points || [];
                    renderPointsTable();
                }
            });
    };
})();
</script>
