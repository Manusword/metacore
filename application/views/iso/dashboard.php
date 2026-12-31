<?php
$s = is_array($summary) ? $summary : array();
$score = intval($s['readiness_score'] ?? 0);
$score_col = ($score >= 80) ? '#16a34a' : (($score >= 50) ? '#d97706' : '#dc2626');

$type_colors = array(
    'manual'           => 'background:#4f46e5;color:#fff;',
    'sop'              => 'background:#0284c7;color:#fff;',
    'policy'           => 'background:#7c3aed;color:#fff;',
    'form'             => 'background:#d97706;color:#fff;',
    'register'         => 'background:#0d9488;color:#fff;',
    'record'           => 'background:#059669;color:#fff;',
    'work instruction' => 'background:#e11d48;color:#fff;',
    'specification'    => 'background:#0891b2;color:#fff;',
    'report'           => 'background:#334155;color:#fff;',
    'chart'            => 'background:#65a30d;color:#fff;',
);

// Ordered QMS Department / Category workflow groups
$groups = array(
    'qms' => array(
        'title'  => '1. QMS Policy, Manual & System Control',
        'sub'    => 'Clauses 4–7 & 9–10 • Policy, Objectives, PFC, Audits, MRM & Risks',
        'icon'   => '🏛',
        'color'  => '#7c3aed',
        'docs'   => array(),
    ),
    'purchase' => array(
        'title'  => '2. Purchase, Supplier & Incoming Raw Material',
        'sub'    => 'Clause 8.4 • Suppliers, RM Purchase, Receipt, RM Specs & Test Records',
        'icon'   => '📦',
        'color'  => '#0d9488',
        'docs'   => array(),
    ),
    'planning' => array(
        'title'  => '3. Planning & Production',
        'sub'    => 'Clauses 8.1 & 8.5 • Wire Planning, Daily RM Req, Machine Plan, DPR & Rewinding',
        'icon'   => '⚙',
        'color'  => '#e37209',
        'docs'   => array(),
    ),
    'quality' => array(
        'title'  => '4. Quality Control & Final Inspection (FG / Lab)',
        'sub'    => 'Clauses 8.6 & 8.7 • FG Testing, Defects, NC Records, TC & PDIR',
        'icon'   => '🔬',
        'color'  => '#0284c7',
        'docs'   => array(),
    ),
    'maintenance' => array(
        'title'  => '5. Maintenance & Calibration',
        'sub'    => 'Clauses 7.1.5 & 8.5 • Breakdowns, TPM & Measuring Equipment Calibration',
        'icon'   => '🛠',
        'color'  => '#d97706',
        'docs'   => array(),
    ),
    'wi' => array(
        'title'  => '6. Work Instructions & SOPs',
        'sub'    => 'Clause 8.5.1 • Operating, Safety, Tool Setting & Manufacturing SOPs',
        'icon'   => '📘',
        'color'  => '#e11d48',
        'docs'   => array(),
    ),
    'other' => array(
        'title'  => '7. HR, Training & Other Records',
        'sub'    => 'Clause 7.2 • Customer Feedback, Training & General Controlled Docs',
        'icon'   => '🗂',
        'color'  => '#475569',
        'docs'   => array(),
    ),
);

