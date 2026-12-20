<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<style>
.mp-backdrop { display:none; position:fixed; inset:0; background:rgba(15,23,42,0.7); z-index:1090; align-items:center; justify-content:center; padding:14px; }
.mp-backdrop.open { display:flex; }
.mp-box { width:100%; max-width:680px; max-height:90vh; overflow-y:auto; background:var(--erp-surface-raised); border:1px solid var(--erp-border-strong); border-radius:12px; box-shadow:0 24px 60px rgba(0,0,0,0.5); color:var(--erp-text); }
.mp-hdr { display:flex; justify-content:space-between; align-items:center; padding:12px 16px; border-bottom:1px solid var(--erp-border); background:var(--erp-surface-2); border-radius:12px 12px 0 0; }
.mp-hdr h5 { margin:0; font-size:15px; font-weight:800; color:var(--erp-text-strong); }
.mp-body { padding:14px 16px; }
.mp-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(150px, 1fr)); gap:10px; margin-top:12px; }
.mp-item { background:var(--erp-surface-2); border:1px solid var(--erp-border); border-radius:8px; overflow:hidden; }
.mp-item img { width:100%; height:118px; object-fit:cover; display:block; cursor:pointer; }
.mp-meta { padding:6px 8px; font-size:11px; display:flex; justify-content:space-between; align-items:center; gap:4px; }
</style>

<div id="erpMediaProofModal" class="mp-backdrop" onclick="if(event.target===this) closeMediaProofModal();">
    <div class="mp-box">
        <div class="mp-hdr">
            <h5 id="mp_title">📷 Gate / Dispatch Photo Proof</h5>
            <button type="button" onclick="closeMediaProofModal()" style="background:none;border:none;font-size:22px;cursor:pointer;color:var(--erp-text-strong);">&times;</button>
        </div>
        <div class="mp-body">
            <form id="mp_upload_form" onsubmit="return mpUploadPhoto(event)" enctype="multipart/form-data">
                <input type="hidden" id="mp_mod_type" name="module_type" value="dispatch">
                <input type="hidden" id="mp_ref_id" name="ref_id" value="0">
                <div class="form-row align-items-end">
                    <div class="col-md-4 mb-2">
                        <label style="font-size:11px;font-weight:700;">Photo Type</label>
                        <select name="photo_label" class="form-control form-control-sm">
                            <option>Loading Photo</option>
                            <option>Vehicle / Number Plate</option>
                            <option>Weighbridge Slip</option>
                            <option>Sealed Material / Reels</option>
                            <option>Gate CCTV Snapshot</option>
                        </select>
                    </div>
                    <div class="col-md-5 mb-2">
                        <label style="font-size:11px;font-weight:700;">Capture / Choose Photo *</label>
                        <input type="file" name="photo" id="mp_file_inp" accept="image/*" capture="environment" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-3 mb-2">
                        <button type="submit" id="mp_up_btn" class="btn btn-sm btn-primary w-100">⬆ Upload Photo</button>
                    </div>
                </div>
            </form>
            <div id="mp_gallery" class="mp-grid"></div>
        </div>
    </div>
</div>

<script>
if (!window._erpMediaProofInit) {
    window._erpMediaProofInit = true;
    window.closeMediaProofModal = function() { $('#erpMediaProofModal').removeClass('open'); };
    window.openMediaProofModal = function(modType, refId, labelTitle) {
        $('#mp_mod_type').val(modType);
        $('#mp_ref_id').val(refId);
        $('#mp_title').html('📷 Photo Proof — ' + (labelTitle || (modType.toUpperCase() + ' #' + refId)));
        $('#mp_file_inp').val('');
        $('#erpMediaProofModal').addClass('open');
        mpLoadGallery();
    };
    window.mpLoadGallery = function() {
        var mt = $('#mp_mod_type').val(), rid = $('#mp_ref_id').val();
        $('#mp_gallery').html('<div style="grid-column:1/-1;text-align:center;padding:18px;font-size:12px;color:var(--erp-text-muted);">Loading photos...</div>');
        $.getJSON('<?php echo base_url("index.php/Insights/media_list"); ?>', { module_type: mt, ref_id: rid }, function(res) {
            var rows = (res && res.rows) ? res.rows : [];
            if (!rows.length) {
                $('#mp_gallery').html('<div style="grid-column:1/-1;text-align:center;padding:20px;font-size:12px;color:var(--erp-text-muted);">No loading / gate photos uploaded yet. Use camera or choose a file above.</div>');
                return;
            }
            var html = '';
            rows.forEach(function(r) {
                html += '<div class="mp-item"><a href="' + r.url + '" target="_blank"><img src="' + r.url + '" alt="Proof"></a>'
                    + '<div class="mp-meta"><div style="min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><b>' + $('<div>').text(r.photo_label).html() + '</b><br><small style="color:var(--erp-text-muted);">' + r.uploaded_at + '</small></div>'
                    + '<button type="button" class="btn btn-xs btn-outline-danger" onclick="mpDelPhoto(' + r.id + ')">&times;</button></div></div>';
            });
            $('#mp_gallery').html(html);
        });
    };
    window.mpUploadPhoto = function(e) {
        e.preventDefault();
        var fd = new FormData(document.getElementById('mp_upload_form'));
        $('#mp_up_btn').prop('disabled', true).text('Uploading...');
        $.ajax({
            url: '<?php echo base_url("index.php/Insights/media_upload"); ?>',
            type: 'POST', data: fd, processData: false, contentType: false, dataType: 'json',
            success: function(r) {
                $('#mp_up_btn').prop('disabled', false).text('⬆ Upload Photo');
                if (r && r.status === 'success') { $('#mp_file_inp').val(''); mpLoadGallery(); }
                else alert('⚠️ ' + (r ? r.message : 'Upload failed'));
            },
            error: function() { $('#mp_up_btn').prop('disabled', false).text('⬆ Upload Photo'); alert('Network error uploading photo.'); }
        });
        return false;
    };
    window.mpDelPhoto = function(id) {
        if (!confirm('Delete this photo proof?')) return;
        $.post('<?php echo base_url("index.php/Insights/media_delete"); ?>', { id: id }, function() { mpLoadGallery(); }, 'json');
    };
}
</script>
