<?php
$s = is_array($summary) ? $summary : array();
$score = intval($s['readiness_score'] ?? 0);
$score_col = ($score >= 80) ? '#16a34a' : (($score >= 50) ? '#d97706' : '#dc2626');
?>
<style>
    .iso-open-btn {
        display: inline-flex; align-items: center; gap: 4px;
        padding: 3px 9px; border-radius: 5px; font-size: 11px; font-weight: 700;
        cursor: pointer; border: 1px solid var(--erp-border-strong);
        background: var(--erp-surface-2); color: var(--erp-text-strong);
        transition: all 0.14s ease; white-space: nowrap;
    }
    .iso-open-btn:hover {
        border-color: #e37209; color: #e37209; background: rgba(227,114,9,0.08);
    }
    .iso-row-review {
        background: rgba(227, 114, 9, 0.09) !important;
    }
    .iso-row-review td:first-child {
        border-left: 4px solid #e37209 !important;
    }
    .iso-open-btn-new {
        background: #e37209 !important; color: #ffffff !important; border-color: #c25e04 !important;
    }
    .iso-open-btn-new:hover {
        background: #c25e04 !important; color: #ffffff !important;
    }
    .iso-new-tag {
        display: inline-block; background: #e37209; color: #fff;
        font-size: 9px; font-weight: 800; padding: 1px 5px;
        border-radius: 3px; margin-left: 5px; vertical-align: middle; letter-spacing: 0.3px;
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

    <!-- Master List of Controlled ISO 9001:2015 Documents -->
    <div style="background:var(--erp-surface-raised); border:1px solid var(--erp-border-strong); border-radius:10px; padding:12px 14px;">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap:8px;">
            <h5 style="margin:0; font-size:14px; font-weight:800; color:var(--erp-text-strong);">📚 Master Document Control Index (ISO 9001:2015)</h5>
            <div class="d-flex" style="gap:6px;">
                <a href="<?php echo base_url('index.php/Iso/print_report/documents'); ?>" target="_blank" class="iso-btn iso-btn-print">🖨 Print Master List</a>
                <button type="button" class="iso-btn iso-btn-primary" onclick="loadPage('Iso/documents')">✏ Manage Docs / Rev</button>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-bordered mb-0" style="font-size:12px;">
                <thead style="background:var(--erp-surface-2); color:var(--erp-text-strong);">
                    <tr>
                        <th style="width:130px;">Doc No.</th>
                        <th>Document / Report Title</th>
                        <th style="width:85px;">Type</th>
                        <th style="width:85px;">Clause</th>
                        <th style="width:95px;">Dept</th>
                        <th style="width:55px;" class="text-center">Rev</th>
                        <th style="width:95px;">Eff. Date</th>
                        <th style="width:110px;">Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php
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
                $new_review_docs = array('MCI-PROD-CHK-01','MCI-QMS-NCR-02');
                foreach (($s['docs'] ?? array()) as $d):
                    $d_route = ltrim((string)($d['erp_route'] ?? ''), '/');
                    $is_qms_print = (stripos($d_route, 'Iso/qms_') === 0 || stripos($d_route, 'Iso/wi_') === 0 || stripos($d_route, 'Iso/print_') === 0);
                    $is_review_new = in_array((string)($d['doc_no'] ?? ''), $new_review_docs, true);
                    $open_href = $is_qms_print
                        ? base_url('index.php/' . $d_route)
                        : base_url('index.php/Welcome/home?' . $d_route);
                    $t_key = strtolower(trim((string)($d['doc_type'] ?? '')));
                    $t_style = $type_colors[$t_key] ?? 'background:#475569;color:#fff;';
                ?>
                    <tr class="<?php echo $is_review_new ? 'iso-row-review' : ''; ?>">
                        <td><code style="font-weight:800; color:<?php echo $is_review_new ? '#d97706' : '#0284c7'; ?>;"><?php echo htmlspecialchars($d['doc_no']); ?></code></td>
                        <td style="font-weight:600; color:var(--erp-text-strong);">
                            <?php echo htmlspecialchars($d['doc_title']); ?>
                            <?php if ($is_review_new): ?><span class="iso-new-tag">REVIEW</span><?php endif; ?>
                        </td>
                        <td><span style="display:inline-block;padding:2px 8px;border-radius:99px;font-size:10.5px;font-weight:700;white-space:nowrap;<?php echo $t_style; ?>"><?php echo htmlspecialchars($d['doc_type']); ?></span></td>
                        <td><?php echo htmlspecialchars($d['clause_ref']); ?></td>
                        <td><?php echo htmlspecialchars($d['department']); ?></td>
                        <td class="text-center"><strong><?php echo htmlspecialchars($d['rev_no']); ?></strong></td>
                        <td><?php echo !empty($d['effective_date']) ? date('d-m-Y', strtotime($d['effective_date'])) : '-'; ?></td>
                        <td>
                            <?php if ($d_route !== ''): ?>
                                <a href="<?php echo $open_href; ?>" target="_blank" rel="noopener" class="iso-open-btn <?php echo $is_review_new ? 'iso-open-btn-new' : ''; ?>" style="text-decoration:none !important;"><?php echo $is_review_new ? 'Review ↗' : 'Open ↗'; ?></a>
                            <?php else: ?>
                                <span style="font-size:10.5px; color:var(--erp-text-muted);">SOP Ref</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