$all_docs = isset($s['docs']) && is_array($s['docs']) ? $s['docs'] : array();
foreach ($all_docs as $d) {
    $dn   = strtoupper(trim((string)($d['doc_no'] ?? '')));
    $dt   = strtolower(trim((string)($d['doc_title'] ?? '')));
    $dep  = strtolower(trim((string)($d['department'] ?? '')));
    $typ  = strtolower(trim((string)($d['doc_type'] ?? '')));

    if ($typ === 'work instruction' || strpos($dn, 'WI-') !== false) {
        $groups['wi']['docs'][] = $d;
    } elseif (strpos($dn, 'MNT-') !== false || strpos($dn, 'F-09') !== false || strpos($dep, 'maint') !== false || strpos($dt, 'calibrat') !== false || strpos($dt, 'breakdown') !== false || strpos($dt, 'tpm') !== false) {
        $groups['maintenance']['docs'][] = $d;
    } elseif (strpos($dn, 'PUR-') !== false || strpos($dn, 'STR-') !== false || strpos($dn, 'RMS-') !== false || strpos($dn, 'FRM-06') !== false || strpos($dn, 'FRM-07') !== false || strpos($dn, 'FRM-08') !== false || strpos($dn, 'NCR-01') !== false || strpos($dn, 'QCF-01') !== false || strpos($dep, 'store') !== false || strpos($dep, 'purch') !== false || strpos($dt, 'supplier') !== false || strpos($dt, 'wire receipt') !== false || strpos($dt, 'incoming') !== false || strpos($dt, 'rm ') === 0) {
        $groups['purchase']['docs'][] = $d;
    } elseif (strpos($dn, 'PROD-') !== false && strpos($dt, 'check point') === false) {
        $groups['planning']['docs'][] = $d;
    } elseif (strpos($dep, 'plan') !== false || strpos($dep, 'prod') !== false && strpos($dn, 'PFC') === false && strpos($dn, 'PFD') === false && strpos($dt, 'defect') === false && strpos($dt, 'nc') === false) {
        $groups['planning']['docs'][] = $d;
    } elseif (strpos($dn, 'QCF-02') !== false || strpos($dn, 'QA-') !== false || strpos($dn, 'NCR-02') !== false || strpos($dn, 'CHK-') !== false || strpos($dn, 'PDIR') !== false || strpos($dn, 'TC-') !== false || (strpos($dep, 'qual') !== false && strpos($dn, 'POL-') === false && strpos($dn, 'QM-') === false && strpos($dn, 'SOP-01') === false && strpos($dn, 'PFC') === false && strpos($dn, 'PFD') === false && strpos($dn, 'AUD') === false && strpos($dn, 'RSK') === false && strpos($dn, 'OBJ') === false && strpos($dn, 'CAPA') === false && strpos($dn, 'MRM') === false)) {
        $groups['quality']['docs'][] = $d;
    } elseif (strpos($dn, 'POL-') !== false || strpos($dn, 'QM-') !== false || strpos($dn, 'SOP-01') !== false || strpos($dn, 'PFC') !== false || strpos($dn, 'PFD') !== false || strpos($typ, 'policy') !== false || strpos($typ, 'manual') !== false || strpos($typ, 'chart') !== false || strpos($dt, 'audit') !== false || strpos($dt, 'risk') !== false || strpos($dt, 'objective') !== false || strpos($dt, 'mrm') !== false || strpos($dt, 'capa') !== false || strpos($dt, 'document') !== false) {
        $groups['qms']['docs'][] = $d;
    } else {
        $groups['other']['docs'][] = $d;
    }
}

// Logical priority sort inside each group
$priority_map = array(
    'MCI-QMS-POL-001' => 1, 'MCI-QMS-POL-002' => 2, 'MCI-QMS-QM-01' => 3, 'MCI-QMS-SOP-01' => 4,
    'MCI-QMS-PFD-01'  => 5, 'MCI-QMS-PFC-02'  => 6,
    'MCI-QMS-FRM-06'  => 1, 'MCI-QMS-FRM-07'  => 2, 'MCI-QMS-PUR-01' => 3, 'MCI-QMS-STR-03' => 4,
    'MCI-QMS-FRM-08'  => 5, 'MCI-QMS-RMS-01'  => 6, 'MCI-QMS-RMS-02' => 7, 'MCI-QMS-QCF-01' => 8, 'MCI-QMS-NCR-01' => 9,
    'MCI-PUR-PLN-01'  => 1, 'MCI-PROD-RMR-01' => 2, 'MCI-PROD-PLN-01' => 3, 'MCI-PROD-SUA-03' => 4,
    'MCI-PROD-DPR-01' => 5, 'MCI-PROD-DPE-05' => 6, 'MCI-PROD-WR-02'  => 7, 'MCI-PROD-RWP-01' => 8,
    'MCI-PROD-CHK-01' => 1, 'MCI-QMS-QCF-02'  => 2, 'MCI-QC-SPT-04'   => 3, 'MCI-QMS-QA-09'  => 4, 'MCI-QMS-NCR-02' => 5,
);
foreach ($groups as &$g) {
    usort($g['docs'], function($a, $b) use ($priority_map) {
        $da = strtoupper(trim((string)($a['doc_no'] ?? '')));
        $db = strtoupper(trim((string)($b['doc_no'] ?? '')));
        $pa = isset($priority_map[$da]) ? $priority_map[$da] : 50;
        $pb = isset($priority_map[$db]) ? $priority_map[$db] : 50;
        if ($pa !== $pb) return $pa - $pb;
        return strcmp($da, $db);
    });
}
unset($g);
?>
<style>
    .iso-open-btn {
        display: inline-flex; align-items: center; gap: 4px;
        padding: 3px 9px; border-radius: 5px; font-size: 11px; font-weight: 700;
        cursor: pointer; border: 1px solid var(--erp-border-strong);
        background: var(--erp-surface-2); color: var(--erp-text-strong) !important;
        transition: all 0.14s ease; white-space: nowrap; text-decoration: none !important;
    }
    .iso-open-btn:hover {
        border-color: #e37209; color: #e37209 !important; background: rgba(227,114,9,0.08);
    }
    .iso-cat-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px;
        align-items: start;
    }
    @media (max-width: 1180px) {
        .iso-cat-grid { grid-template-columns: 1fr; }
    }
    .iso-cat-card {
        background: var(--erp-surface-raised);
        border: 1px solid var(--erp-border-strong);
        border-radius: 10px;
        overflow: hidden;
        margin-bottom: 0;
    }
    .iso-cat-hdr {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px;
        padding: 9px 14px;
        background: var(--erp-surface-2);
        border-bottom: 1px solid var(--erp-border-strong);
    }
    .iso-cat-count {
        display: inline-block; padding: 2px 8px; border-radius: 99px;
        font-size: 10.5px; font-weight: 800; color: #fff;
    }
