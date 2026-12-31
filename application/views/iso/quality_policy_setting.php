<?php
$qp   = isset($qp) && is_array($qp) ? $qp : array();
$defs = isset($defaults) && is_array($defaults) ? $defaults : array();
$doc  = isset($doc) && is_array($doc) ? $doc : array();
$doc_no = !empty($doc['doc_no']) ? $doc['doc_no'] : 'MCI-QMS-POL-01';
?>
<style>
.qps-wrap { padding: 14px 16px 34px; color: var(--erp-text, #1e293b); }
.qps-top {
    display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;
    padding: 14px 18px; border-radius: 12px; margin-bottom: 14px;
    background: var(--erp-surface, #fff); border: 1px solid var(--erp-border, #e2e8f0);
}
.qps-title { margin: 0; font-size: 19px; font-weight: 800; color: var(--erp-text-strong, #0f172a); display: flex; align-items: center; gap: 9px; }
.qps-sub { font-size: 12px; color: var(--erp-text-muted, #64748b); margin-top: 3px; }
.qps-card {
    background: var(--erp-surface, #fff); border: 1px solid var(--erp-border, #e2e8f0);
    border-radius: 12px; padding: 16px 18px; margin-bottom: 14px;
}
.qps-lbl { display: block; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.3px; color: var(--erp-text-muted, #64748b); margin-bottom: 5px; }
.qps-inp, .qps-ta {
    width: 100%; padding: 8px 11px; font-size: 13px; border-radius: 8px;
    border: 1px solid var(--erp-border-strong, #cbd5e1);
    background: var(--erp-input-bg, #f8fafc); color: var(--erp-text-strong, #0f172a);
}
html[data-theme="dark"] .qps-inp, html[data-theme="dark"] .qps-ta {
    background: var(--erp-surface-2, #1e293b); color: #f8fafc;
}
.qps-inp:focus, .qps-ta:focus { border-color: #e37209; outline: none; box-shadow: 0 0 0 2px rgba(227,114,9,0.18); }
.qps-btn {
    display: inline-flex; align-items: center; gap: 6px; padding: 8px 15px; border-radius: 8px;
    font-size: 12.5px; font-weight: 700; cursor: pointer; text-decoration: none !important;
    border: 1px solid var(--erp-border-strong, #cbd5e1);
    background: var(--erp-surface-2, #f8fafc); color: var(--erp-text-strong, #1e293b) !important;
}
.qps-btn:hover { border-color: #e37209; color: #e37209 !important; }
.qps-btn-primary { background: #e37209; border-color: #e37209; color: #fff !important; }
.qps-btn-primary:hover { background: #c85f04; color: #fff !important; }
</style>

<div class="main-content qps-wrap">
    <div class="qps-top">
        <div>
            <h1 class="qps-title">
                <i class="i-Medal-2" style="color:#e37209;"></i>
                Quality Policy Settings (<?php echo htmlspecialchars($doc_no); ?>)
            </h1>
            <div class="qps-sub">Configure bilingual (English + हिंदी) ISO 9001:2015 Quality Policy stored directly in Company Settings &amp; reflected live on A4 Print Sheet</div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <button type="button" class="qps-btn" onclick="qpsResetDefaults()">↺ Load Standard Template</button>
            <a class="qps-btn qps-btn-primary" target="_blank" href="<?php echo site_url('Iso/qms_quality_policy'); ?>">🖨 View / Print Quality Policy A4 ↗</a>
        </div>
    </div>

    <form id="qpsForm" onsubmit="return saveQualityPolicy(event);">
        <div class="qps-card">
            <div class="row" style="row-gap:12px;">
                <div class="col-md-3 col-6">
                    <label class="qps-lbl">Document No.</label>
                    <input type="text" class="qps-inp" value="<?php echo htmlspecialchars($doc_no); ?>" readonly>
                </div>
                <div class="col-md-2 col-6">
                    <label class="qps-lbl">Revision No.</label>
                    <input type="text" name="rev_no" id="qps_rev_no" class="qps-inp" value="<?php echo htmlspecialchars($qp['rev_no'] ?? '00'); ?>">
                </div>
                <div class="col-md-3 col-6">
                    <label class="qps-lbl">Effective Date</label>
                    <input type="date" name="eff_date" id="qps_eff_date" class="qps-inp" value="<?php echo htmlspecialchars($qp['eff_date'] ?? date('Y-m-d')); ?>">
                </div>
                <div class="col-md-4 col-6">
                    <label class="qps-lbl">Authorized Signatory Title / Name</label>
                    <input type="text" name="signatory" id="qps_signatory" class="qps-inp" value="<?php echo htmlspecialchars($qp['signatory'] ?? ''); ?>">
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6">
                <div class="qps-card">
                    <h4 style="margin:0 0 12px;font-size:14.5px;font-weight:800;color:var(--erp-text-strong);">English Quality Policy</h4>
                    <div style="margin-bottom:12px;">
                        <label class="qps-lbl">Main Policy Statement (English)</label>
                        <textarea name="en_intro" id="qps_en_intro" rows="4" class="qps-ta"><?php echo htmlspecialchars($qp['en_intro'] ?? ''); ?></textarea>
                    </div>
                    <div>
                        <label class="qps-lbl">Commitment Bullet Points (One point per line)</label>
                        <textarea name="en_points" id="qps_en_points" rows="7" class="qps-ta"><?php echo htmlspecialchars($qp['en_points'] ?? ''); ?></textarea>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="qps-card">
                    <h4 style="margin:0 0 12px;font-size:14.5px;font-weight:800;color:var(--erp-text-strong);">हिंदी गुणवत्ता नीति (Hindi Quality Policy)</h4>
                    <div style="margin-bottom:12px;">
                        <label class="qps-lbl">मुख्य नीति वक्तव्य (Hindi Statement)</label>
                        <textarea name="hi_intro" id="qps_hi_intro" rows="4" class="qps-ta"><?php echo htmlspecialchars($qp['hi_intro'] ?? ''); ?></textarea>
                    </div>
                    <div>
                        <label class="qps-lbl">प्रतिबद्धता बिंदु (प्रत्येक लाइन में एक बिंदु)</label>
                        <textarea name="hi_points" id="qps_hi_points" rows="7" class="qps-ta"><?php echo htmlspecialchars($qp['hi_points'] ?? ''); ?></textarea>
                    </div>
                </div>
            </div>
        </div>

        <div style="display:flex;justify-content:flex-end;gap:10px;">
            <button type="submit" class="qps-btn qps-btn-primary" id="qpsSaveBtn" style="padding:10px 26px;font-size:13.5px;">
                💾 Save Quality Policy
            </button>
        </div>
    </form>
</div>

<script>
(function(){
    var DEFS = <?php echo json_encode($defs); ?>;
    window.qpsResetDefaults = function() {
        if (!confirm('Load standard Wire Rope & Strand ISO 9001:2015 Quality Policy template into editor?')) return;
        document.getElementById('qps_en_intro').value  = DEFS.en_intro || '';
        document.getElementById('qps_en_points').value = DEFS.en_points || '';
        document.getElementById('qps_hi_intro').value  = DEFS.hi_intro || '';
        document.getElementById('qps_hi_points').value = DEFS.hi_points || '';
        document.getElementById('qps_signatory').value = DEFS.signatory || '';
    };

    window.saveQualityPolicy = function(e) {
        e.preventDefault();
        var btn = document.getElementById('qpsSaveBtn');
        btn.disabled = true;
        btn.textContent = 'Saving...';
        jQuery.post("<?php echo site_url('Iso/quality_policy_save'); ?>", jQuery('#qpsForm').serialize(), function(res) {
            btn.disabled = false;
            btn.textContent = '💾 Save Quality Policy';
            if (res && res.status === 'success') {
                if (typeof window.erpClearFormDraft === 'function') window.erpClearFormDraft();
                if (typeof fun_message === 'function') fun_message('success', 'Saved', res.message, 'toast-bottom-right');
                else alert(res.message);
            } else {
                alert((res && res.message) ? res.message : 'Failed to save Quality Policy.');
            }
        }, 'json').fail(function() {
            btn.disabled = false;
            btn.textContent = '💾 Save Quality Policy';
            alert('Server error while saving Quality Policy.');
        });
        return false;
    };
})();
</script>
