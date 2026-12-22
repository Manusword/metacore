<?php
$d = (isset($doc) && is_array($doc)) ? $doc : array();
$dno = $d['doc_no'] ?? 'MC-QMS-F-00';
$drev = $d['rev_no'] ?? '00';
$deff = !empty($d['effective_date']) ? date('d-m-Y', strtotime($d['effective_date'])) : date('d-m-Y');
$dcl = $d['clause_ref'] ?? 'ISO 9001:2015';
?>
<style>
    /* Bulletproof ISO Button & Badge Contrast (Works in Both Light & Dark Themes) */
    .iso-btn {
        display: inline-flex !important; align-items: center; justify-content: center; gap: 4px;
        padding: 4px 10px !important; border-radius: 6px !important;
        font-size: 11px !important; font-weight: 700 !important; line-height: 1.35 !important;
        text-decoration: none !important; cursor: pointer !important; white-space: nowrap;
        border: 1px solid transparent !important; transition: filter 0.14s ease, border-color 0.14s ease;
    }
    .iso-btn:hover { filter: brightness(0.93); }
    .iso-btn-sm { padding: 2px 7px !important; font-size: 10.5px !important; }
    .iso-btn-print   { background: #e37209 !important; color: #ffffff !important; border-color: #c25a00 !important; }
    .iso-btn-hub     { background: #334155 !important; color: #ffffff !important; border-color: #1e293b !important; }
    .iso-btn-primary { background: #1d4ed8 !important; color: #ffffff !important; border-color: #1e40af !important; }
    .iso-btn-sec     { background: #475569 !important; color: #ffffff !important; border-color: #334155 !important; }
    .iso-btn-ok      { background: #15803d !important; color: #ffffff !important; border-color: #166534 !important; }
    .iso-btn-edit    { background: #f59e0b !important; color: #111827 !important; border-color: #d97706 !important; }
    .iso-btn-del     { background: #dc2626 !important; color: #ffffff !important; border-color: #b91c1c !important; }

    /* High-contrast ISO Status / Grade Pills */
    .iso-pill {
        display: inline-block; padding: 2px 8px; border-radius: 999px;
        font-size: 10.5px; font-weight: 700; white-space: nowrap; line-height: 1.3;
    }
    .iso-pill-ok     { background: #dcfce7 !important; color: #166534 !important; border: 1px solid #86efac !important; }
    .iso-pill-warn   { background: #fef3c7 !important; color: #92400e !important; border: 1px solid #fcd34d !important; }
    .iso-pill-danger { background: #fee2e2 !important; color: #991b1b !important; border: 1px solid #fca5a5 !important; }
    .iso-pill-muted  { background: #e2e8f0 !important; color: #1e293b !important; border: 1px solid #cbd5e1 !important; }
    .iso-pill-info   { background: rgba(227,114,9,0.14) !important; color: #b45309 !important; border: 1px solid rgba(227,114,9,0.38) !important; }
</style>
<div class="d-flex flex-wrap align-items-center justify-content-between mb-3" style="background:var(--erp-surface-raised); border:1px solid var(--erp-border-strong); border-left:4px solid #0284c7; border-radius:8px; padding:8px 12px; gap:8px;">
    <div class="d-flex flex-wrap align-items-center" style="gap:8px; font-size:11.5px;">
        <span style="background:#0284c7; color:#ffffff !important; padding:2px 8px; border-radius:4px; font-weight:800; letter-spacing:0.4px;">ISO 9001:2015</span>
        <span style="color:var(--erp-text-strong); font-weight:800;">Doc No: <code><?php echo htmlspecialchars($dno); ?></code></span>
        <span style="color:var(--erp-text-muted);">|</span>
        <span style="color:var(--erp-text-strong); font-weight:700;">Rev: <?php echo htmlspecialchars($drev); ?></span>
        <span style="color:var(--erp-text-muted);">|</span>
        <span style="color:var(--erp-text-muted);">Eff. Date: <strong style="color:var(--erp-text-strong);"><?php echo $deff; ?></strong></span>
        <span style="color:var(--erp-text-muted);">|</span>
        <span style="color:var(--erp-text-muted);">Clause: <strong style="color:#e37209;"><?php echo htmlspecialchars($dcl); ?></strong></span>
    </div>
    <div class="d-flex align-items-center flex-wrap" style="gap:6px;">
        <button type="button" class="iso-btn" style="background:#0088cc !important; color:#ffffff !important; border-color:#006ba1 !important;" onclick="isoSendTelegramDigest()" title="Send ISO Calibration, Audit, Feedback &amp; Training reminders to Telegram">📲 TG Reminder</button>
        <a href="javascript:void(0)" onclick="if(window.loadPage){loadPage('Iso/dashboard');}else{location.href='<?php echo base_url('index.php/Welcome/home?Iso/dashboard'); ?>';}" class="iso-btn iso-btn-hub">🏛 ISO Hub</a>
        <?php if (!empty($print_type)): ?>
        <a href="<?php echo base_url('index.php/Iso/print_report/' . $print_type); ?>" target="_blank" class="iso-btn iso-btn-print">🖨 Print Controlled Copy</a>
        <?php endif; ?>
    </div>
</div>
<script>
window.isoGo = function(route) {
    route = String(route || '').replace(/^\/+/, '');
    if (typeof window.isoLoadSpa === 'function') { window.isoLoadSpa(route); return; }
    window.location.href = '<?php echo base_url('index.php/Welcome/home?'); ?>' + route;
};
if (typeof window.loadPage !== 'function') {
    window.loadPage = window.isoGo;
}
if (typeof window.isoSendTelegramDigest !== 'function') {
    window.isoSendTelegramDigest = function() {
        $.post('<?php echo base_url('index.php/Iso/send_reminders_telegram'); ?>', {}, function(r) {
            if (r && r.ok) alert('📲 ISO 9001 reminders sent to Telegram! (' + (r.sent || 1) + ' chat)');
            else alert('⚠️ ' + ((r && r.error) || 'Could not send Telegram reminder'));
        }, 'json').fail(function(){ alert('⚠️ Network error sending Telegram reminder.'); });
    };
}
</script>
