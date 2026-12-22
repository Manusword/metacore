<?php
$d = (isset($doc) && is_array($doc)) ? $doc : array();
$dno = $d['doc_no'] ?? 'MC-QMS-F-00';
$drev = $d['rev_no'] ?? '00';
$deff = !empty($d['effective_date']) ? date('d-m-Y', strtotime($d['effective_date'])) : date('d-m-Y');
$dcl = $d['clause_ref'] ?? 'ISO 9001:2015';
?>
<div class="d-flex flex-wrap align-items-center justify-content-between mb-3" style="background:var(--erp-surface-raised); border:1px solid var(--erp-border-strong); border-left:4px solid #0284c7; border-radius:8px; padding:8px 12px; gap:8px;">
    <div class="d-flex flex-wrap align-items-center" style="gap:8px; font-size:11.5px;">
        <span style="background:#0284c7; color:#fff; padding:2px 8px; border-radius:4px; font-weight:800; letter-spacing:0.4px;">ISO 9001:2015</span>
        <span style="color:var(--erp-text-strong); font-weight:800;">Doc No: <code><?php echo htmlspecialchars($dno); ?></code></span>
        <span style="color:var(--erp-text-muted);">|</span>
        <span style="color:var(--erp-text-strong); font-weight:700;">Rev: <?php echo htmlspecialchars($drev); ?></span>
        <span style="color:var(--erp-text-muted);">|</span>
        <span style="color:var(--erp-text-muted);">Eff. Date: <strong style="color:var(--erp-text-strong);"><?php echo $deff; ?></strong></span>
        <span style="color:var(--erp-text-muted);">|</span>
        <span style="color:var(--erp-text-muted);">Clause: <strong style="color:#e37209;"><?php echo htmlspecialchars($dcl); ?></strong></span>
    </div>
    <div class="d-flex align-items-center flex-wrap" style="gap:6px;">
        <a href="javascript:void(0)" onclick="if(window.loadPage){loadPage('Iso/dashboard');}else{location.href='<?php echo base_url('index.php/Welcome/home?Iso/dashboard'); ?>';}" class="btn btn-xs btn-secondary" style="font-size:11px; padding:3px 8px;">🏛 ISO Hub</a>
        <?php if (!empty($print_type)): ?>
        <a href="<?php echo base_url('index.php/Iso/print_report/' . $print_type); ?>" target="_blank" class="btn btn-xs" style="background:#e37209; color:#fff; font-size:11px; font-weight:700; padding:3px 10px;">🖨 Print Controlled Copy</a>
        <?php endif; ?>
    </div>
</div>
