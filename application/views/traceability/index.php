<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$company_name  = !empty($company['full_name']) ? (string)$company['full_name'] : 'Metalcore Industries';
$initial_query = isset($initial_query) ? (string)$initial_query : '';
$is_default    = !empty($is_default);
$recent_chips  = isset($recent_chips) && is_array($recent_chips) ? $recent_chips : array();
$candidates    = isset($candidates) && is_array($candidates) ? $candidates : array();
$selected      = isset($selected) ? $selected : null;
$chain         = isset($chain) ? $chain : null;

$init_mb = (!empty($chain['mass_balance']) && is_array($chain['mass_balance'])) ? $chain['mass_balance'] : array();
$init_conn = intval($chain['connected_stages'] ?? 0);
$init_red  = isset($chain['red_gaps']) ? count($chain['red_gaps']) : 0;
$init_amb  = isset($chain['amber_gaps']) ? count($chain['amber_gaps']) : 0;

$base_idx = base_url('index.php/');
$ajax_url = base_url('index.php/Traceability/search_ajax');

$init_payload = array(
    'query'      => $initial_query,
    'is_default' => $is_default,
    'candidates' => $candidates,
    'selected'   => $selected,
    'chain'      => $chain,
);
?>
<style>
.tr-wrap {
    padding: 16px 18px 36px;
    color: var(--erp-text);
    max-width: 1480px;
    margin: 0 auto;
    font-family: inherit;
}
/* Header */
.tr-head {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 14px;
}
.tr-title {
    margin: 0;
    font-size: 21px;
    font-weight: 800;
    color: var(--erp-text-strong);
    display: flex;
    align-items: center;
    gap: 8px;
}
.tr-sub {
    font-size: 12.5px;
    color: var(--erp-text-muted);
    margin-top: 3px;
}
.tr-head-actions {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}
.tr-comp-pill {
    font-size: 11.5px;
    font-weight: 700;
    padding: 5px 11px;
    border-radius: 999px;
    background: var(--erp-surface-alt);
    border: 1px solid var(--erp-border);
    color: var(--erp-text-strong);
}
.tr-btn {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 6px 12px;
    border-radius: 7px;
    font-size: 12px;
    font-weight: 700;
    border: 1px solid var(--erp-border);
    background: var(--erp-surface);
    color: var(--erp-text-strong);
    cursor: pointer;
    text-decoration: none !important;
    transition: all 0.15s ease;
    white-space: nowrap;
}
.tr-btn:hover {
    border-color: #e37209;
    color: #e37209;
}
.tr-btn-accent {
    background: #e37209;
    border-color: #e37209;
    color: #ffffff !important;
}
.tr-btn-accent:hover {
    background: #c96206;
    border-color: #c96206;
    color: #ffffff !important;
}
.tr-btn-xs {
    padding: 3px 9px;
    font-size: 11px;
    border-radius: 6px;
}
.tr-btn-print {
    background: var(--erp-surface-alt);
    border-color: var(--erp-border-strong);
    color: var(--erp-text-strong);
}
.tr-btn-print:hover {
    background: rgba(227, 114, 9, 0.12);
    border-color: #e37209;
    color: #e37209;
}
.tr-btn-fix-red {
    background: rgba(220, 38, 38, 0.11);
    border: 1px solid rgba(220, 38, 38, 0.45);
    color: #dc2626 !important;
}
.tr-btn-fix-red:hover {
    background: #dc2626;
    color: #fff !important;
}
.tr-btn-fix-amber {
    background: rgba(217, 119, 6, 0.12);
    border: 1px solid rgba(217, 119, 6, 0.45);
    color: #b45309 !important;
}
html[data-theme="dark"] .tr-btn-fix-amber { color: #fbbf24 !important; }
html[data-theme="dark"] .tr-btn-fix-red { color: #f87171 !important; }
.tr-btn-fix-amber:hover {
    background: #d97706;
    color: #fff !important;
}

/* FG -> RM Genealogy & AI Optimizer Panels */
.tr-gen-card {
    background: var(--erp-surface);
    border: 1.5px solid var(--erp-border-strong);
    border-radius: 12px;
    padding: 14px 16px;
    margin-bottom: 14px;
    box-shadow: var(--erp-shadow);
}
.tr-gen-card.opt-card {
    border-color: rgba(16, 185, 129, 0.45);
}
.tr-gen-hdr {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    flex-wrap: wrap;
    gap: 10px;
    padding-bottom: 10px;
    margin-bottom: 12px;
    border-bottom: 1px solid var(--erp-border);
}
.tr-gen-title {
    margin: 0;
    font-size: 15px;
    font-weight: 800;
    color: var(--erp-text-strong);
    display: flex;
    align-items: center;
    gap: 7px;
}
.tr-gen-sub {
    font-size: 11.5px;
    color: var(--erp-text-muted);
    margin-top: 2px;
}
.tr-gen-boxes {
    display: grid;
    grid-template-columns: repeat(4, minmax(190px, 1fr));
    gap: 10px;
    margin-bottom: 12px;
}
@media (max-width: 1024px) { .tr-gen-boxes { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 600px) { .tr-gen-boxes { grid-template-columns: 1fr; } }
.tr-gen-box {
    background: var(--erp-surface-alt);
    border: 1px solid var(--erp-border);
    border-radius: 9px;
    padding: 9px 11px;
}
.tr-gen-box-lbl {
    font-size: 10px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    color: var(--erp-text-muted);
}
.tr-gen-box-val {
    font-size: 14.5px;
    font-weight: 800;
    color: var(--erp-text-strong);
    margin-top: 2px;
}
.tr-gen-box-meta {
    font-size: 11px;
    color: var(--erp-text-muted);
    margin-top: 3px;
    line-height: 1.38;
}
.tr-opt-banner {
    padding: 11px 13px;
    border-radius: 9px;
    background: rgba(16, 185, 129, 0.10);
    border: 1px solid rgba(16, 185, 129, 0.38);
    color: var(--erp-text-strong);
    font-size: 12.5px;
    line-height: 1.48;
    margin-bottom: 12px;
}
.tr-recipe-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 9px;
    margin-top: 8px;
}
.tr-recipe-step {
    background: var(--erp-surface-alt);
    border: 1px solid var(--erp-border);
    border-radius: 9px;
    padding: 9px 11px;
}
.tr-recipe-step.st-upgrade_ready { border-left: 3.5px solid #10b981; }
.tr-recipe-step.st-action { border-left: 3.5px solid #f59e0b; }
.tr-recipe-step.st-guide, .tr-recipe-step.st-tip { border-left: 3.5px solid #6366f1; }

/* Search Panel */
.tr-search-card {
    background: var(--erp-surface);
    border: 1px solid var(--erp-border);
    border-radius: 12px;
    padding: 15px 16px;
    margin-bottom: 14px;
    box-shadow: var(--erp-shadow);
}
.tr-search-row {
    display: flex;
    gap: 8px;
    align-items: center;
    flex-wrap: wrap;
}
.tr-search-input-wrap {
    flex: 1 1 340px;
    position: relative;
}
.tr-search-input {
    width: 100%;
    height: 42px;
    padding: 0 38px 0 38px;
    border-radius: 9px;
    border: 1.5px solid var(--erp-border-strong);
    background: var(--erp-input-bg);
    color: var(--erp-text-strong);
    font-size: 13.5px;
    font-weight: 600;
    outline: none;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
}
.tr-search-input:focus {
    border-color: #e37209;
    box-shadow: 0 0 0 3px rgba(227, 114, 9, 0.16);
}
.tr-search-ico {
    position: absolute;
    left: 12px;
    top: 50%;
    transform: translateY(-50%);
    font-size: 15px;
    pointer-events: none;
    opacity: 0.7;
}
.tr-search-clear {
    position: absolute;
    right: 10px;
    top: 50%;
    transform: translateY(-50%);
    border: none;
    background: transparent;
    color: var(--erp-text-muted);
    font-size: 16px;
    cursor: pointer;
    padding: 2px 5px;
    display: none;
}
.tr-chips-wrap {
    margin-top: 11px;
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 6px;
}
.tr-chips-lbl {
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    color: var(--erp-text-muted);
    margin-right: 4px;
}
.tr-chip {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 4px 10px;
    border-radius: 999px;
    border: 1px solid var(--erp-border);
    background: var(--erp-surface-alt);
    color: var(--erp-text-strong);
    font-size: 11.5px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.15s ease;
}
.tr-chip:hover, .tr-chip.active {
    border-color: #e37209;
    background: rgba(227, 114, 9, 0.13);
    color: #e37209;
}
.tr-chip-tag {
    font-size: 9.5px;
    font-weight: 800;
    text-transform: uppercase;
    padding: 1px 5px;
    border-radius: 4px;
    background: var(--erp-surface);
    color: var(--erp-text-muted);
    border: 1px solid var(--erp-border-soft);
}

/* Candidate Switcher */
.tr-cand-bar {
    background: var(--erp-surface-alt);
    border: 1px solid var(--erp-border);
    border-radius: 10px;
    padding: 10px 12px;
    margin-bottom: 14px;
}
.tr-cand-title {
    font-size: 11.5px;
    font-weight: 800;
    color: var(--erp-text-muted);
    text-transform: uppercase;
    margin-bottom: 7px;
}
.tr-cand-list {
    display: flex;
    flex-wrap: wrap;
    gap: 7px;
}
.tr-cand-btn {
    text-align: left;
    padding: 6px 11px;
    border-radius: 8px;
    border: 1px solid var(--erp-border);
    background: var(--erp-surface);
    color: var(--erp-text-strong);
    cursor: pointer;
    font-size: 11.5px;
    transition: all 0.15s ease;
}
.tr-cand-btn:hover { border-color: #e37209; }
.tr-cand-btn.active {
    border-color: #e37209;
    box-shadow: 0 0 0 2px rgba(227, 114, 9, 0.22);
    background: rgba(227, 114, 9, 0.08);
}

/* Default banner */
.tr-info-banner {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
    padding: 9px 13px;
    border-radius: 9px;
    background: rgba(227, 114, 9, 0.09);
    border: 1px solid rgba(227, 114, 9, 0.3);
    color: var(--erp-text-strong);
    font-size: 12px;
    margin-bottom: 13px;
}

/* Executive KPI + Mass Balance */
.tr-kpi-grid {
    display: grid;
    grid-template-columns: repeat(6, minmax(135px, 1fr));
    gap: 10px;
    margin-bottom: 14px;
}
@media (max-width: 1150px) { .tr-kpi-grid { grid-template-columns: repeat(3, 1fr); } }
@media (max-width: 640px)  { .tr-kpi-grid { grid-template-columns: repeat(2, 1fr); } }
.tr-kpi {
    background: var(--erp-surface);
    border: 1px solid var(--erp-border);
    border-radius: 10px;
    padding: 11px 13px;
}
.tr-kpi-lbl {
    font-size: 10.5px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.35px;
    color: var(--erp-text-muted);
    margin-bottom: 4px;
}
.tr-kpi-val {
    font-size: 18px;
    font-weight: 800;
    color: var(--erp-text-strong);
    line-height: 1.2;
}
.tr-kpi-sub {
    font-size: 11px;
    color: var(--erp-text-muted);
    margin-top: 3px;
}
.tr-kpi.tone-ok    { border-top: 3px solid #16a34a; }
.tr-kpi.tone-amber { border-top: 3px solid #d97706; }
.tr-kpi.tone-red   { border-top: 3px solid #dc2626; }
.tr-kpi.tone-acc   { border-top: 3px solid #e37209; }

/* 8-Stage Connected Stepper */
.tr-stepper-card {
    background: var(--erp-surface);
    border: 1px solid var(--erp-border);
    border-radius: 12px;
    padding: 13px 14px;
    margin-bottom: 14px;
    overflow-x: auto;
}
.tr-stepper-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 10px;
}
.tr-stepper-title {
    font-size: 12px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    color: var(--erp-text-muted);
}
.tr-filter-tabs {
    display: inline-flex;
    gap: 5px;
}
.tr-ftab {
    padding: 4px 10px;
    border-radius: 6px;
    font-size: 11.5px;
    font-weight: 700;
    border: 1px solid var(--erp-border);
    background: var(--erp-surface-alt);
    color: var(--erp-text-muted);
    cursor: pointer;
}
.tr-ftab.active {
    background: #e37209;
    border-color: #e37209;
    color: #fff;
}
.tr-stepper {
    display: flex;
    align-items: stretch;
    gap: 6px;
    min-width: 820px;
}
.tr-step-node {
    flex: 1 1 0;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    padding: 8px 9px;
    border-radius: 9px;
    border: 1.5px solid var(--erp-border);
    background: var(--erp-surface-alt);
    cursor: pointer;
    text-align: left;
    transition: transform 0.12s ease, border-color 0.15s ease;
    position: relative;
}
.tr-step-node:hover {
    transform: translateY(-2px);
    border-color: #e37209;
}
.tr-step-node.st-ok    { border-color: rgba(22, 163, 74, 0.45); background: rgba(22, 163, 74, 0.06); }
.tr-step-node.st-amber { border-color: rgba(217, 119, 6, 0.55); background: rgba(217, 119, 6, 0.08); }
.tr-step-node.st-red   { border-color: rgba(220, 38, 38, 0.55); background: rgba(220, 38, 38, 0.07); }
.tr-step-arrow {
    display: flex;
    align-items: center;
    color: var(--erp-text-muted);
    font-weight: 800;
    font-size: 14px;
    opacity: 0.6;
}
.tr-step-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 4px;
}
.tr-step-num {
    font-size: 10px;
    font-weight: 800;
    color: var(--erp-text-muted);
}
.tr-dot {
    width: 9px;
    height: 9px;
    border-radius: 50%;
    display: inline-block;
}
.tr-dot.st-ok    { background: #16a34a; }
.tr-dot.st-amber { background: #d97706; }
.tr-dot.st-red   { background: #dc2626; }
.tr-step-name {
    font-size: 11.5px;
    font-weight: 800;
    color: var(--erp-text-strong);
    line-height: 1.25;
}
.tr-step-meta {
    font-size: 10px;
    color: var(--erp-text-muted);
    margin-top: 4px;
}

/* Gap Summary Box */
.tr-gaps-summary {
    background: var(--erp-surface);
    border: 1.5px solid rgba(220, 38, 38, 0.45);
    border-left: 5px solid #dc2626;
    border-radius: 10px;
    padding: 12px 14px;
    margin-bottom: 16px;
}
.tr-gaps-summary.amber-only {
    border-color: rgba(217, 119, 6, 0.5);
    border-left-color: #d97706;
}
.tr-gaps-summary-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 8px;
}
.tr-gaps-summary-title {
    font-size: 13.5px;
    font-weight: 800;
    color: var(--erp-text-strong);
}
.tr-gap-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
    padding: 8px 10px;
    border-radius: 8px;
    margin-top: 6px;
    border: 1px solid var(--erp-border-soft);
    background: var(--erp-surface-alt);
}
.tr-gap-item.sev-red {
    border-color: rgba(220, 38, 38, 0.32);
    background: rgba(220, 38, 38, 0.05);
}
.tr-gap-item.sev-amber {
    border-color: rgba(217, 119, 6, 0.32);
    background: rgba(217, 119, 6, 0.06);
}
.tr-gap-text { flex: 1 1 320px; }
.tr-gap-t { font-size: 12.5px; font-weight: 800; color: var(--erp-text-strong); }
.tr-gap-d { font-size: 11.5px; color: var(--erp-text-muted); margin-top: 2px; }

/* Vertical 8-Stage Timeline */
.tr-timeline {
    position: relative;
    padding-left: 26px;
}
.tr-timeline::before {
    content: '';
    position: absolute;
    left: 11px;
    top: 14px;
    bottom: 14px;
    width: 3px;
    background: var(--erp-border);
    border-radius: 3px;
}
.tr-stage-card {
    position: relative;
    background: var(--erp-surface);
    border: 1px solid var(--erp-border);
    border-left: 5px solid #16a34a;
    border-radius: 11px;
    margin-bottom: 15px;
    box-shadow: var(--erp-shadow);
    overflow: hidden;
}
.tr-stage-card.st-amber {
    border-color: rgba(217, 119, 6, 0.52);
    border-left: 5px solid #d97706;
}
.tr-stage-card.st-red {
    border-color: rgba(220, 38, 38, 0.55);
    border-left: 5px solid #dc2626;
}
.tr-stage-pin {
    position: absolute;
    left: -26px;
    top: 16px;
    width: 22px;
    height: 22px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 11px;
    font-weight: 800;
    color: #fff;
    background: #16a34a;
    box-shadow: 0 0 0 3px var(--erp-bg);
}
.tr-stage-card.st-amber .tr-stage-pin { background: #d97706; }
.tr-stage-card.st-red   .tr-stage-pin { background: #dc2626; }

.tr-stage-hdr {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
    padding: 12px 15px;
    border-bottom: 1px solid var(--erp-border-soft);
    background: var(--erp-surface-alt);
}
.tr-stage-title-wrap {
    display: flex;
    align-items: center;
    gap: 9px;
}
.tr-stage-ico { font-size: 19px; line-height: 1; }
.tr-stage-name {
    font-size: 15px;
    font-weight: 800;
    color: var(--erp-text-strong);
    margin: 0;
}
.tr-stage-sub {
    font-size: 11.5px;
    color: var(--erp-text-muted);
}
.tr-stage-right {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 6px;
}
.tr-status-pill {
    font-size: 11px;
    font-weight: 800;
    padding: 3px 9px;
    border-radius: 999px;
    white-space: nowrap;
}
.tr-status-pill.st-ok    { background: rgba(22, 163, 74, 0.14); color: #15803d; border: 1px solid rgba(22, 163, 74, 0.35); }
.tr-status-pill.st-amber { background: rgba(217, 119, 6, 0.15); color: #b45309; border: 1px solid rgba(217, 119, 6, 0.4); }
.tr-status-pill.st-red   { background: rgba(220, 38, 38, 0.14); color: #dc2626; border: 1px solid rgba(220, 38, 38, 0.4); }
html[data-theme="dark"] .tr-status-pill.st-ok    { color: #4ade80; }
html[data-theme="dark"] .tr-status-pill.st-amber { color: #fbbf24; }
html[data-theme="dark"] .tr-status-pill.st-red   { color: #f87171; }

.tr-stage-body {
    padding: 13px 15px;
}
.tr-sub-heading {
    font-size: 11.5px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    color: var(--erp-text-muted);
    margin: 12px 0 7px;
}
.tr-sub-heading:first-child { margin-top: 0; }

/* Tables inside stages */
.tr-tbl-wrap {
    width: 100%;
    overflow-x: auto;
}
.tr-tbl {
    width: 100%;
    border-collapse: collapse;
    font-size: 12px;
    color: var(--erp-text);
}
.tr-tbl th {
    background: var(--erp-thead-bg);
    color: var(--erp-text-label);
    font-size: 10.5px;
    font-weight: 700;
    text-transform: uppercase;
    padding: 7px 8px;
    border-bottom: 1px solid var(--erp-border);
    text-align: left;
    white-space: nowrap;
}
.tr-tbl td {
    padding: 8px;
    border-bottom: 1px solid var(--erp-border-soft);
    vertical-align: middle;
}
.tr-tbl tbody tr:hover { background: var(--erp-row-hover); }
.tr-tbl tr.tr-row-flag-red td { background: rgba(220, 38, 38, 0.05); }
.tr-tbl tr.tr-row-flag-amber td { background: rgba(217, 119, 6, 0.05); }
.tr-num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }

/* Badges */
.tr-badge {
    display: inline-block;
    padding: 2px 7px;
    border-radius: 5px;
    font-size: 10.5px;
    font-weight: 700;
    border: 1px solid var(--erp-border);
    background: var(--erp-surface-alt);
    color: var(--erp-text-strong);
    white-space: nowrap;
}
.tr-badge-ok    { background: rgba(22, 163, 74, 0.13); color: #15803d; border-color: rgba(22, 163, 74, 0.35); }
.tr-badge-amber { background: rgba(217, 119, 6, 0.14); color: #b45309; border-color: rgba(217, 119, 6, 0.38); }
.tr-badge-red   { background: rgba(220, 38, 38, 0.13); color: #dc2626; border-color: rgba(220, 38, 38, 0.38); }
.tr-badge-ai    { background: rgba(99, 102, 241, 0.15); color: #4338ca; border-color: rgba(99, 102, 241, 0.45); }
html[data-theme="dark"] .tr-badge-ok    { color: #4ade80; }
html[data-theme="dark"] .tr-badge-amber { color: #fbbf24; }
html[data-theme="dark"] .tr-badge-red   { color: #f87171; }
html[data-theme="dark"] .tr-badge-ai    { color: #a5b4fc; }

/* WIP Stock Mini Cards */
.tr-mini-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
    gap: 9px;
    margin-top: 8px;
}
.tr-mini-card {
    background: var(--erp-surface-alt);
    border: 1px solid var(--erp-border);
    border-radius: 8px;
    padding: 9px 11px;
    font-size: 12px;
}

/* Inline Stage Gaps */
.tr-stage-gaps {
    margin-top: 12px;
    padding-top: 10px;
    border-top: 1px dashed var(--erp-border);
}

/* Progress bar */
.tr-prog {
    width: 110px;
    height: 7px;
    border-radius: 99px;
    background: var(--erp-border-soft);
    overflow: hidden;
    display: inline-block;
    vertical-align: middle;
}
.tr-prog-fill {
    height: 100%;
    background: #e37209;
    border-radius: 99px;
}

/* Empty & Loading */
.tr-empty {
    text-align: center;
    padding: 40px 20px;
    background: var(--erp-surface);
    border: 1px dashed var(--erp-border-strong);
    border-radius: 12px;
    color: var(--erp-text-muted);
}
.tr-loading {
    text-align: center;
    padding: 36px 20px;
    color: var(--erp-text-muted);
    font-weight: 700;
}

@media print {
    .tr-search-card, .tr-head-actions, .tr-filter-tabs, .tr-btn, .tr-cand-bar { display: none !important; }
    .tr-wrap { padding: 0; max-width: 100%; }
    .tr-stage-card { break-inside: avoid; box-shadow: none; }
}
</style>

<div class="tr-wrap" id="trExplorerRoot">
    <!-- Top Header -->
    <div class="tr-head">
        <div>
            <h3 class="tr-title">
                <span>🔗</span>
                <span>शुरू से अंत तक लॉट और ऑर्डर ट्रेसबिलिटी (Traceability Explorer)</span>
            </h3>
            <div class="tr-sub">
                किसी भी Customer PO, Dispatch Invoice, FG Spool, Production Plan, Heat No, RM QC या Purchase PO को सभी 8 Wire Rope &amp; Strand स्टेज में ट्रैक करें — गायब लिंक और कमियों की तुरंत पहचान के साथ।
            </div>
        </div>
        <div class="tr-head-actions">
            <span class="tr-comp-pill">🏭 <?php echo htmlspecialchars($company_name, ENT_QUOTES, 'UTF-8'); ?></span>
            <button type="button" class="tr-btn" onclick="trRefreshCurrent()">↻ लाइव रिफ्रेश</button>
            <button type="button" class="tr-btn" onclick="window.print()">🖨 ट्रेस प्रिंट करें</button>
        </div>
    </div>

    <!-- Unified Search Bar + Quick Recent Chips -->
    <div class="tr-search-card">
        <form id="trSearchForm" onsubmit="trRunSearch(event); return false;">
            <div class="tr-search-row">
                <div class="tr-search-input-wrap">
                    <span class="tr-search-ico">🔍</span>
                    <input
                        type="text"
                        id="trQueryInput"
                        class="tr-search-input"
                        value="<?php echo htmlspecialchars($initial_query, ENT_QUOTES, 'UTF-8'); ?>"
                        placeholder="खोजें: Customer PO (dec-01), Dispatch Inv, Spool No (SP-01), Plan (RP-Dec-01), Heat No (Heat 1), RM QC (RMQC-...), GRN Inv या PO No..."
                        autocomplete="off"
                    >
                    <button type="button" id="trClearBtn" class="tr-search-clear" title="सर्च साफ़ करें" onclick="trClearSearch()">✕</button>
                </div>
                <button type="submit" class="tr-btn tr-btn-accent" style="height:42px; padding:0 18px; font-size:13px;">
                    🔎 पूरी चेन ट्रेस करें
                </button>
            </div>
        </form>

        <?php if (!empty($recent_chips)): ?>
        <div class="tr-chips-wrap">
            <span class="tr-chips-lbl">त्वरित हालिया (Quick Recent):</span>
            <?php foreach ($recent_chips as $ch):
                $is_act = (!empty($selected) && ($selected['seed_type'] ?? '') === $ch['seed_type'] && intval($selected['seed_id'] ?? 0) === intval($ch['seed_id']));
            ?>
                <button
                    type="button"
                    class="tr-chip <?php echo $is_act ? 'active' : ''; ?>"
                    data-seed-type="<?php echo htmlspecialchars($ch['seed_type'], ENT_QUOTES, 'UTF-8'); ?>"
                    data-seed-id="<?php echo intval($ch['seed_id']); ?>"
                    data-query="<?php echo htmlspecialchars($ch['query'], ENT_QUOTES, 'UTF-8'); ?>"
                    onclick="trPickSeed('<?php echo htmlspecialchars($ch['seed_type'], ENT_QUOTES, 'UTF-8'); ?>', <?php echo intval($ch['seed_id']); ?>, '<?php echo htmlspecialchars($ch['query'], ENT_QUOTES, 'UTF-8'); ?>')"
                    title="<?php echo htmlspecialchars($ch['tag'] . ': ' . $ch['label'] . ($ch['sub'] !== '' ? ' — ' . $ch['sub'] : ''), ENT_QUOTES, 'UTF-8'); ?>"
                >
                    <span class="tr-chip-tag"><?php echo htmlspecialchars($ch['tag'], ENT_QUOTES, 'UTF-8'); ?></span>
                    <span><?php echo htmlspecialchars($ch['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                </button>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- SSR Initial KPI Snapshot (updated dynamically on AJAX searches) -->
    <?php if (!empty($chain)): ?>
    <div id="trSsrSnap" class="tr-kpi-grid" style="display:none;">
        <div class="tr-kpi">
            <div class="tr-kpi-lbl">जुड़े हुए स्टेज</div>
            <div class="tr-kpi-val"><?php echo $init_conn; ?> / 8</div>
        </div>
        <div class="tr-kpi">
            <div class="tr-kpi-lbl">ऑर्डर मात्रा</div>
            <div class="tr-kpi-val"><?php echo ind_num(floatval($init_mb['order_qty_kg'] ?? 0), 2); ?> Kg</div>
        </div>
        <div class="tr-kpi">
            <div class="tr-kpi-lbl">RM आवक (GRN)</div>
            <div class="tr-kpi-val"><?php echo ind_num(floatval($init_mb['rm_grn_kg'] ?? 0), 2); ?> Kg</div>
        </div>
        <div class="tr-kpi">
            <div class="tr-kpi-lbl">FG उत्पादन</div>
            <div class="tr-kpi-val"><?php echo ind_num(floatval($init_mb['fg_prod_kg'] ?? 0), 2); ?> Kg</div>
        </div>
        <div class="tr-kpi">
            <div class="tr-kpi-lbl">डिस्पैच</div>
            <div class="tr-kpi-val"><?php echo ind_num(floatval($init_mb['dispatched_kg'] ?? 0), 2); ?> Kg</div>
        </div>
        <div class="tr-kpi">
            <div class="tr-kpi-lbl">कमियाँ (Gaps)</div>
            <div class="tr-kpi-val"><?php echo $init_red; ?> Red / <?php echo $init_amb; ?> Amber</div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Dynamic Traceability Container -->
    <div id="trResultsContainer">
        <div class="tr-loading">ट्रेसबिलिटी चेन लोड हो रही है...</div>
    </div>
</div>

<script>
(function() {
    var TR_BASE = <?php echo json_encode($base_idx); ?>;
    var TR_AJAX = <?php echo json_encode($ajax_url); ?>;
    var TR_STATE = <?php echo json_encode($init_payload); ?>;
    var TR_FILTER = 'all'; // 'all' | 'gaps'

    function trEsc(v) {
        if (v === null || v === undefined) return '';
        return String(v)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function trJsArg(v) {
        return String(v || '').replace(/\\/g, '\\\\').replace(/'/g, "\\'");
    }

    function trIndNum(val, dec) {
        var n = parseFloat(val);
        if (isNaN(n)) n = 0;
        var neg = n < 0;
        n = Math.abs(n);
        var d = (typeof dec === 'number' && dec >= 0) ? dec : 0;
        var fixed = n.toFixed(d);
        var parts = fixed.split('.');
        var ip = parts[0];
        var dp = parts.length > 1 ? '.' + parts[1] : '';
        if (ip.length > 3) {
            var last3 = ip.slice(-3);
            var rest = ip.slice(0, -3).replace(/\B(?=(\d{2})+(?!\d))/g, ',');
            ip = rest + ',' + last3;
        }
        return (neg ? '-' : '') + ip + dp;
    }

    function trFmtDate(d) {
        if (!d || d === '0000-00-00' || d === '0000-00-00 00:00:00') return '—';
        var s = String(d).slice(0, 10);
        var p = s.split('-');
        if (p.length === 3) return p[2] + '-' + p[1] + '-' + p[0];
        return s;
    }

    function trOpenRoute(route) {
        if (!route) return;
        window.open(TR_BASE + 'Welcome/home?' + route, '_blank', 'noopener');
    }
    window.trOpenRoute = trOpenRoute;

    function trStatusText(st, hasData, gapCount) {
        if (!hasData) return '✕ लिंक गायब है';
        if (st === 'red') return '⚠ ' + gapCount + ' गंभीर कमी';
        if (st === 'amber') return '⚡ ' + gapCount + ' चेतावनी';
        return '✔ पूरा और वेरिफ़ाइड';
    }

    function trRenderGapsList(gaps, includeStageTag) {
        if (!gaps || !gaps.length) return '';
        var h = '';
        for (var i = 0; i < gaps.length; i++) {
            var g = gaps[i];
            var sev = (g.severity === 'red') ? 'red' : 'amber';
            var ico = (sev === 'red') ? '🔴' : '🟡';
            var btnCls = (sev === 'red') ? 'tr-btn-fix-red' : 'tr-btn-fix-amber';
            h += '<div class="tr-gap-item sev-' + sev + '">';
            h += '  <div class="tr-gap-text">';
            h += '    <div class="tr-gap-t">' + ico + ' ';
            if (includeStageTag && g.stage_no) {
                h += '<span class="tr-badge" style="margin-right:5px;">स्टेज ' + g.stage_no + '</span>';
            }
            h += trEsc(g.title) + '</div>';
            h += '    <div class="tr-gap-d">' + trEsc(g.detail) + '</div>';
            h += '  </div>';
            if (g.route) {
                h += '  <button type="button" class="tr-btn tr-btn-xs ' + btnCls + '" onclick="trOpenRoute(\'' + trJsArg(g.route) + '\')">' + trEsc(g.action_label || 'अभी ठीक करें') + ' &rarr;</button>';
            }
            h += '</div>';
        }
        return h;
    }

    function trRenderStageBody(st) {
        var r = st.records;
        if (!st.has_data) {
            return '<div style="font-size:12.5px; color:var(--erp-text-muted); padding:4px 0;">इस स्टेज पर अभी कोई रिकॉर्ड लिंक नहीं है। नया रिकॉर्ड बनाने या लिंक करने के लिए नीचे दिया गया एक्शन बटन देखें।</div>';
        }

        // STAGE 1: Customer Order
        if (st.stage_no === 1) {
            var h = '<div class="tr-tbl-wrap"><table class="tr-tbl"><thead><tr>'
                  + '<th>Customer PO</th><th>Customer</th><th>Wire Rope / Strand Spec</th><th>Delivery Window</th>'
                  + '<th class="tr-num">Order Qty</th><th class="tr-num">Order Mtrs</th><th class="tr-num">Dispatched</th><th class="tr-num">Pending</th><th class="tr-num">Order Value</th><th>Action</th>'
                  + '</tr></thead><tbody>';
            for (var i = 0; i < r.length; i++) {
                var row = r[i];
                var pend = parseFloat(row.pending_qty || 0);
                h += '<tr>';
                h += '<td><b>' + trEsc(row.customer_po || ('Order #' + row.schedule_id)) + '</b><br><small style="color:var(--erp-text-muted);">' + trFmtDate(row.customer_po_date) + '</small></td>';
                h += '<td><b>' + trEsc(row.customer_name) + '</b>' + (row.customer_city ? '<br><small style="color:var(--erp-text-muted);">' + trEsc(row.customer_city) + '</small>' : '') + '</td>';
                h += '<td><b>' + trEsc(row.product_name) + '</b>' + (row.grade_name ? ' <span class="tr-badge">' + trEsc(row.grade_name) + '</span>' : '') + (row.packing_type ? '<br><small style="color:var(--erp-text-muted);">Packing: ' + trEsc(row.packing_type) + '</small>' : '') + '</td>';
                h += '<td>' + trFmtDate(row.from_date) + ' &rarr; ' + trFmtDate(row.to_date) + '</td>';
                h += '<td class="tr-num"><b>' + trIndNum(row.order_qty, 2) + ' ' + trEsc(row.unit || 'Kg') + '</b></td>';
                h += '<td class="tr-num">' + trIndNum(row.order_mtr, 0) + ' m</td>';
                h += '<td class="tr-num" style="color:var(--erp-green); font-weight:700;">' + trIndNum(row.send_qty, 2) + '</td>';
                h += '<td class="tr-num">' + (pend > 0 ? '<span class="tr-badge tr-badge-amber">' + trIndNum(pend, 2) + '</span>' : '<span class="tr-badge tr-badge-ok">पूरा (Fulfilled)</span>') + '</td>';
                h += '<td class="tr-num"><b>₹' + trIndNum(row.amt, 0) + '</b><br><small style="color:var(--erp-text-muted);">@ ₹' + trIndNum(row.rate, 2) + '</small></td>';
                h += '<td><button type="button" class="tr-btn tr-btn-xs" onclick="trOpenRoute(\'Dispatch/add_schedule/' + parseInt(row.schedule_id, 10) + '\')">ऑर्डर खोलें</button></td>';
                h += '</tr>';
            }
            h += '</tbody></table></div>';
            return h;
        }

        // STAGE 2: Production Plan & BOM
        if (st.stage_no === 2) {
            var plans = r.plans || [];
            var designs = r.designs || [];
            var bom = r.bom_items || [];
            var h = '';

            if (plans.length) {
                h += '<div class="tr-sub-heading">प्रोडक्शन प्लान (' + plans.length + ')</div>';
                h += '<div class="tr-tbl-wrap"><table class="tr-tbl"><thead><tr>'
                   + '<th>Plan Code</th><th>Rope / Strand Spec</th><th>Construction / Grade</th><th class="tr-num">Target Qty</th><th class="tr-num">Produced</th><th>Progress</th><th>Status</th><th>Action</th>'
                   + '</tr></thead><tbody>';
                for (var i = 0; i < plans.length; i++) {
                    var pl = plans[i];
                    var tq = parseFloat(pl.target_qty || 0);
                    var pq = parseFloat(pl.produced_qty || 0);
                    var pct = tq > 0 ? Math.min(100, Math.round((pq / tq) * 100)) : 0;
                    h += '<tr>';
                    h += '<td><b>' + trEsc(pl.plan_code || ('Plan #' + pl.plan_id)) + '</b><br><small style="color:var(--erp-text-muted);">' + trEsc(pl.order_ref || pl.plan_source || '') + '</small></td>';
                    h += '<td><b>' + trEsc(pl.spec_label || pl.out_product_name || '—') + '</b>' + (pl.lay_length ? '<br><small style="color:var(--erp-text-muted);">Lay: ' + trEsc(pl.lay_length) + ' ' + trEsc(pl.lay_direction || '') + '</small>' : '') + '</td>';
                    h += '<td><span class="tr-badge">' + trEsc(pl.construction || '—') + '</span> <span class="tr-badge">' + trEsc(pl.material_grade || '—') + '</span></td>';
                    h += '<td class="tr-num"><b>' + trIndNum(tq, 2) + ' ' + trEsc(pl.qty_unit || 'Kg') + '</b><br><small style="color:var(--erp-text-muted);">' + trIndNum(pl.target_mtrs, 0) + ' m</small></td>';
                    h += '<td class="tr-num"><b>' + trIndNum(pq, 2) + ' Kg</b><br><small style="color:var(--erp-text-muted);">' + trIndNum(pl.produced_mtrs, 0) + ' m</small></td>';
                    h += '<td><div class="tr-prog"><div class="tr-prog-fill" style="width:' + pct + '%;"></div></div> <small style="font-weight:700;">' + pct + '%</small></td>';
                    h += '<td><span class="tr-badge tr-badge-ok">' + trEsc(pl.status || 'Active') + '</span></td>';
                    h += '<td><button type="button" class="tr-btn tr-btn-xs" onclick="trOpenRoute(\'Production/plan\')">Plan Board</button></td>';
                    h += '</tr>';
                }
                h += '</tbody></table></div>';
            }

            if (designs.length) {
                h += '<div class="tr-sub-heading">BOM रेसिपी (product_design — ' + designs.length + ')</div>';
                for (var j = 0; j < designs.length; j++) {
                    var d = designs[j];
                    h += '<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; padding:8px 11px; border-radius:8px; background:var(--erp-surface-alt); border:1px solid var(--erp-border); margin-bottom:8px;">';
                    h += '<div><b>' + trEsc(d.design_code) + '</b> — ' + trEsc(d.design_name)
                       + ' <span class="tr-badge">' + trEsc(d.construction || '—') + '</span>'
                       + ' <span class="tr-badge">' + trIndNum(d.total_wires, 0) + ' Wires</span>'
                       + ' <span class="tr-badge">' + trIndNum(d.calc_wt_per_mtr_gm, 2) + ' g/m</span>'
                       + (d.lay_direction ? ' <span class="tr-badge">Lay ' + trEsc(d.lay_direction) + '</span>' : '')
                       + '</div>';
                    h += '<div style="display:flex; gap:6px;">'
                       + '<button type="button" class="tr-btn tr-btn-xs" onclick="trOpenRoute(\'Productdesign/view/' + parseInt(d.id, 10) + '\')">🌳 BOM Tree</button>'
                       + '<button type="button" class="tr-btn tr-btn-xs" onclick="trOpenRoute(\'Productdesign/add/' + parseInt(d.id, 10) + '\')">Edit BOM</button>'
                       + '</div></div>';
                }
            }

            if (bom.length) {
                h += '<div class="tr-tbl-wrap"><table class="tr-tbl"><thead><tr>'
                   + '<th>Layer</th><th>Role</th><th>Wire Component</th><th class="tr-num">Wire Dia (mm)</th><th class="tr-num">Wires</th><th>Lay Dir</th><th class="tr-num">Wt/Mtr (g)</th><th>RM Product Link</th>'
                   + '</tr></thead><tbody>';
                for (var k = 0; k < bom.length; k++) {
                    var bi = bom[k];
                    var linked = parseInt(bi.rm_product_id || 0, 10) > 0;
                    h += '<tr class="' + (linked ? '' : 'tr-row-flag-amber') + '">';
                    h += '<td>L' + parseInt(bi.layer_order || (k + 1), 10) + '</td>';
                    h += '<td><b>' + trEsc(bi.layer_role) + '</b></td>';
                    h += '<td>' + trEsc(bi.component_label) + '</td>';
                    h += '<td class="tr-num"><b>' + parseFloat(bi.wire_dia_mm || 0).toFixed(3) + ' mm</b></td>';
                    h += '<td class="tr-num">' + trIndNum(bi.wire_qty, 0) + '</td>';
                    h += '<td>' + trEsc(bi.lay_dir || '—') + '</td>';
                    h += '<td class="tr-num">' + parseFloat(bi.line_wt_per_mtr_gm || 0).toFixed(3) + '</td>';
                    h += '<td>' + (linked ? '<span class="tr-badge tr-badge-ok">✔ ' + trEsc(bi.rm_product_name || ('ID #' + bi.rm_product_id)) + '</span>' : '<span class="tr-badge tr-badge-amber">⚠ अनलिंक्ड (व्यास से मैच)</span>') + '</td>';
                    h += '</tr>';
                }
                h += '</tbody></table></div>';
            }
            return h;
        }

        // STAGE 3: RM Purchase Order
        if (st.stage_no === 3) {
            var h = '<div class="tr-tbl-wrap"><table class="tr-tbl"><thead><tr>'
                  + '<th>PO No &amp; Date</th><th>Supplier</th><th>RM Wire Description</th><th class="tr-num">PO Qty (Kg)</th><th class="tr-num">Rate</th><th class="tr-num">Line Amt</th><th>Approval Stage</th><th>Actions</th>'
                  + '</tr></thead><tbody>';
            for (var i = 0; i < r.length; i++) {
                var row = r[i];
                var tone = row.stage_tone === 'red' ? 'tr-badge-red' : (row.stage_tone === 'amber' ? 'tr-badge-amber' : 'tr-badge-ok');
                h += '<tr>';
                h += '<td><b>PO ' + trEsc(row.po_no) + '</b><br><small style="color:var(--erp-text-muted);">' + trFmtDate(row.po_date) + '</small></td>';
                h += '<td><b>' + trEsc(row.s_name || '—') + '</b>' + (row.payment_terms ? '<br><small style="color:var(--erp-text-muted);">' + trEsc(row.payment_terms) + '</small>' : '') + '</td>';
                h += '<td><b>' + trEsc(row.product_name || row.goodsdetails) + '</b>' + (row.hsn ? ' <small style="color:var(--erp-text-muted);">HSN ' + trEsc(row.hsn) + '</small>' : '') + '</td>';
                h += '<td class="tr-num"><b>' + trIndNum(row.qunt, 2) + ' Kg</b></td>';
                h += '<td class="tr-num">₹' + trIndNum(row.rate, 2) + '</td>';
                h += '<td class="tr-num"><b>₹' + trIndNum(row.amount, 0) + '</b></td>';
                h += '<td><span class="tr-badge ' + tone + '">' + trEsc(row.stage_label) + '</span></td>';
                h += '<td style="white-space:nowrap;">'
                   + '<button type="button" class="tr-btn tr-btn-xs" onclick="trOpenRoute(\'Po/po_action/' + parseInt(row.po_id, 10) + '\')">Open PO</button> '
                   + '<a target="_blank" class="tr-btn tr-btn-xs tr-btn-print" href="' + TR_BASE + 'Po/po_print/' + parseInt(row.po_id, 10) + '">🖨 Print</a>'
                   + '</td>';
                h += '</tr>';
            }
            h += '</tbody></table></div>';
            return h;
        }

        // STAGE 4: RM Purchase Invoice / GRN
        if (st.stage_no === 4) {
            var h = '<div class="tr-tbl-wrap"><table class="tr-tbl"><thead><tr>'
                  + '<th>Invoice / GRN</th><th>Supplier &amp; Transport</th><th>RM Wire</th><th>Supplier Lot No</th><th class="tr-num">Recd Qty (Kg)</th><th class="tr-num">Rate / Amt</th><th>RM QC Status</th><th>Actions</th>'
                  + '</tr></thead><tbody>';
            for (var i = 0; i < r.length; i++) {
                var row = r[i];
                var qcDone = parseInt(row.qc_check || 0, 10) === 1;
                var editRoute = (parseInt(row.poid || 0, 10) > 0 ? 'Po/add_invoice2/' : 'Po/add_invoice/') + parseInt(row.product_invoice_entry_id, 10);
                h += '<tr class="' + (qcDone ? '' : 'tr-row-flag-red') + '">';
                h += '<td><b>Inv ' + trEsc(row.invoice_no) + '</b><br><small style="color:var(--erp-text-muted);">' + trFmtDate(row.invoice_date) + ' · GRN #' + trEsc(row.product_invoice_save_no || row.product_invoice_entry_id) + '</small></td>';
                h += '<td><b>' + trEsc(row.supplier_name || '—') + '</b>' + (row.vehicle_no ? '<br><small style="color:var(--erp-text-muted);">Veh: ' + trEsc(row.vehicle_no) + '</small>' : '') + '</td>';
                h += '<td><b>' + trEsc(row.product_name) + '</b></td>';
                h += '<td>' + (row.lotno ? '<span class="tr-badge">' + trEsc(row.lotno) + '</span>' : '<span class="tr-badge tr-badge-amber">Blank</span>') + '</td>';
                h += '<td class="tr-num"><b>' + trIndNum(row.net, 2) + ' Kg</b>' + (row.total_po_qty ? '<br><small style="color:var(--erp-text-muted);">of ' + trIndNum(row.total_po_qty, 0) + ' Kg PO</small>' : '') + '</td>';
                h += '<td class="tr-num"><b>₹' + trIndNum(row.amount, 0) + '</b><br><small style="color:var(--erp-text-muted);">@ ₹' + trIndNum(row.price, 2) + '</small></td>';
                h += '<td>' + (qcDone ? '<span class="tr-badge tr-badge-ok">✔ RM QC पूर्ण</span>' : '<button type="button" class="tr-btn tr-btn-xs tr-btn-fix-red" onclick="trOpenRoute(\'Qc/rm_qc_add/0/' + parseInt(row.details_id, 10) + '\')">RM QC करें &rarr;</button>') + '</td>';
                h += '<td style="white-space:nowrap;">'
                   + '<button type="button" class="tr-btn tr-btn-xs" onclick="trOpenRoute(\'' + trJsArg(editRoute) + '\')">Edit</button> '
                   + '<a target="_blank" class="tr-btn tr-btn-xs tr-btn-print" href="' + TR_BASE + 'Po/invoice_receive_print/' + parseInt(row.product_invoice_entry_id, 10) + '">🖨 GRN</a>'
                   + '</td>';
                h += '</tr>';
            }
            h += '</tbody></table></div>';
            return h;
        }

        // STAGE 5: Incoming RM QC
        if (st.stage_no === 5) {
            var h = '';
            for (var i = 0; i < r.length; i++) {
                var b = r[i];
                var ov = String(b.overall_status || 'Pass');
                var ovCls = (ov.toLowerCase() === 'pass') ? 'tr-badge-ok' : ((ov.toLowerCase() === 'reject') ? 'tr-badge-red' : 'tr-badge-amber');
                var hasChem = (b.c_obs !== null || b.mn_obs !== null || b.si_obs !== null);
                h += '<div style="border:1px solid var(--erp-border); border-radius:9px; padding:10px 12px; margin-bottom:10px; background:var(--erp-surface-alt);">';
                h += '<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:8px;">';
                h += '<div>'
                   + '<b>' + trEsc(b.rm_qc_no) + '</b> · <b>' + trEsc(b.product_name) + '</b> (' + trEsc(b.material_type || '') + ' ' + parseFloat(b.nominal_dia || 0).toFixed(3) + ' mm)'
                   + '<br><small style="color:var(--erp-text-muted);">Date: ' + trFmtDate(b.inspection_date) + ' · Inspector: ' + trEsc(b.inspector_name || '—') + ' · Inv: ' + trEsc(b.invoice_no || '—') + '</small>'
                   + '</div>';
                h += '<div style="display:flex; align-items:center; flex-wrap:wrap; gap:6px;">'
                   + '<span class="tr-badge">Heat: ' + trEsc(b.heat_list || 'Missing') + '</span>'
                   + '<span class="tr-badge ' + (b.tc_no ? 'tr-badge-ok' : 'tr-badge-amber') + '">TC: ' + trEsc(b.tc_no || 'Missing') + '</span>'
                   + '<span class="tr-badge ' + (hasChem ? 'tr-badge-ok' : 'tr-badge-amber') + '">Chem: ' + trEsc(b.chem_status || 'Pass') + (hasChem ? '' : ' (Obs Blank)') + '</span>'
                   + '<span class="tr-badge ' + ovCls + '">' + trEsc(ov) + ' · ' + trIndNum(b.pass_qty, 2) + ' Kg</span>'
                   + '<button type="button" class="tr-btn tr-btn-xs" onclick="trOpenRoute(\'Qc/rm_qc_add/' + parseInt(b.id, 10) + '\')">Edit RM QC</button>'
                   + '</div>';
                h += '</div>';

                var coils = b.coils || [];
                if (coils.length) {
                    h += '<div class="tr-tbl-wrap"><table class="tr-tbl"><thead><tr>'
                       + '<th>Coil No</th><th>Heat No</th><th class="tr-num">Weight (Kg)</th><th class="tr-num">Obs Dia (mm)</th><th class="tr-num">UTS (kgf/mm²)</th><th class="tr-num">Zinc (gsm)</th><th>Surface</th><th>Decision</th>'
                       + '</tr></thead><tbody>';
                    for (var c = 0; c < coils.length; c++) {
                        var cl = coils[c];
                        var zeroUts = parseFloat(cl.uts_kgf_mm2 || 0) <= 0 && parseFloat(cl.breaking_load_kgf || 0) <= 0;
                        var dec = String(cl.qc_decision || 'Pass');
                        var dCls = dec.toLowerCase() === 'pass' ? 'tr-badge-ok' : (dec.toLowerCase() === 'reject' ? 'tr-badge-red' : 'tr-badge-amber');
                        h += '<tr class="' + (zeroUts ? 'tr-row-flag-red' : '') + '">';
                        h += '<td><b>' + trEsc(cl.coil_no) + '</b></td>';
                        h += '<td><span class="tr-badge">' + trEsc(cl.heat_no || '—') + '</span></td>';
                        h += '<td class="tr-num">' + trIndNum(cl.coil_weight, 2) + '</td>';
                        h += '<td class="tr-num">' + parseFloat(cl.obs_dia || 0).toFixed(3) + '</td>';
                        h += '<td class="tr-num">' + (zeroUts ? '<span class="tr-badge tr-badge-red">0.00 ⚠</span>' : trIndNum(cl.uts_kgf_mm2, 2)) + '</td>';
                        h += '<td class="tr-num">' + (parseFloat(cl.zinc_coating || 0) > 0 ? trIndNum(cl.zinc_coating, 1) : '—') + '</td>';
                        h += '<td>' + trEsc(cl.surface || 'OK') + '</td>';
                        h += '<td><span class="tr-badge ' + dCls + '">' + trEsc(dec) + '</span></td>';
                        h += '</tr>';
                    }
                    h += '</tbody></table></div>';
                }
                h += '</div>';
            }
            return h;
        }

        // STAGE 6: Store & WIP Issue
        if (st.stage_no === 6) {
            var issues = r.issues || [];
            var wips = r.wip_stocks || [];
            var stores = r.store_stocks || [];
            var h = '';

            if (issues.length) {
                h += '<div class="tr-sub-heading">स्टोर RM इश्यू स्लिप (' + issues.length + ')</div>';
                h += '<div class="tr-tbl-wrap"><table class="tr-tbl"><thead><tr>'
                   + '<th>Issue Slip</th><th>Date / Shift</th><th>RM Wire</th><th>Work Order / Plan</th><th>Lot / Heat No</th><th class="tr-num">Req Qty</th><th class="tr-num">Issued Qty</th><th>Indentor</th><th>Action</th>'
                   + '</tr></thead><tbody>';
                for (var i = 0; i < issues.length; i++) {
                    var ir = issues[i];
                    var missingMeta = !ir.work_order_no || !ir.lotno;
                    h += '<tr class="' + (missingMeta ? 'tr-row-flag-amber' : '') + '">';
                    h += '<td><b>Issue #' + trEsc(ir.indent_no || ir.indent_store_req_id) + '</b><br><small style="color:var(--erp-text-muted);">' + trEsc(ir.purpose || 'Production') + '</small></td>';
                    h += '<td>' + trFmtDate(ir.entry_date) + '<br><small style="color:var(--erp-text-muted);">' + trEsc(ir.shift || '—') + '</small></td>';
                    h += '<td><b>' + trEsc(ir.product_name) + '</b>' + (ir.pkg ? ' <small style="color:var(--erp-text-muted);">(' + trEsc(ir.pkg) + ' coils)</small>' : '') + '</td>';
                    h += '<td>' + (ir.work_order_no ? '<span class="tr-badge">' + trEsc(ir.work_order_no) + '</span>' : '<span class="tr-badge tr-badge-amber">Blank</span>') + '</td>';
                    h += '<td>' + (ir.lotno ? '<span class="tr-badge">' + trEsc(ir.lotno) + '</span>' : '<span class="tr-badge tr-badge-amber">Blank</span>') + '</td>';
                    h += '<td class="tr-num">' + trIndNum(ir.qunt, 2) + ' Kg</td>';
                    h += '<td class="tr-num"><b>' + trIndNum(ir.issuequnt, 2) + ' Kg</b></td>';
                    h += '<td>' + trEsc(ir.indentor || ir.request_by || '—') + '</td>';
                    h += '<td><button type="button" class="tr-btn tr-btn-xs" onclick="trOpenRoute(\'Store/issue_request/' + parseInt(ir.indent_store_req_id, 10) + '\')">Edit Slip</button></td>';
                    h += '</tr>';
                }
                h += '</tbody></table></div>';
            }

            if (wips.length || stores.length) {
                h += '<div class="tr-sub-heading">लाइव शॉपफ्लोर WIP और स्टोर RM स्टॉक बैलेंस</div>';
                h += '<div class="tr-mini-grid">';
                for (var w = 0; w < wips.length; w++) {
                    var ws = wips[w];
                    h += '<div class="tr-mini-card">'
                       + '<div style="font-size:10.5px; font-weight:800; color:#e37209; text-transform:uppercase;">शॉपफ्लोर WIP स्टॉक</div>'
                       + '<div style="font-weight:800; color:var(--erp-text-strong); margin:2px 0;">' + trEsc(ws.product_name) + '</div>'
                       + '<div><b>' + trIndNum(ws.weight, 2) + ' Kg</b> · ' + trIndNum(ws.no_of_coils, 0) + ' ' + trEsc(ws.spool_coil || 'Coils') + '</div>'
                       + '<div style="font-size:10.5px; color:var(--erp-text-muted); margin-top:2px;">अपडेट: ' + trFmtDate(ws.update_date) + '</div>'
                       + '</div>';
                }
                for (var s = 0; s < stores.length; s++) {
                    var ss = stores[s];
                    h += '<div class="tr-mini-card">'
                       + '<div style="font-size:10.5px; font-weight:800; color:var(--erp-text-muted); text-transform:uppercase;">RM स्टोर बैलेंस</div>'
                       + '<div style="font-weight:800; color:var(--erp-text-strong); margin:2px 0;">' + trEsc(ss.product_name) + '</div>'
                       + '<div>मेन स्टोर में <b>' + trIndNum(ss.store_kg, 2) + ' Kg</b></div>'
                       + '</div>';
                }
                h += '</div>';
            }
            return h;
        }

        // STAGE 7: Production Entries
        if (st.stage_no === 7) {
            var h = '<div class="tr-tbl-wrap"><table class="tr-tbl"><thead><tr>'
                  + '<th>Entry / Date</th><th>Machine</th><th>Operator / Helper</th><th>Spec &amp; Source</th>'
                  + '<th class="tr-num">Output (Mtrs)</th><th class="tr-num">Output (Kg)</th><th class="tr-num">Scrap</th><th class="tr-num">Eff %</th><th>Flags / QC</th><th>Actions</th>'
                  + '</tr></thead><tbody>';
            for (var i = 0; i < r.length; i++) {
                var e = r[i];
                var ef = parseFloat(e.eff_per || 0);
                var efCls = ef >= 80 ? 'tr-badge-ok' : (ef >= 55 ? 'tr-badge-amber' : 'tr-badge-red');
                var rowCls = (!e.has_fg_qc || parseInt(e.plan_id || 0, 10) <= 0) ? 'tr-row-flag-red' : ((parseFloat(e.scrap_pct || 0) > 5 || !e.has_bom_json) ? 'tr-row-flag-amber' : '');
                h += '<tr class="' + rowCls + '">';
                h += '<td><b>#' + parseInt(e.entry_id, 10) + '</b> · ' + trFmtDate(e.entry_date) + '<br><small style="color:var(--erp-text-muted);">Shift ' + trEsc(e.shift || '—') + ' · ' + trIndNum(e.no_of_spools, 0) + ' Spool(s)</small></td>';
                h += '<td><b>' + trEsc(e.machine_name) + '</b>' + (e.machine_type ? '<br><small style="color:var(--erp-text-muted);">' + trEsc(e.machine_type) + '</small>' : '') + '</td>';
                h += '<td><b>' + trEsc(e.operator_name) + '</b>' + (e.helper_name ? '<br><small style="color:var(--erp-text-muted);">Helper: ' + trEsc(e.helper_name) + '</small>' : '') + '</td>';
                h += '<td><b>' + trEsc(e.spec_label || e.construction || '—') + '</b><br>'
                   + (e.is_ai_bot ? '<span class="tr-badge tr-badge-ai">🤖 AI Bot</span> ' : '<span class="tr-badge">ERP</span> ')
                   + (e.plan_code ? '<small style="color:var(--erp-text-muted);">' + trEsc(e.plan_code) + '</small>' : '')
                   + (e.remarks ? '<div style="font-size:10.5px; color:var(--erp-text-muted); margin-top:2px;">' + trEsc(e.remarks) + '</div>' : '')
                   + '</td>';
                h += '<td class="tr-num"><b>' + trIndNum(e.qty_in_meter, 0) + ' m</b></td>';
                h += '<td class="tr-num"><b>' + trIndNum(e.total_qty, 2) + ' Kg</b></td>';
                h += '<td class="tr-num">' + trIndNum(e.scrap_qty, 2) + ' Kg<br><small style="color:' + (parseFloat(e.scrap_pct || 0) > 5 ? '#dc2626; font-weight:800;' : 'var(--erp-text-muted);') + '">' + parseFloat(e.scrap_pct || 0).toFixed(1) + '%</small></td>';
                h += '<td class="tr-num"><span class="tr-badge ' + efCls + '">' + ef.toFixed(1) + '%</span></td>';
                h += '<td>';
                if (e.has_fg_qc) {
                    h += '<span class="tr-badge tr-badge-ok">✔ FG QC</span> ';
                } else {
                    h += '<span class="tr-badge tr-badge-red">✕ FG QC नहीं</span> ';
                }
                if (!e.has_bom_json) {
                    h += '<span class="tr-badge tr-badge-amber">BOM लॉग गायब</span>';
                }
                h += '</td>';
                h += '<td style="white-space:nowrap;">'
                   + '<button type="button" class="tr-btn tr-btn-xs" onclick="trOpenRoute(\'Production/rope_pro_add/' + parseInt(e.entry_id, 10) + '\')">Edit</button> '
                   + (!e.has_fg_qc ? '<button type="button" class="tr-btn tr-btn-xs tr-btn-fix-red" onclick="trOpenRoute(\'Qc/long_test_add/0/' + parseInt(e.entry_id, 10) + '\')">+ FG QC</button>' : '')
                   + '</td>';
                h += '</tr>';
            }
            h += '</tbody></table></div>';
            return h;
        }

        // STAGE 8: FG Spool QC & Dispatch
        if (st.stage_no === 8) {
            var spools = r.spools || [];
            var disps = r.dispatches || [];
            var h = '';

            // 8A. FG Spools
            h += '<div class="tr-sub-heading">8A. FG Spool QC निरीक्षण (' + spools.length + ' Spool)</div>';
            if (spools.length) {
                h += '<div class="tr-tbl-wrap"><table class="tr-tbl"><thead><tr>'
                   + '<th>Spool No</th><th>QC Batch / Date</th><th class="tr-num">Weight (Kg)</th><th class="tr-num">Length (m)</th><th class="tr-num">Dia (mm)</th><th class="tr-num">Lay (mm)</th><th class="tr-num">Break Load (kN)</th><th class="tr-num">UTS</th><th>Decision</th><th>Dispatch Link</th><th>Action</th>'
                   + '</tr></thead><tbody>';
                for (var i = 0; i < spools.length; i++) {
                    var sp = spools[i];
                    var bl = Math.max(parseFloat(sp.breaking_load_kn || 0), parseFloat(sp.breaking_load || 0));
                    var uts = parseFloat(sp.uts || 0);
                    var badTest = (bl <= 0 || uts <= 0);
                    var dec = String(sp.qc_decision || 'Pass');
                    var dCls = dec.toLowerCase() === 'pass' ? 'tr-badge-ok' : (dec.toLowerCase() === 'fail' ? 'tr-badge-red' : 'tr-badge-amber');
                    h += '<tr class="' + (badTest ? 'tr-row-flag-red' : '') + '">';
                    h += '<td><b>' + trEsc(sp.coil_no) + '</b></td>';
                    h += '<td><b>' + trEsc(sp.qc_batch_no || ('Batch #' + sp.qc_log_test_id)) + '</b><br><small style="color:var(--erp-text-muted);">' + trFmtDate(sp.qc_date) + (sp.inspector_name ? ' · ' + trEsc(sp.inspector_name) : '') + '</small></td>';
                    h += '<td class="tr-num"><b>' + trIndNum(sp.coil_weight, 2) + '</b></td>';
                    h += '<td class="tr-num">' + (parseFloat(sp.length_mtr || 0) > 0 ? trIndNum(sp.length_mtr, 0) : '<span class="tr-badge tr-badge-amber">0</span>') + '</td>';
                    h += '<td class="tr-num">' + parseFloat(sp.finish_size || 0).toFixed(3) + '</td>';
                    h += '<td class="tr-num">' + (parseFloat(sp.lay_length || 0) > 0 ? parseFloat(sp.lay_length).toFixed(2) : '<span class="tr-badge tr-badge-amber">0</span>') + '</td>';
                    h += '<td class="tr-num">' + (bl > 0 ? trIndNum(bl, 2) : '<span class="tr-badge tr-badge-red">0.00 ⚠</span>') + '</td>';
                    h += '<td class="tr-num">' + (uts > 0 ? trIndNum(uts, 1) : '<span class="tr-badge tr-badge-red">0 ⚠</span>') + '</td>';
                    h += '<td><span class="tr-badge ' + dCls + '">' + trEsc(dec) + '</span></td>';
                    h += '<td>' + (parseInt(sp.dispatch_id || 0, 10) > 0 ? '<span class="tr-badge tr-badge-ok">✔ ' + trEsc(sp.dispatch_inv_no) + '</span>' : '<span class="tr-badge">FG स्टॉक में</span>') + '</td>';
                    h += '<td><button type="button" class="tr-btn tr-btn-xs" onclick="trOpenRoute(\'Qc/long_test_add/' + parseInt(sp.qc_log_test_id, 10) + '\')">QC एडिट</button></td>';
                    h += '</tr>';
                }
                h += '</tbody></table></div>';
            } else {
                h += '<div style="font-size:12px; color:var(--erp-text-muted); margin-bottom:10px;">कोई FG Spool QC रिकॉर्ड लिंक नहीं है।</div>';
            }

            // 8B. Dispatches + 1-Click Print Pack
            h += '<div class="tr-sub-heading" style="margin-top:14px;">8B. कस्टमर डिस्पैच और 1-क्लिक प्रिंट पैक (' + disps.length + ')</div>';
            if (disps.length) {
                h += '<div class="tr-tbl-wrap"><table class="tr-tbl"><thead><tr>'
                   + '<th>Invoice No &amp; Date</th><th>Customer &amp; Transport</th><th>Product</th><th>Linked Spools</th><th class="tr-num">Qty</th><th class="tr-num">Invoice Total</th><th>1-Click Print &amp; Edit</th>'
                   + '</tr></thead><tbody>';
                for (var j = 0; j < disps.length; j++) {
                    var dp = disps[j];
                    var did = parseInt(dp.dispatch_id, 10);
                    var hasSpools = !!(dp.spool_ids || dp.spool_nos);
                    var isCan = parseInt(dp.is_it_cancel || 0, 10) === 1;
                    var printBase = TR_BASE + 'Welcome/print_dispatch/' + did;
                    h += '<tr class="' + ((!hasSpools && !isCan) ? 'tr-row-flag-red' : '') + '">';
                    h += '<td><b>' + trEsc(dp.invoice_no_disp) + '</b>' + (isCan ? ' <span class="tr-badge tr-badge-red">CANCELLED</span>' : '') + '<br><small style="color:var(--erp-text-muted);">' + trFmtDate(dp.entry_date) + '</small></td>';
                    h += '<td><b>' + trEsc(dp.customer_name) + '</b><br><small style="color:var(--erp-text-muted);">'
                       + trEsc(dp.vehicle_no || 'No Veh') + (dp.transporter_name ? ' · ' + trEsc(dp.transporter_name) : '')
                       + (dp.lr_no ? ' · LR ' + trEsc(dp.lr_no) : '') + '</small></td>';
                    h += '<td><b>' + trEsc(dp.product_name) + '</b><br><small style="color:var(--erp-text-muted);">' + trEsc(dp.package_no || '0') + ' ' + trEsc(dp.packing_type || 'Spool') + '</small></td>';
                    h += '<td>' + (hasSpools ? '<span class="tr-badge tr-badge-ok">✔ ' + trEsc(dp.spool_nos || dp.spool_batch_no) + '</span>' : '<span class="tr-badge tr-badge-red">✕ कोई Spool लिंक नहीं</span>') + '</td>';
                    h += '<td class="tr-num"><b>' + trIndNum(dp.qty, 2) + ' ' + trEsc(dp.unit_name || 'Kg') + '</b></td>';
                    h += '<td class="tr-num"><b>₹' + trIndNum(dp.grandtotal, 0) + '</b></td>';
                    h += '<td><div style="display:flex; flex-wrap:wrap; gap:4px;">'
                       + '<a target="_blank" class="tr-btn tr-btn-xs tr-btn-accent" href="' + printBase + '?copy=1">🧾 Invoice</a>'
                       + '<a target="_blank" class="tr-btn tr-btn-xs tr-btn-print" href="' + printBase + '?copy=packing">📋 Packing</a>'
                       + '<a target="_blank" class="tr-btn tr-btn-xs tr-btn-print" href="' + printBase + '?copy=tc">🧪 TC</a>'
                       + '<a target="_blank" class="tr-btn tr-btn-xs tr-btn-print" href="' + printBase + '?copy=pdir">📑 PDIR</a>'
                       + '<a target="_blank" class="tr-btn tr-btn-xs tr-btn-print" href="' + TR_BASE + 'Dispatch/print_dc/' + did + '">🚚 DC</a>'
                       + '<button type="button" class="tr-btn tr-btn-xs" onclick="trOpenRoute(\'Dispatch/add_dispatch/' + did + '\')">Edit</button>'
                       + '</div></td>';
                    h += '</tr>';
                }
                h += '</tbody></table></div>';
            } else {
                h += '<div style="font-size:12px; color:var(--erp-text-muted);">इस लॉट के लिए अभी कोई Dispatch Invoice नहीं बना है।</div>';
            }
            return h;
        }
        return '';
    }

    function trRenderGenealogyAndOptimizer(chain) {
        if (!chain) return '';
        var g = chain.fg_genealogy || null;
        var opt = chain.optimization_advisor || null;
        if (!g) return '';

        var h = '';
        var fgr = g.fg_result || {};
        var fgs = g.fg_spec || {};
        var verdCls = g.quality_verdict === 'below_spec' ? 'tr-badge-red'
                    : (g.quality_verdict === 'borderline' || g.quality_verdict === 'untested' ? 'tr-badge-amber' : 'tr-badge-ok');

        // CARD 1: FG -> RM Complete Genealogy & Result Scorecard
        h += '<div class="tr-gen-card">';
        h += '  <div class="tr-gen-hdr">';
        h += '    <div>';
        h += '      <h3 class="tr-gen-title">🧬 FG &rarr; RM पूरा हिसाब &amp; QC रिजल्ट (Sold Spool से Base RM Wire Lot तक)</h3>';
        h += '      <div class="tr-gen-sub">यह माल किस बेस वायर और किस Lot No. से बना, किस मशीन/पिट्च पर चला, और FG टेस्ट रिजल्ट स्पेक के मुकाबले कैसा आया</div>';
        h += '    </div>';
        h += '    <div style="display:flex; flex-wrap:wrap; gap:6px; align-items:center;">';
        h += '      <span class="tr-badge ' + verdCls + '" style="font-size:11.5px; padding:4px 9px;">' + trEsc(g.quality_verdict_label) + '</span>';
        if (g.qc_batch_id > 0) {
            h += '  <button type="button" class="tr-btn tr-btn-xs" onclick="trOpenRoute(\'Qc/long_test_add/' + parseInt(g.qc_batch_id, 10) + '\')">🧪 FG QC खोलें</button>';
        }
        if (g.prod_entry_id > 0) {
            h += '  <button type="button" class="tr-btn tr-btn-xs" onclick="trOpenRoute(\'Production/rope_pro_add/' + parseInt(g.prod_entry_id, 10) + '\')">⚙️ Production खोलें</button>';
        }
        h += '    </div>';
        h += '  </div>';

        // 4 Top Summary Boxes: Sold Spool/Bill | FG QC Result | Spec & Safety Margin | Shopfloor Run
        h += '  <div class="tr-gen-boxes">';

        // Box 1: Sold Spool & Dispatch
        h += '    <div class="tr-gen-box">';
        h += '      <div class="tr-gen-box-lbl">1. बेचा गया FG माल / Spool</div>';
        h += '      <div class="tr-gen-box-val">' + trEsc(g.focus_spool_no ? ('Spool ' + g.focus_spool_no + ' (' + trIndNum(g.focus_spool_wt_kg, 1) + ' Kg)') : (g.fg_product_name || 'FG Batch')) + '</div>';
        h += '      <div class="tr-gen-box-meta">'
           + '<b>' + trEsc(g.fg_product_name || (g.size_mm + ' mm ' + g.construction + ' ' + g.material_type)) + '</b><br>'
           + (g.sale_invoice_no ? ('Sale Inv: <b>' + trEsc(g.sale_invoice_no) + '</b> (' + trIndNum(g.sale_qty_kg, 1) + ' Kg' + (g.sale_rate > 0 ? ' @ ₹' + trIndNum(g.sale_rate, 0) + '/Kg' : '') + ')') : 'अभी FG स्टॉक / प्लान में')
           + (g.customer_name ? ('<br>Customer: <b>' + trEsc(g.customer_name) + '</b>' + (g.customer_po ? ' (PO: ' + trEsc(g.customer_po) + ')' : '')) : '')
           + '</div>';
        h += '    </div>';

        // Box 2: Achieved FG QC Result
        h += '    <div class="tr-gen-box">';
        h += '      <div class="tr-gen-box-lbl">2. FG QC टेस्ट रिजल्ट (' + trEsc(g.qc_batch_no || 'QC') + ')</div>';
        if (parseFloat(fgr.obs_bl_kn || 0) > 0) {
            h += '  <div class="tr-gen-box-val" style="color:var(--erp-accent-text);">BL: ' + parseFloat(fgr.obs_bl_kn).toFixed(3) + ' kN (' + trIndNum(fgr.obs_bl_kgf, 1) + ' kgf)</div>';
            h += '  <div class="tr-gen-box-meta">'
               + 'UTS: <b>' + trIndNum(fgr.obs_uts_mpa, 1) + ' MPa</b> · Dia: <b>' + parseFloat(fgr.obs_dia_mm || 0).toFixed(3) + ' mm</b> · Lay: <b>' + (parseFloat(fgr.obs_lay_mm || 0) > 0 ? (parseFloat(fgr.obs_lay_mm).toFixed(1) + ' mm') : '0 mm ⚠') + '</b>'
               + (g.used_sibling_sample ? ('<br><span style="color:#d97706; font-weight:700;">ℹ️ ' + trEsc(g.focus_spool_no) + ' पर BL 0 था — उसी बैच के सैंपल स्पूल ' + trEsc(g.sample_spool_no) + ' की TTM रीडिंग ली गई है</span>') : '')
               + '</div>';
        } else {
            h += '  <div class="tr-gen-box-val" style="color:#dc2626;">BL: 0.000 kN (रीडिंग बाकी)</div>';
            h += '  <div class="tr-gen-box-meta">Dia: ' + parseFloat(fgr.obs_dia_mm || 0).toFixed(3) + ' mm · TTM Breaking Load और Lay भरना बाकी है</div>';
        }
        h += '    </div>';

        // Box 3: Spec Benchmark & Safety Margin
        h += '    <div class="tr-gen-box">';
        h += '      <div class="tr-gen-box-lbl">3. मानक स्पेक (' + trEsc(fgs.spec_code || 'Spec') + ') से तुलना</div>';
        if (parseFloat(fgs.bl_min_kn || 0) > 0) {
            var mSign = parseFloat(g.bl_margin_kgf || 0) >= 0 ? '+' : '';
            h += '  <div class="tr-gen-box-val">Min Req: ' + parseFloat(fgs.bl_min_kn).toFixed(3) + ' kN (' + trIndNum(fgs.bl_min_kgf, 1) + ' kgf)</div>';
            h += '  <div class="tr-gen-box-meta">'
               + 'मार्जिन: <b>' + mSign + trIndNum(g.bl_margin_kgf, 1) + ' kgf (' + mSign + parseFloat(g.bl_margin_pct || 0).toFixed(2) + '%)</b><br>'
               + 'Dia: ' + parseFloat(fgs.dia_min || 0).toFixed(2) + '–' + parseFloat(fgs.dia_max || 0).toFixed(2) + ' · Lay: ' + parseFloat(fgs.lay_min || 0).toFixed(1) + '–' + parseFloat(fgs.lay_max || 0).toFixed(1) + ' mm'
               + (parseFloat(fgs.ht_1770_bl_kn || 0) > 0 ? ('<br>1770 High-Tensile बेंचमार्क: <b>~' + parseFloat(fgs.ht_1770_bl_kn).toFixed(2) + ' kN (' + trIndNum(fgs.ht_1770_bl_kgf, 0) + ' kgf)</b>') : '')
               + '</div>';
        } else {
            h += '  <div class="tr-gen-box-val">Spec Master लिंक करें</div>';
            h += '  <div class="tr-gen-box-meta">Metallic Area: ' + parseFloat(g.metallic_area_mm2 || 0).toFixed(4) + ' mm²</div>';
        }
        h += '    </div>';

        // Box 4: Machine & Process Run
        h += '    <div class="tr-gen-box">';
        h += '      <div class="tr-gen-box-lbl">4. मशीन और प्रोसेस पैरामीटर</div>';
        h += '      <div class="tr-gen-box-val">' + trEsc(g.machine_name || 'Machine Run') + (g.bom_code ? (' · ' + trEsc(g.bom_code)) : '') + '</div>';
        h += '      <div class="tr-gen-box-meta">'
           + 'Set Pitch: <b>' + (g.set_pitch_mm > 0 ? (g.set_pitch_mm + ' mm') : '—') + '</b>'
           + (parseFloat(fgr.obs_lay_mm || 0) > 0 && g.set_pitch_mm > 0 ? (' (Actual Lay: <b>' + parseFloat(fgr.obs_lay_mm).toFixed(1) + ' mm</b>)') : '')
           + ' · RPM: <b>' + (g.set_rpm > 0 ? g.set_rpm : '0 ⚠') + '</b><br>'
           + 'Output: <b>' + trIndNum(g.prod_qty_kg, 2) + ' Kg</b> (' + trIndNum(g.prod_qty_mtr, 0) + ' m) · Scrap: <b>' + trIndNum(g.prod_scrap_kg, 1) + ' Kg</b>'
           + '</div>';
        h += '    </div>';
        h += '  </div>';

        // BOM Layer-by-Layer Base RM Wire -> Lot No -> Supplier -> RM QC Wire UTS Table
        var rmls = g.rm_layers || [];
        if (rmls.length > 0) {
            h += '<div class="tr-sub-heading">BOM बेस RM वायर का पूरा हिसाब (हर लेयर में कौन-सा RM Wire और कौन-सा Lot No. लगा)</div>';
            h += '<div class="tr-tbl-wrap"><table class="tr-tbl"><thead><tr>'
               + '<th>BOM Base RM Wire</th><th>रोप में भूमिका (Wires &amp; Share)</th>'
               + '<th class="tr-num">बैच खपत (Kg)</th>'
               + (g.focus_spool_wt_kg > 0 ? ('<th class="tr-num">' + trEsc(g.focus_spool_no || 'Spool') + ' में लगा</th>') : '')
               + '<th>इस्तेमाल हुआ Lot / Heat No.</th><th>Supplier &amp; GRN Bill</th>'
               + '<th class="tr-num">RM Wire UTS (टेस्टेड)</th><th>Store Issue</th><th>Action</th>'
               + '</tr></thead><tbody>';
            for (var ri = 0; ri < rmls.length; ri++) {
                var rl = rmls[ri];
                h += '<tr class="' + (!rl.has_trace ? 'tr-row-flag-red' : '') + '">';
                h += '<td><b>' + trEsc(rl.rm_product_name) + '</b><br><small style="color:var(--erp-text-muted);">Dia ' + parseFloat(rl.wire_dia_mm || 0).toFixed(3) + ' mm</small></td>';
                h += '<td><b>' + parseInt(rl.wire_count || 0, 10) + ' Wires</b> (' + parseFloat(rl.share_pct || 0).toFixed(1) + '%)<br><small style="color:var(--erp-text-muted);">' + trEsc(rl.roles_label || 'Wire Layer') + '</small></td>';
                h += '<td class="tr-num"><b>' + trIndNum(rl.batch_consumed_kg, 2) + ' Kg</b></td>';
                if (g.focus_spool_wt_kg > 0) {
                    h += '<td class="tr-num"><b>' + trIndNum(rl.spool_consumed_kg, 2) + ' Kg</b></td>';
                }
                if (rl.has_trace) {
                    h += '<td><span class="tr-badge tr-badge-ok">✔ ' + trEsc(rl.lot_no || 'Linked') + '</span>'
                       + (rl.rm_qc_no ? '<br><small style="color:var(--erp-text-muted);">' + trEsc(rl.rm_qc_no) + '</small>' : '') + '</td>';
                    h += '<td><b>' + trEsc(rl.supplier_name || '—') + '</b>'
                       + (rl.invoice_no ? '<br><small style="color:var(--erp-text-muted);">Bill: ' + trEsc(rl.invoice_no) + (rl.po_ref_no ? ' · PO: ' + trEsc(rl.po_ref_no) : '') + '</small>' : '') + '</td>';
                    h += '<td class="tr-num">'
                       + (parseFloat(rl.wire_uts_kgf_mm2 || 0) > 0
                           ? ('<b>' + trIndNum(rl.wire_uts_kgf_mm2, 2) + ' kgf/mm²</b><br><small style="color:var(--erp-text-muted);">' + trIndNum(rl.wire_uts_mpa, 0) + ' MPa · BL ' + trIndNum(rl.wire_bl_kgf, 2) + ' kgf</small>')
                           : '<span class="tr-badge tr-badge-amber">UTS 0</span>')
                       + '</td>';
                    h += '<td>' + (rl.issue_slip_no ? ('<span class="tr-badge">' + trEsc(rl.issue_slip_no) + '</span><br><small style="color:var(--erp-text-muted);">' + trIndNum(rl.issued_kg, 1) + ' Kg Issued</small>') : '<span class="tr-badge tr-badge-red">No Issue</span>') + '</td>';
                    h += '<td>' + (rl.rm_qc_id > 0 ? '<button type="button" class="tr-btn tr-btn-xs" onclick="trOpenRoute(\'Qc/rm_qc_add/' + parseInt(rl.rm_qc_id, 10) + '\')">RM QC</button>' : '') + '</td>';
                } else {
                    h += '<td colspan="4"><span class="tr-badge tr-badge-red">❌ Lot / Purchase GRN / RM QC / Store Issue गायब!</span> '
                       + '<small style="color:var(--erp-text-muted);">इस बेस वायर (' + parseFloat(rl.share_pct || 0).toFixed(1) + '% हिस्सेदारी) की खरीद व इश्यू एंट्री अभी दर्ज नहीं है।</small></td>';
                    h += '<td style="white-space:nowrap;">'
                       + '<button type="button" class="tr-btn tr-btn-xs tr-btn-fix-red" onclick="trOpenRoute(\'Po/add_invoice2\')">+ GRN</button> '
                       + '<button type="button" class="tr-btn tr-btn-xs" onclick="trOpenRoute(\'Store/issue_request\')">+ Issue</button>'
                       + '</td>';
                }
                h += '</tr>';
            }
            h += '</tbody></table></div>';
        }
        h += '</div>';

        // CARD 2: AI + Past History + Store RM Lot & Process Optimizer ("Kya Isse Bhi Behtar FG Spec Aa Sakta Hai?")
        if (opt) {
            h += '<div class="tr-gen-card opt-card">';
            h += '  <div class="tr-gen-hdr">';
            h += '    <div>';
            h += '      <h3 class="tr-gen-title">🚀 क्या इससे भी बेहतर FG Spec आ सकता है? — AI, Past Experience &amp; Store RM Lot Advisor</h3>';
            h += '      <div class="tr-gen-sub">स्टोर में मौजूद दूसरे RM Lots, पास्ट बैच हिस्ट्री और मशीन Lay Pitch सेटिंग के आधार पर अगली बार के लिए बेस्ट रेसिपी</div>';
            h += '    </div>';
            h += '    <div style="display:flex; gap:6px; flex-wrap:wrap; align-items:center;">';
            if (parseFloat(opt.empirical_spin_eff_pct || 0) > 0) {
                h += '  <span class="tr-badge">Spinning Eff: ' + parseFloat(opt.empirical_spin_eff_pct).toFixed(1) + '% &rarr; Target ' + parseFloat(opt.optimized_spin_eff_pct).toFixed(1) + '%</span>';
            }
            if (parseFloat(opt.target_safe_bl_kn || 0) > 0) {
                h += '  <span class="tr-badge tr-badge-ok">+10% Safe Target: ' + parseFloat(opt.target_safe_bl_kn).toFixed(2) + ' kN (' + trIndNum(opt.target_safe_bl_kgf, 0) + ' kgf)</span>';
            }
            h += '    </div>';
            h += '  </div>';

            // Headline Insight Answer
            h += '  <div class="tr-opt-banner">💡 <b>सीधा निष्कर्ष (Root-Cause &amp; Upgrade Potential):</b> ' + trEsc(opt.headline) + '</div>';

            // 2A. Live Store & RM QC Lot Comparison per BOM Wire (shows Lot 12 vs Lot 111!)
            var wopts = opt.rm_wire_options || [];
            var hasAnyLots = false;
            for (var wi = 0; wi < wopts.length; wi++) {
                if ((wopts[wi].lots || []).length > 0) { hasAnyLots = true; break; }
            }
            if (hasAnyLots) {
                h += '<div class="tr-sub-heading">स्टोर और RM QC में उपलब्ध सभी Lots की तुलना (कौन-सा RM Lot कितना FG Breaking Load देगा)</div>';
                h += '<div class="tr-tbl-wrap"><table class="tr-tbl"><thead><tr>'
                   + '<th>RM Wire</th><th>Lot / Heat No.</th><th>Supplier &amp; RM QC</th>'
                   + '<th class="tr-num">Store Stock</th><th class="tr-num">WIP Stock</th>'
                   + '<th class="tr-num">Wire UTS (टेस्टेड)</th>'
                   + '<th class="tr-num">अनुमानित FG BL (Same Pitch)</th>'
                   + '<th class="tr-num">अनुमानित FG BL (Opt Pitch ' + opt.rec_pitch_min_mm + '–' + opt.rec_pitch_max_mm + 'mm)</th>'
                   + '<th>सुझाव</th>'
                   + '</tr></thead><tbody>';
                for (var wj = 0; wj < wopts.length; wj++) {
                    var wo = wopts[wj];
                    var lts = wo.lots || [];
                    if (!lts.length) {
                        h += '<tr class="tr-row-flag-red"><td><b>' + trEsc(wo.rm_product_name) + '</b> (' + parseFloat(wo.share_pct).toFixed(1) + '%)</td>'
                           + '<td colspan="7"><span class="tr-badge tr-badge-red">स्टोर में कोई लॉट नहीं</span> बेहतर FG BL के लिए <b>' + opt.req_wire_uts_kgf_for_10pct + '+ kgf/mm²</b> टेन्साइल वाला वायर खरीदें।</td>'
                           + '<td><button type="button" class="tr-btn tr-btn-xs tr-btn-fix-red" onclick="trOpenRoute(\'Po/add\')">+ RM PO</button></td></tr>';
                        continue;
                    }
                    for (var li = 0; li < lts.length; li++) {
                        var lt = lts[li];
                        var isBetter = !lt.is_used_in_this_batch && parseFloat(lt.delta_uts_kgf || 0) > 0 && (parseFloat(lt.store_avail_kg || 0) + parseFloat(lt.wip_avail_kg || 0)) > 0;
                        h += '<tr style="' + (isBetter ? 'background:rgba(16,185,129,0.08);' : '') + '">';
                        h += '<td><b>' + trEsc(wo.rm_product_name) + '</b><br><small style="color:var(--erp-text-muted);">' + parseFloat(wo.share_pct).toFixed(1) + '% share</small></td>';
                        h += '<td><b>' + trEsc(lt.lot_no) + '</b> '
                           + (lt.is_used_in_this_batch ? '<span class="tr-badge">इस बैच में लगा</span>' : '')
                           + (isBetter ? ' <span class="tr-badge tr-badge-ok">⭐ बेहतर विकल्प</span>' : '')
                           + '</td>';
                        h += '<td>' + trEsc(lt.supplier_name || '—') + (lt.rm_qc_no ? '<br><small style="color:var(--erp-text-muted);">' + trEsc(lt.rm_qc_no) + ' (' + lt.tested_coils + '/' + lt.total_coils + ' coil tested)</small>' : '') + '</td>';
                        h += '<td class="tr-num"><b>' + trIndNum(lt.store_avail_kg, 1) + ' Kg</b></td>';
                        h += '<td class="tr-num">' + trIndNum(lt.wip_avail_kg, 1) + ' Kg</td>';
                        h += '<td class="tr-num"><b>' + (lt.avg_uts_kgf_mm2 > 0 ? (trIndNum(lt.avg_uts_kgf_mm2, 2) + ' kgf/mm²') : '—') + '</b>'
                           + (lt.delta_uts_kgf != 0 ? ('<br><small style="font-weight:700; color:' + (lt.delta_uts_kgf > 0 ? '#16a34a' : '#dc2626') + ';">' + (lt.delta_uts_kgf > 0 ? '+' : '') + lt.delta_uts_kgf + ' kgf/mm²</small>') : '')
                           + '</td>';
                        h += '<td class="tr-num">' + (lt.pred_fg_bl_kn > 0 ? ('<b>' + parseFloat(lt.pred_fg_bl_kn).toFixed(3) + ' kN</b> (' + trIndNum(lt.pred_fg_bl_kgf, 1) + ' kgf)') : '—') + '</td>';
                        h += '<td class="tr-num">' + (lt.pred_opt_fg_bl_kn > 0
                                ? ('<b style="color:#16a34a;">' + parseFloat(lt.pred_opt_fg_bl_kn).toFixed(3) + ' kN (' + trIndNum(lt.pred_opt_fg_bl_kgf, 1) + ' kgf)</b>'
                                   + (lt.gain_opt_fg_bl_kgf > 0 ? '<br><small style="color:#16a34a; font-weight:700;">+' + trIndNum(lt.gain_opt_fg_bl_kgf, 1) + ' kgf लाभ</small>' : ''))
                                : '—') + '</td>';
                        h += '<td>'
                           + (isBetter
                               ? '<button type="button" class="tr-btn tr-btn-xs tr-btn-accent" onclick="trOpenRoute(\'Store/issue_request\')">यह Lot Issue करें</button>'
                               : (lt.is_used_in_this_batch ? '<small style="color:var(--erp-text-muted);">Current Baseline</small>' : '<small style="color:var(--erp-text-muted);">—</small>'))
                           + '</td>';
                        h += '</tr>';
                    }
                }
                h += '</tbody></table></div>';
            }

            // 2B. Past Production & FG QC History Comparison
            var hruns = opt.historical_runs || [];
            if (hruns.length > 0) {
                h += '<div class="tr-sub-heading" style="margin-top:12px;">पास्ट प्रोडक्शन व FG QC बैच हिस्ट्री (' + hruns.length + ' बैच — बेस्ट रिजल्ट सबसे ऊपर)</div>';
                h += '<div class="tr-tbl-wrap"><table class="tr-tbl"><thead><tr>'
                   + '<th>QC Batch &amp; Date</th><th>RM Lot / Heat</th><th>Machine</th><th class="tr-num">Set Pitch</th><th class="tr-num">Actual Lay</th><th class="tr-num">RPM</th>'
                   + '<th class="tr-num">FG Break Load</th><th class="tr-num">FG UTS</th><th class="tr-num">Scrap %</th><th>तुलना</th>'
                   + '</tr></thead><tbody>';
                for (var hi = 0; hi < hruns.length; hi++) {
                    var hr = hruns[hi];
                    var isGold = opt.golden_run && hr.qc_batch_id === opt.golden_run.qc_batch_id;
                    h += '<tr style="' + (isGold && !hr.is_current ? 'background:rgba(16,185,129,0.08);' : '') + '">';
                    h += '<td><b>' + trEsc(hr.qc_batch_no) + '</b> · ' + trFmtDate(hr.date)
                       + (hr.is_current ? ' <span class="tr-badge">Current</span>' : '')
                       + (isGold ? ' <span class="tr-badge tr-badge-ok">🏆 Best Run</span>' : '')
                       + '</td>';
                    h += '<td><b>' + trEsc(hr.rm_heat_nos || '—') + '</b></td>';
                    h += '<td>' + trEsc(hr.machine_name || '—') + '</td>';
                    h += '<td class="tr-num">' + (hr.set_pitch_mm > 0 ? (hr.set_pitch_mm + ' mm') : '—') + '</td>';
                    h += '<td class="tr-num">' + (hr.obs_lay_mm > 0 ? (hr.obs_lay_mm + ' mm') : '—') + '</td>';
                    h += '<td class="tr-num">' + (hr.set_rpm > 0 ? hr.set_rpm : '0') + '</td>';
                    h += '<td class="tr-num"><b>' + (hr.bl_kn > 0 ? (parseFloat(hr.bl_kn).toFixed(3) + ' kN (' + trIndNum(hr.bl_kgf, 1) + ' kgf)') : '0') + '</b></td>';
                    h += '<td class="tr-num">' + (hr.uts_mpa > 0 ? (trIndNum(hr.uts_mpa, 1) + ' MPa') : '—') + '</td>';
                    h += '<td class="tr-num">' + parseFloat(hr.scrap_pct || 0).toFixed(1) + '%</td>';
                    h += '<td>' + (hr.is_current ? '<small style="color:var(--erp-text-muted);">यही बैच (Baseline)</small>'
                        : (hr.delta_bl_kgf > 0 ? '<span class="tr-badge tr-badge-ok">+' + trIndNum(hr.delta_bl_kgf, 1) + ' kgf बेहतर</span>'
                            : '<small style="color:var(--erp-text-muted);">' + trIndNum(hr.delta_bl_kgf, 1) + ' kgf</small>')) + '</td>';
                    h += '</tr>';
                }
                h += '</tbody></table></div>';
            }

            // 2C. Next Repeat-Order Stage-Wise Recipe Card
            var steps = opt.stage_recipe || [];
            if (steps.length > 0) {
                h += '<div class="tr-sub-heading" style="margin-top:14px;">📋 अगली बार सेम ऑर्डर आने पर स्टेज-वाइज़ रेसिपी (Next Repeat-Order Playbook)</div>';
                h += '<div class="tr-recipe-grid">';
                for (var si = 0; si < steps.length; si++) {
                    var sr = steps[si];
                    h += '<div class="tr-recipe-step st-' + trEsc(sr.status || 'guide') + '">'
                       + '  <div style="font-size:12px; font-weight:800; color:var(--erp-text-strong);">' + trEsc(sr.stage) + '</div>'
                       + '  <div style="font-size:11px; font-weight:700; color:#10b981; margin:3px 0 5px;">🎯 ' + trEsc(sr.target) + '</div>'
                       + '  <div style="font-size:11.5px; color:var(--erp-text); line-height:1.42;">' + trEsc(sr.advice) + '</div>'
                       + '</div>';
                }
                h += '</div>';
            }
            h += '</div>';
        }

        return h;
    }

    function trRenderAll() {
        var root = document.getElementById('trResultsContainer');
        if (!root) return;

        var inp = document.getElementById('trQueryInput');
        var clr = document.getElementById('trClearBtn');
        if (inp && clr) {
            clr.style.display = inp.value.trim() ? 'block' : 'none';
        }

        // Highlight active quick chip
        var chips = document.querySelectorAll('#trExplorerRoot .tr-chip');
        var sel = TR_STATE.selected || null;
        for (var ci = 0; ci < chips.length; ci++) {
            var ch = chips[ci];
            var match = sel && ch.getAttribute('data-seed-type') === String(sel.seed_type)
                        && parseInt(ch.getAttribute('data-seed-id'), 10) === parseInt(sel.seed_id, 10);
            if (match) ch.classList.add('active');
            else ch.classList.remove('active');
        }

        var html = '';

        // Multiple candidates switcher bar
        var cands = TR_STATE.candidates || [];
        if (cands.length > 1) {
            html += '<div class="tr-cand-bar">';
            html += '  <div class="tr-cand-title">"' + trEsc(TR_STATE.query) + '" के लिए ' + cands.length + ' मिलते-जुलते रिकॉर्ड मिले — पूरी 8-स्टेज चेन देखने के लिए किसी पर क्लिक करें:</div>';
            html += '  <div class="tr-cand-list">';
            for (var i = 0; i < cands.length; i++) {
                var c = cands[i];
                var isAct = sel && c.seed_type === sel.seed_type && parseInt(c.seed_id, 10) === parseInt(sel.seed_id, 10);
                html += '<button type="button" class="tr-cand-btn ' + (isAct ? 'active' : '') + '" '
                      + 'onclick="trPickSeed(\'' + trJsArg(c.seed_type) + '\', ' + parseInt(c.seed_id, 10) + ', \'' + trJsArg(TR_STATE.query) + '\')">'
                      + '<span class="tr-badge" style="margin-right:5px;">' + trEsc(c.badge) + '</span>'
                      + '<b>' + trEsc(c.title) + '</b>'
                      + '<div style="font-size:10.5px; color:var(--erp-text-muted); margin-top:2px;">' + trEsc(c.subtitle) + '</div>'
                      + '</button>';
            }
            html += '  </div>';
            html += '</div>';
        }

        var chain = TR_STATE.chain;
        if (!chain) {
            html += '<div class="tr-empty">';
            html += '  <div style="font-size:28px; margin-bottom:8px;">🔎</div>';
            html += '  <div style="font-size:15px; font-weight:800; color:var(--erp-text-strong); margin-bottom:5px;">कोई मिलता-जुलता लॉट, ऑर्डर, Spool या Invoice नहीं मिला' + (TR_STATE.query ? ' ("' + trEsc(TR_STATE.query) + '")' : '') + '</div>';
            html += '  <div style="font-size:12.5px;">कोई Customer PO (जैसे <b>dec-01</b>), Plan Code (जैसे <b>RP-Dec-01</b>), Spool No (जैसे <b>SP-01</b>), Heat No (जैसे <b>Heat 1</b>), RM QC No (जैसे <b>RMQC-</b>) खोजें या ऊपर Quick Recent चिप पर क्लिक करें।</div>';
            html += '</div>';
            root.innerHTML = html;
            return;
        }

        // Default preview banner
        if (TR_STATE.is_default) {
            html += '<div class="tr-info-banner">';
            html += '  <div><b>📌 ताज़ा एक्टिव ट्रेस लोड हुआ:</b> <b>' + trEsc(TR_STATE.query || 'ताज़ा लॉट') + '</b> की लाइव 8-स्टेज ट्रेसबिलिटी चेन दिख रही है। किसी अन्य ऑर्डर, Spool, Heat No या Invoice की जाँच के लिए ऊपर सर्च बार या Quick Recent चिप का उपयोग करें।</div>';
            html += '</div>';
        }

        var mb = chain.mass_balance || {};
        var redCount = (chain.red_gaps || []).length;
        var ambCount = (chain.amber_gaps || []).length;
        var healthTone = chain.overall_status === 'red' ? 'tone-red' : (chain.overall_status === 'amber' ? 'tone-amber' : 'tone-ok');

        // Executive KPI & Mass-Balance Strip
        html += '<div class="tr-kpi-grid">';
        html += '  <div class="tr-kpi ' + healthTone + '">'
              + '    <div class="tr-kpi-lbl">चेन पूर्णता</div>'
              + '    <div class="tr-kpi-val">' + chain.connected_stages + ' / ' + chain.total_stages + ' स्टेज</div>'
              + '    <div class="tr-kpi-sub">' + trEsc(chain.overall_label) + '</div>'
              + '  </div>';
        html += '  <div class="tr-kpi tone-acc">'
              + '    <div class="tr-kpi-lbl">कस्टमर ऑर्डर</div>'
              + '    <div class="tr-kpi-val">' + trIndNum(mb.order_qty_kg, 1) + ' Kg</div>'
              + '    <div class="tr-kpi-sub">डिस्पैच: ' + trIndNum(mb.dispatched_kg, 1) + ' Kg</div>'
              + '  </div>';
        html += '  <div class="tr-kpi">'
              + '    <div class="tr-kpi-lbl">RM PO &rarr; GRN</div>'
              + '    <div class="tr-kpi-val">' + trIndNum(mb.rm_grn_kg, 1) + ' Kg</div>'
              + '    <div class="tr-kpi-sub">ऑर्डर: ' + trIndNum(mb.rm_po_kg, 1) + ' Kg</div>'
              + '  </div>';
        html += '  <div class="tr-kpi">'
              + '    <div class="tr-kpi-lbl">RM QC &rarr; WIP</div>'
              + '    <div class="tr-kpi-val">' + trIndNum(mb.wip_issued_kg, 1) + ' Kg</div>'
              + '    <div class="tr-kpi-sub">QC पास: ' + trIndNum(mb.rm_qc_pass_kg, 1) + ' · WIP बैलेंस: ' + trIndNum(mb.wip_balance_kg, 1) + '</div>'
              + '  </div>';
        html += '  <div class="tr-kpi">'
              + '    <div class="tr-kpi-lbl">FG उत्पादन और QC</div>'
              + '    <div class="tr-kpi-val">' + trIndNum(mb.fg_prod_kg, 1) + ' Kg</div>'
              + '    <div class="tr-kpi-sub">QC पास: ' + trIndNum(mb.fg_qc_pass_kg, 1) + ' · स्क्रैप: ' + trIndNum(mb.fg_scrap_kg, 1) + '</div>'
              + '  </div>';
        html += '  <div class="tr-kpi ' + (redCount > 0 ? 'tone-red' : (ambCount > 0 ? 'tone-amber' : 'tone-ok')) + '">'
              + '    <div class="tr-kpi-lbl">ट्रेसबिलिटी कमियाँ</div>'
              + '    <div class="tr-kpi-val">' + redCount + ' Red · ' + ambCount + ' Amber</div>'
              + '    <div class="tr-kpi-sub">' + (redCount + ambCount === 0 ? 'एक भी लिंक गायब नहीं!' : 'नीचे 1-क्लिक में ठीक करें') + '</div>'
              + '  </div>';
        html += '</div>';

        // Focused FG -> RM Complete Genealogy & Spec Scorecard + AI / Historical RM-Lot & Process Optimizer
        html += trRenderGenealogyAndOptimizer(chain);

        // 8-Stage Visual Pipeline Map
        var stages = chain.stages || [];
        html += '<div class="tr-stepper-card">';
        html += '  <div class="tr-stepper-head">';
        html += '    <div class="tr-stepper-title">8-स्टेज शुरू से अंत तक पाइपलाइन (किसी भी स्टेज पर जाने के लिए क्लिक करें)</div>';
        html += '    <div class="tr-filter-tabs">';
        html += '      <button type="button" class="tr-ftab ' + (TR_FILTER === 'all' ? 'active' : '') + '" onclick="trSetFilter(\'all\')">सभी 8 स्टेज</button>';
        html += '      <button type="button" class="tr-ftab ' + (TR_FILTER === 'gaps' ? 'active' : '') + '" onclick="trSetFilter(\'gaps\')">सिर्फ़ कमियाँ (' + (redCount + ambCount) + ')</button>';
        html += '    </div>';
        html += '  </div>';
        html += '  <div class="tr-stepper">';
        for (var si = 0; si < stages.length; si++) {
            var st = stages[si];
            var stCls = 'st-' + st.status;
            var gCnt = (st.gaps || []).length;
            if (si > 0) html += '<div class="tr-step-arrow">&rarr;</div>';
            html += '<button type="button" class="tr-step-node ' + stCls + '" onclick="trScrollStage(' + st.stage_no + ')">';
            html += '  <div class="tr-step-top"><span class="tr-step-num">स्टेज ' + st.stage_no + '</span><span class="tr-dot ' + stCls + '"></span></div>';
            html += '  <div class="tr-step-name">' + st.icon + ' ' + trEsc(st.title) + '</div>';
            html += '  <div class="tr-step-meta">' + (!st.has_data ? 'गायब' : (gCnt > 0 ? (gCnt + ' कमी') : 'लिंक्ड OK')) + '</div>';
            html += '</button>';
        }
        html += '  </div>';
        html += '</div>';

        // Master Gap Action Banner (Red first, then Amber; collapsible beyond 6 so Stage 1 stays above the fold)
        var allGaps = (chain.red_gaps || []).concat(chain.amber_gaps || []);
        if (allGaps.length > 0) {
            var previewLimit = 6;
            var hasMoreGaps = allGaps.length > previewLimit;
            html += '<div class="tr-gaps-summary ' + (redCount === 0 ? 'amber-only' : '') + '">';
            html += '  <div class="tr-gaps-summary-head">';
            html += '    <div class="tr-gaps-summary-title">' + (redCount > 0 ? '🚨 एक्शन ज़रूरी — गायब लिंक और क्वालिटी कमियाँ (' + redCount + ' गंभीर Red, ' + ambCount + ' Amber)' : '⚠️ ट्रेसबिलिटी चेतावनियाँ और डेटा सुधार (' + allGaps.length + ')') + '</div>';
            html += '    <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">';
            html += '      <span style="font-size:11.5px; color:var(--erp-text-muted);">सीधे सही ERP स्क्रीन खोलने के लिए किसी भी बटन पर क्लिक करें।</span>';
            if (hasMoreGaps) {
                html += '  <button type="button" class="tr-btn tr-btn-xs" id="trToggleGapsBtn" onclick="trToggleAllGaps()">सभी ' + allGaps.length + ' कमियाँ देखें ▾</button>';
            }
            html += '    </div>';
            html += '  </div>';
            html += trRenderGapsList(allGaps.slice(0, previewLimit), true);
            if (hasMoreGaps) {
                html += '<div id="trMoreGapsBox" style="display:none;">' + trRenderGapsList(allGaps.slice(previewLimit), true) + '</div>';
            }
            html += '</div>';
        }

        // Full 8 Connected Stage Cards
        html += '<div class="tr-timeline">';
        var shownCount = 0;
        for (var idx = 0; idx < stages.length; idx++) {
            var stg = stages[idx];
            var stGaps = stg.gaps || [];
            if (TR_FILTER === 'gaps' && stGaps.length === 0 && stg.has_data) {
                continue;
            }
            shownCount++;
            var cardCls = 'st-' + stg.status;
            html += '<div class="tr-stage-card ' + cardCls + '" id="trStageCard_' + stg.stage_no + '">';
            html += '  <div class="tr-stage-pin">' + stg.stage_no + '</div>';
            html += '  <div class="tr-stage-hdr">';
            html += '    <div class="tr-stage-title-wrap">';
            html += '      <span class="tr-stage-ico">' + stg.icon + '</span>';
            html += '      <div>';
            html += '        <h4 class="tr-stage-name">स्टेज ' + stg.stage_no + ': ' + trEsc(stg.title) + '</h4>';
            html += '        <div class="tr-stage-sub">' + trEsc(stg.subtitle) + '</div>';
            html += '      </div>';
            html += '    </div>';
            html += '    <div class="tr-stage-right">';
            html += '      <span class="tr-status-pill ' + cardCls + '">' + trStatusText(stg.status, stg.has_data, stGaps.length) + '</span>';
            var qlinks = stg.quick_links || [];
            for (var q = 0; q < qlinks.length; q++) {
                html += '<button type="button" class="tr-btn tr-btn-xs" onclick="trOpenRoute(\'' + trJsArg(qlinks[q].route) + '\')">' + trEsc(qlinks[q].label) + '</button>';
            }
            html += '    </div>';
            html += '  </div>';

            html += '  <div class="tr-stage-body">';
            html += trRenderStageBody(stg);
            if (stGaps.length > 0) {
                html += '<div class="tr-stage-gaps">';
                html += '  <div style="font-size:11px; font-weight:800; text-transform:uppercase; color:var(--erp-text-muted); margin-bottom:4px;">स्टेज ' + stg.stage_no + ' के गायब लिंक और चेतावनियाँ</div>';
                html += trRenderGapsList(stGaps, false);
                html += '</div>';
            }
            html += '  </div>';
            html += '</div>';
        }
        if (shownCount === 0 && TR_FILTER === 'gaps') {
            html += '<div class="tr-empty" style="border-color:rgba(22,163,74,0.45);">'
                  + '<div style="font-size:26px; margin-bottom:6px;">✅</div>'
                  + '<div style="font-size:15px; font-weight:800; color:var(--erp-text-strong);">सभी 8 स्टेज बिल्कुल साफ़ हैं — कोई कमी नहीं!</div>'
                  + '</div>';
        }
        html += '</div>';

        root.innerHTML = html;
    }

    function trFetch(params) {
        var root = document.getElementById('trResultsContainer');
        if (root) {
            root.innerHTML = '<div class="tr-loading">🔎 Metalcore ERP में सभी 8 स्टेज ट्रेस किए जा रहे हैं...</div>';
        }
        jQuery.post(TR_AJAX, params, function(res) {
            if (!res || res.status !== 'success') {
                if (root) {
                    root.innerHTML = '<div class="tr-empty"><div style="color:#dc2626; font-weight:800;">' + trEsc((res && res.message) || 'ट्रेस लोड नहीं हो सका। कृपया फिर से कोशिश करें।') + '</div></div>';
                }
                return;
            }
            TR_STATE = {
                query: res.query || '',
                is_default: false,
                candidates: res.candidates || [],
                selected: res.selected || null,
                chain: res.chain || null
            };
            trRenderAll();
        }, 'json').fail(function() {
            if (root) {
                root.innerHTML = '<div class="tr-empty"><div style="color:#dc2626; font-weight:800;">ट्रेस करते समय नेटवर्क या सेशन एरर आया। कृपया पेज रिफ्रेश करें।</div></div>';
            }
        });
    }

    window.trRunSearch = function(ev) {
        if (ev && ev.preventDefault) ev.preventDefault();
        var inp = document.getElementById('trQueryInput');
        var q = inp ? inp.value.trim() : '';
        trFetch({ q: q });
    };

    window.trPickSeed = function(seedType, seedId, qLabel) {
        var inp = document.getElementById('trQueryInput');
        if (inp && qLabel) inp.value = qLabel;
        trFetch({ q: qLabel || '', seed_type: seedType, seed_id: seedId });
    };

    window.trClearSearch = function() {
        var inp = document.getElementById('trQueryInput');
        if (inp) { inp.value = ''; inp.focus(); }
        trFetch({ q: '' });
    };

    window.trRefreshCurrent = function() {
        var sel = TR_STATE.selected;
        if (sel && sel.seed_type && sel.seed_id) {
            trFetch({ q: TR_STATE.query || '', seed_type: sel.seed_type, seed_id: sel.seed_id });
        } else {
            trFetch({ q: (document.getElementById('trQueryInput') || {}).value || '' });
        }
    };

    window.trSetFilter = function(mode) {
        TR_FILTER = mode;
        trRenderAll();
    };

    window.trToggleAllGaps = function() {
        var box = document.getElementById('trMoreGapsBox');
        var btn = document.getElementById('trToggleGapsBtn');
        if (!box || !btn) return;
        var open = box.style.display !== 'none';
        box.style.display = open ? 'none' : 'block';
        var total = ((TR_STATE.chain && TR_STATE.chain.red_gaps) ? TR_STATE.chain.red_gaps.length : 0)
                  + ((TR_STATE.chain && TR_STATE.chain.amber_gaps) ? TR_STATE.chain.amber_gaps.length : 0);
        btn.textContent = open ? ('सभी ' + total + ' कमियाँ देखें ▾') : 'कम दिखाएँ ▴';
    };

    window.trScrollStage = function(stageNo) {
        if (TR_FILTER === 'gaps') {
            var target = document.getElementById('trStageCard_' + stageNo);
            if (!target) {
                TR_FILTER = 'all';
                trRenderAll();
            }
        }
        var el = document.getElementById('trStageCard_' + stageNo);
        if (el && el.scrollIntoView) {
            el.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    };

    var qInp = document.getElementById('trQueryInput');
    if (qInp) {
        qInp.addEventListener('input', function() {
            var clr = document.getElementById('trClearBtn');
            if (clr) clr.style.display = this.value.trim() ? 'block' : 'none';
        });
    }

    // Initial render
    trRenderAll();
})();
</script>