</style>
<div class="main-content" style="color:var(--erp-text);">
    <div class="d-flex flex-wrap align-items-center justify-content-between mb-2" style="gap:10px;">
        <div>
            <h2 style="margin:0; font-size:1.4rem; font-weight:800; color:var(--erp-text-strong);">🏛 ISO 9001:2015 Compliance Hub</h2>
            <div style="font-size:12px; color:var(--erp-text-muted);">
                <?php echo htmlspecialchars($company['full_name'] ?? ($company['name'] ?? 'Metalcore Industries')); ?> — Wire Rope &amp; Strand Quality Management System (QMS)
            </div>
        </div>
        <div class="d-flex align-items-center" style="gap:10px; background:var(--erp-surface-raised); border:1px solid var(--erp-border-strong); border-radius:10px; padding:8px 14px;">
            <div style="text-align:right;">
                <div style="font-size:10px; font-weight:700; text-transform:uppercase; color:var(--erp-text-muted);">Audit Readiness</div>
                <div style="font-size:22px; font-weight:800; color:<?php echo $score_col; ?>; line-height:1.1;"><?php echo $score; ?>%</div>
            </div>
            <div style="width:90px; height:10px; background:var(--erp-surface-2); border-radius:99px; overflow:hidden;">
                <div style="width:<?php echo $score; ?>%; height:100%; background:<?php echo $score_col; ?>;"></div>
            </div>
        </div>
    </div>

    <?php $this->load->view('iso/doc_bar', array('doc' => $doc, 'print_type' => 'documents')); ?>

    <!-- KPI Cards -->
    <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(175px, 1fr)); gap:10px; margin-bottom:14px;">
        <div onclick="loadPage('Iso/documents')" style="cursor:pointer; background:var(--erp-surface-raised); border:1px solid var(--erp-border-strong); border-left:4px solid #0284c7; border-radius:9px; padding:11px 13px;">
            <div style="font-size:10.5px; font-weight:700; color:var(--erp-text-muted); text-transform:uppercase;">Controlled Docs / SOPs</div>
            <div style="font-size:22px; font-weight:800; color:var(--erp-text-strong);"><?php echo intval($s['doc_total'] ?? 0); ?></div>
            <div style="font-size:10.5px; color:#0284c7; font-weight:700;">Clause 7.5 → Manage</div>
        </div>
        <div onclick="loadPage('Iso/calibration')" style="cursor:pointer; background:var(--erp-surface-raised); border:1px solid var(--erp-border-strong); border-left:4px solid <?php echo intval($s['cal_overdue'] ?? 0) > 0 ? '#dc2626' : '#16a34a'; ?>; border-radius:9px; padding:11px 13px;">
            <div style="font-size:10.5px; font-weight:700; color:var(--erp-text-muted); text-transform:uppercase;">Calibration Gauges</div>
            <div style="font-size:22px; font-weight:800; color:var(--erp-text-strong);"><?php echo intval($s['cal_total'] ?? 0); ?></div>
            <div style="font-size:10.5px; color:<?php echo intval($s['cal_overdue'] ?? 0) > 0 ? '#dc2626' : '#16a34a'; ?>; font-weight:700;">
                Overdue: <?php echo intval($s['cal_overdue'] ?? 0); ?> | Soon: <?php echo intval($s['cal_due_soon'] ?? 0); ?>
            </div>
        </div>
        <div onclick="loadPage('Iso/supplier_scorecard')" style="cursor:pointer; background:var(--erp-surface-raised); border:1px solid var(--erp-border-strong); border-left:4px solid #e37209; border-radius:9px; padding:11px 13px;">
            <div style="font-size:10.5px; font-weight:700; color:var(--erp-text-muted); text-transform:uppercase;">Supplier Scorecard</div>
            <div style="font-size:22px; font-weight:800; color:var(--erp-text-strong);">Auto</div>
            <div style="font-size:10.5px; color:#e37209; font-weight:700;">Clause 8.4 → Live Rating</div>
        </div>
        <div onclick="loadPage('Iso/audits')" style="cursor:pointer; background:var(--erp-surface-raised); border:1px solid var(--erp-border-strong); border-left:4px solid #7c3aed; border-radius:9px; padding:11px 13px;">
            <div style="font-size:10.5px; font-weight:700; color:var(--erp-text-muted); text-transform:uppercase;">Audits &amp; MRM</div>
            <div style="font-size:22px; font-weight:800; color:var(--erp-text-strong);"><?php echo intval($s['aud_total'] ?? 0); ?></div>
            <div style="font-size:10.5px; color:#7c3aed; font-weight:700;">Open NCs: <?php echo intval($s['aud_open'] ?? 0); ?></div>
        </div>
        <div onclick="loadPage('Iso/risk_objectives')" style="cursor:pointer; background:var(--erp-surface-raised); border:1px solid var(--erp-border-strong); border-left:4px solid #d97706; border-radius:9px; padding:11px 13px;">
            <div style="font-size:10.5px; font-weight:700; color:var(--erp-text-muted); text-transform:uppercase;">Risks &amp; Objectives</div>
            <div style="font-size:22px; font-weight:800; color:var(--erp-text-strong);"><?php echo intval($s['risk_cnt'] ?? 0); ?> / <?php echo intval($s['obj_cnt'] ?? 0); ?></div>
            <div style="font-size:10.5px; color:#d97706; font-weight:700;">Clauses 6.1 &amp; 6.2</div>
        </div>
        <div onclick="loadPage('Iso/feedback_training')" style="cursor:pointer; background:var(--erp-surface-raised); border:1px solid var(--erp-border-strong); border-left:4px solid #0ea5e9; border-radius:9px; padding:11px 13px;">
            <div style="font-size:10.5px; font-weight:700; color:var(--erp-text-muted); text-transform:uppercase;">Feedback &amp; Training</div>
            <div style="font-size:22px; font-weight:800; color:var(--erp-text-strong);"><?php echo intval($s['fb_cnt'] ?? 0); ?> / <?php echo intval($s['tr_cnt'] ?? 0); ?></div>
            <div style="font-size:10.5px; color:#0ea5e9; font-weight:700;">Avg CSAT: <?php echo $s['fb_avg']; ?>%</div>
        </div>
        <div onclick="loadPage('Governance/capa')" style="cursor:pointer; background:var(--erp-surface-raised); border:1px solid var(--erp-border-strong); border-left:4px solid #dc2626; border-radius:9px; padding:11px 13px;">
            <div style="font-size:10.5px; font-weight:700; color:var(--erp-text-muted); text-transform:uppercase;">Open CAPAs</div>
            <div style="font-size:22px; font-weight:800; color:var(--erp-text-strong);"><?php echo intval($s['capa_open'] ?? 0); ?></div>
            <div style="font-size:10.5px; color:#dc2626; font-weight:700;">Clause 10.2 → Trace</div>
        </div>
    </div>

    <!-- Toolbar: Search + Actions -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap:8px; background:var(--erp-surface-raised); border:1px solid var(--erp-border-strong); border-radius:10px; padding:10px 14px;">
        <div class="d-flex flex-wrap align-items-center" style="gap:8px;">
            <h5 style="margin:0; font-size:14px; font-weight:800; color:var(--erp-text-strong);">📚 Category / Department-Wise QMS Reports</h5>
            <input type="text" id="isoDocSearch" oninput="isoFilterDocs(this.value)" placeholder="Search doc no., title or clause..." class="form-control form-control-sm" style="width:230px;">
        </div>
        <div class="d-flex flex-wrap" style="gap:6px;">
            <a href="<?php echo site_url('Iso/daily_shopfloor_entry'); ?>" target="_blank" rel="noopener" class="iso-btn" style="background:#16a34a; color:#fff; font-weight:800;">&#9889; Date-Wise All-Machine Daily Check &#8599;</a>
            <a href="<?php echo base_url('index.php/Iso/print_report/documents'); ?>" target="_blank" class="iso-btn iso-btn-print">🖨 Print Master List</a>
            <button type="button" class="iso-btn iso-btn-primary" onclick="loadPage('Iso/documents')">✏ Manage Docs / Rev</button>
        </div>
    </div>

    <!-- Category / Department Cards -->
    <div class="iso-cat-grid">
    <?php foreach ($groups as $gkey => $g): if (empty($g['docs'])) continue; ?>
    <div class="iso-cat-card" style="border-top:4px solid <?php echo $g['color']; ?>;">
        <div class="iso-cat-hdr">
            <div>
                <div style="font-size:13px; font-weight:800; color:var(--erp-text-strong);">
                    <?php echo $g['icon'] . ' ' . htmlspecialchars($g['title']); ?>
                </div>
                <div style="font-size:11px; color:var(--erp-text-muted);"><?php echo htmlspecialchars($g['sub']); ?></div>
            </div>
            <span class="iso-cat-count" style="background:<?php echo $g['color']; ?>;"><?php echo count($g['docs']); ?> Docs</span>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-bordered mb-0" style="font-size:11.5px;">
                <thead style="background:var(--erp-surface-2); color:var(--erp-text-strong);">
                    <tr>
                        <th style="width:125px;">Doc No.</th>
                        <th>Document / Report Title</th>
                        <th style="width:95px;">Type</th>
                        <th style="width:55px;" class="text-center">Rev</th>
                        <th style="width:76px;" class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($g['docs'] as $d):
                    $d_route = ltrim((string)($d['erp_route'] ?? ''), '/');
                    $is_qms_print = (stripos($d_route, 'Iso/qms_') === 0 || stripos($d_route, 'Iso/wi_') === 0 || stripos($d_route, 'Iso/print_') === 0 || stripos($d_route, '/print_') !== false);
                    $open_href = $is_qms_print
                        ? base_url('index.php/' . $d_route)
                        : base_url('index.php/Welcome/home?' . $d_route);
                    $t_key = strtolower(trim((string)($d['doc_type'] ?? '')));
                    $t_style = $type_colors[$t_key] ?? 'background:#475569;color:#fff;';
                    $search_blob = strtolower($d['doc_no'] . ' ' . $d['doc_title'] . ' ' . $d['clause_ref'] . ' ' . $d['doc_type'] . ' ' . $d['department']);
                ?>
                    <tr class="iso-doc-row" data-search="<?php echo htmlspecialchars($search_blob); ?>">
                        <td><code style="font-weight:800; color:#0284c7; font-size:11px;"><?php echo htmlspecialchars($d['doc_no']); ?></code></td>
                        <td style="font-weight:600; color:var(--erp-text-strong);">
                            <?php echo htmlspecialchars($d['doc_title']); ?>
                            <?php if (!empty($d['clause_ref'])): ?>
                                <div style="font-size:10px; color:var(--erp-text-muted); font-weight:500;">Clause <?php echo htmlspecialchars($d['clause_ref']); ?><?php echo !empty($d['effective_date']) ? ' • ' . date('d-m-Y', strtotime($d['effective_date'])) : ''; ?></div>
                            <?php endif; ?>
                        </td>
                        <td><span style="display:inline-block;padding:2px 7px;border-radius:99px;font-size:10px;font-weight:700;white-space:nowrap;<?php echo $t_style; ?>"><?php echo htmlspecialchars($d['doc_type']); ?></span></td>
                        <td class="text-center"><strong><?php echo htmlspecialchars($d['rev_no']); ?></strong></td>
                        <td class="text-center">
                            <?php if ($d_route !== ''): ?>
                                <a href="<?php echo $open_href; ?>" target="_blank" rel="noopener" class="iso-open-btn">Open ↗</a>
                            <?php else: ?>
                                <span style="font-size:10px; color:var(--erp-text-muted);">SOP</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endforeach; ?>
    </div>
</div>
<script>
function isoFilterDocs(q) {
    q = (q || '').toLowerCase().trim();
    document.querySelectorAll('.iso-cat-card').forEach(function(card) {
        var visible = 0;
        card.querySelectorAll('.iso-doc-row').forEach(function(row) {
            var ok = !q || (row.getAttribute('data-search') || '').indexOf(q) !== -1;
            row.style.display = ok ? '' : 'none';
            if (ok) visible++;
        });
        card.style.display = (visible > 0 || !q) ? '' : 'none';
    });
}
</script>
