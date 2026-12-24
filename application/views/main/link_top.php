<?php
if (!isset($user_theme) || !in_array($user_theme, array('dark', 'light'), true)) {
    $sess_theme = $this->session->userdata('user_theme');
    if (in_array($sess_theme, array('dark', 'light'), true)) {
        $user_theme = $sess_theme;
    } else {
        $emp_id_chk = intval($this->session->userdata('login_emp_id'));
        $user_theme = 'dark';
        if ($emp_id_chk > 0) {
            $trow = $this->db->select('theme_mode')->get_where('employee', array('id' => $emp_id_chk))->row_array();
            if (!empty($trow['theme_mode']) && in_array($trow['theme_mode'], array('dark', 'light'), true)) {
                $user_theme = $trow['theme_mode'];
            }
        }
        $this->session->set_userdata('user_theme', $user_theme);
    }
}
$gull_theme_file = ($user_theme === 'light') ? 'lite-purple.min.css' : 'dark-purple.min.css';
?>
<!DOCTYPE html>
<html lang="en" dir="ltr" translate="no" data-theme="<?php echo $user_theme; ?>">


<head>
   <meta charset="UTF-8" />
   <meta name="google" content="notranslate">

    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <meta http-equiv="X-UA-Compatible" content="ie=edge" />
    <meta name="author" content="https://keepcoding.in/" />
    <title><?php if(isset($company[0]['full_name'])){echo $company[0]['full_name'];}?></title>
    <link id="gull_theme_css" href="<?php echo base_url();?>dist-assets/css/themes/<?php echo $gull_theme_file; ?>" rel="stylesheet" />
    <link href="<?php echo base_url();?>dist-assets/css/plugins/perfect-scrollbar.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="<?php echo base_url();?>dist-assets/css/plugins/datatables.min.css" />
    <link rel="stylesheet" href="<?php echo base_url();?>dist-assets/css/plugins/ladda-themeless.min.css" />
    <link rel="stylesheet" href="<?php echo base_url();?>dist-assets/css/plugins/sweetalert2.min.css" />
    <link rel="stylesheet" href="<?php echo base_url();?>dist-assets/css/plugins/toastr.css" />
    <link href="<?php echo base_url();?>/jquery_ui/jquery-ui.min.css" rel="stylesheet"></link>

    <link rel="icon" type="image/png" sizes="16x16" href="<?php echo base_url('pic/favicons/favicon-16x16.png'); ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="<?php echo base_url('pic/favicons/apple-touch-icon.png'); ?>">
    <link rel="shortcut icon" href="<?php echo base_url('pic/favicons/favicon.ico'); ?>">


    <style>
        #mcAiFabBtn { display: none !important; visibility: hidden !important; pointer-events: none !important; }
        /* ====================================================================
           UNIFIED SEMANTIC THEME ENGINE (DARK + LIGHT VIA CSS VARIABLES)
           ==================================================================== */
        :root,
        html[data-theme="dark"] {
            color-scheme: dark;
            --purple: #e37209 !important;
            --primary: #e37209 !important;
            --primary-hover: #c96205 !important;
            --primary-bg: #e37209 !important;
            --primary-color: #ffffff !important;

            /* Core Dark Surfaces */
            --erp-bg: #262626;
            --erp-surface: #262626;
            --erp-surface-card: #2c2c2c;
            --erp-surface-2: #1f1f1f;
            --erp-surface-3: #181818;
            --erp-surface-alt: #222222;
            --erp-surface-raised: #333333;
            --erp-input-bg: #191919;
            --erp-input-ro: #2d2d2d;
            --erp-thead-bg: #1b1b1b;
            --erp-row-odd: #2b2b2b;
            --erp-row-even: #323232;
            --erp-row-hover: #3d3d3d;

            /* Borders */
            --erp-border: #3c3c3c;
            --erp-border-soft: #343434;
            --erp-border-strong: #4d4d4d;

            /* Typography */
            --erp-text: #e2e8f0;
            --erp-text-strong: #f8fafc;
            --erp-text-label: #cbd5e1;
            --erp-text-muted: #94a3b8;

            /* Semantic Accents (Dark-tuned readability) */
            --erp-accent: #e37209;
            --erp-accent-text: #fb923c;
            --erp-accent-soft: rgba(227, 114, 9, 0.18);
            --erp-cyan: #7dd3fc;
            --erp-cyan-bright: #38bdf8;
            --erp-cyan-soft: rgba(56, 189, 248, 0.14);
            --erp-green: #4ade80;
            --erp-green-light: #86efac;
            --erp-green-soft: rgba(34, 197, 94, 0.18);
            --erp-amber: #fbbf24;
            --erp-amber-soft: rgba(245, 158, 11, 0.18);
            --erp-red: #f87171;
            --erp-red-light: #fca5a5;
            --erp-red-soft: rgba(239, 68, 68, 0.16);
            --erp-purple: #c084fc;
            --erp-purple-light: #d8b4fe;
            --erp-purple-soft: rgba(168, 85, 247, 0.18);
            --erp-orange-light: #fdba74;

            --erp-shadow: 0 4px 14px rgba(0, 0, 0, 0.25);
            --erp-loader-bg: rgba(38, 38, 38, 0.85);
        }

        html[data-theme="light"] {
            color-scheme: light;
            --purple: #e37209 !important;
            --primary: #e37209 !important;
            --primary-hover: #c96205 !important;
            --primary-bg: #e37209 !important;
            --primary-color: #ffffff !important;

            /* Core Light Surfaces */
            --erp-bg: #f1f5f9;
            --erp-surface: #ffffff;
            --erp-surface-card: #ffffff;
            --erp-surface-2: #f8fafc;
            --erp-surface-3: #eef2f6;
            --erp-surface-alt: #f8fafc;
            --erp-surface-raised: #ffffff;
            --erp-input-bg: #ffffff;
            --erp-input-ro: #f1f5f9;
            --erp-thead-bg: #f1f5f9;
            --erp-row-odd: #ffffff;
            --erp-row-even: #f8fafc;
            --erp-row-hover: #fff7ed;

            /* Borders */
            --erp-border: #dbe3ee;
            --erp-border-soft: #e2e8f0;
            --erp-border-strong: #cbd5e1;

            /* Typography */
            --erp-text: #334155;
            --erp-text-strong: #0f172a;
            --erp-text-label: #475569;
            --erp-text-muted: #64748b;

            /* Semantic Accents (High-contrast Light-tuned readability) */
            --erp-accent: #e37209;
            --erp-accent-text: #c2410c;
            --erp-accent-soft: rgba(227, 114, 9, 0.11);
            --erp-cyan: #0369a1;
            --erp-cyan-bright: #0284c7;
            --erp-cyan-soft: rgba(2, 132, 199, 0.10);
            --erp-green: #15803d;
            --erp-green-light: #166534;
            --erp-green-soft: rgba(21, 128, 61, 0.11);
            --erp-amber: #b45309;
            --erp-amber-soft: rgba(180, 83, 9, 0.11);
            --erp-red: #dc2626;
            --erp-red-light: #b91c1c;
            --erp-red-soft: rgba(220, 38, 38, 0.10);
            --erp-purple: #7e22ce;
            --erp-purple-light: #6b21a8;
            --erp-purple-soft: rgba(126, 34, 206, 0.10);
            --erp-orange-light: #c2410c;

            --erp-shadow: 0 2px 10px rgba(15, 23, 42, 0.06);
            --erp-loader-bg: rgba(255, 255, 255, 0.85);
        }

        /* ====================================================================
           GLOBAL THEME-AWARE BASE RULES (DRIVEN BY --erp-* VARIABLES)
           ==================================================================== */
        body,
        .main-content-wrap,
        .app-admin-wrap,
        .layout-horizontal-bar,
        .main-content,
        .layout-horizontal-bar .main-content-wrap {
            background-color: var(--erp-bg) !important;
            background: var(--erp-bg) !important;
            color: var(--erp-text) !important;
        }

        .breadcrumb h1,
        .card-title,
        .card-title span,
        .card-icon-bg-primary .content p.lead {
            color: var(--erp-text-strong) !important;
        }
        .breadcrumb ul li {
            color: var(--erp-text-muted) !important;
        }
        .separator-breadcrumb {
            border-color: var(--erp-border) !important;
        }

        .text-primary, a { color: var(--erp-accent) !important; }
        a:hover { color: #c96205 !important; text-decoration: none; }
        .bg-primary { background-color: #e37209 !important; }
        .border-primary { border-color: #e37209 !important; }

        .btn-primary {
            background-color: #e37209 !important;
            border-color: #e37209 !important;
            color: #ffffff !important;
            box-shadow: 0 4px 10px rgba(227, 114, 9, 0.2) !important;
        }
        .btn-primary:hover, .btn-primary:focus, .btn-primary:active, .btn-primary.active {
            background-color: #c96205 !important;
            border-color: #c96205 !important;
            color: #ffffff !important;
        }
        .btn-outline-primary {
            color: #e37209 !important;
            border-color: #e37209 !important;
        }
        .btn-outline-primary:hover, .btn-outline-primary:focus, .btn-outline-primary:active {
            background-color: #e37209 !important;
            color: #ffffff !important;
        }
        .sidebar-left .navigation-left .nav-item.active {
            background: #e37209 !important;
            color: #fff !important;
        }
        .badge-primary {
            background-color: #e37209 !important;
            color: #ffffff !important;
        }

        /* Standard Cards & Modals */
        .card {
            background-color: var(--erp-surface-raised) !important;
            border: 1px solid var(--erp-border) !important;
            color: var(--erp-text) !important;
            box-shadow: var(--erp-shadow);
        }
        .modal-content {
            background-color: var(--erp-surface-raised) !important;
            border: 1px solid var(--erp-border) !important;
            color: var(--erp-text) !important;
        }
        .modal-header, .modal-footer {
            border-color: var(--erp-border) !important;
        }

        /* Standard Form Controls */
        .form-control {
            background-color: var(--erp-input-bg) !important;
            border: 1px solid var(--erp-border-strong) !important;
            color: var(--erp-text-strong) !important;
        }
        .form-control:focus {
            background-color: var(--erp-input-bg) !important;
            border-color: #e37209 !important;
            color: var(--erp-text-strong) !important;
            box-shadow: 0 0 0 0.2rem rgba(227, 114, 9, 0.16) !important;
        }
        .form-control[readonly] {
            background-color: var(--erp-input-ro) !important;
            color: var(--erp-cyan) !important;
        }
        label {
            color: var(--erp-text-label);
        }

        /* Unified Theme-Aware Table Styling */
        .table, .table-responsive table {
            background-color: var(--erp-row-odd) !important;
            color: var(--erp-text) !important;
            font-size: 11.5px !important;
            border-collapse: collapse !important;
            width: 100% !important;
            border: 1px solid var(--erp-border) !important;
        }
        .table th, .table-responsive table th, th {
            background-color: var(--erp-thead-bg) !important;
            color: var(--erp-text-strong) !important;
            font-weight: 700 !important;
            text-transform: uppercase !important;
            letter-spacing: 0.04em !important;
            padding: 10px 8px !important;
            border: 1px solid var(--erp-border) !important;
            border-bottom: 2px solid var(--erp-border-strong) !important;
            vertical-align: middle !important;
        }
        .table td, .table-responsive table td, td {
            padding: 8px 8px !important;
            border: 1px solid var(--erp-border) !important;
            color: var(--erp-text) !important;
            vertical-align: middle !important;
        }
        .table-striped tbody tr:nth-of-type(odd),
        .table-responsive table tbody tr:nth-of-type(odd) {
            background-color: var(--erp-row-odd) !important;
        }
        .table-striped tbody tr:nth-of-type(even),
        .table-responsive table tbody tr:nth-of-type(even) {
            background-color: var(--erp-row-even) !important;
        }
        .table-hover tbody tr:hover,
        .table-responsive table tbody tr:hover,
        tbody tr:hover {
            background-color: var(--erp-row-hover) !important;
            color: var(--erp-text-strong) !important;
        }

        /* Dropdowns & jQuery UI Autocomplete */
        .dropdown-menu {
            background-color: var(--erp-surface-raised) !important;
            border: 1px solid var(--erp-border) !important;
            color: var(--erp-text) !important;
        }
        .dropdown-menu .dropdown-item {
            color: var(--erp-text) !important;
        }
        .dropdown-menu .dropdown-item:hover {
            background-color: var(--erp-row-hover) !important;
            color: var(--erp-accent) !important;
        }
        .ui-widget-content {
            background: var(--erp-surface-raised) !important;
            border: 1px solid var(--erp-border-strong) !important;
            color: var(--erp-text-strong) !important;
        }
        .ui-menu .ui-menu-item-wrapper {
            color: var(--erp-text-strong) !important;
        }
        .ui-menu .ui-menu-item-wrapper.ui-state-active {
            background: var(--erp-accent) !important;
            border-color: var(--erp-accent) !important;
            color: #ffffff !important;
        }

        /* Dark-only legacy light-inline rescue */
        html[data-theme="dark"] [style*="color: #111"],
        html[data-theme="dark"] [style*="color:#111"],
        html[data-theme="dark"] [style*="color: #333"],
        html[data-theme="dark"] [style*="color:#333"],
        html[data-theme="dark"] [style*="color: #555"],
        html[data-theme="dark"] [style*="color:#555"] {
            color: #e0e0e0 !important;
        }
        html[data-theme="dark"] [style*="background-color: #f8f9fa"],
        html[data-theme="dark"] [style*="background-color:#f8f9fa"],
        html[data-theme="dark"] [style*="background-color: #f5f6fa"],
        html[data-theme="dark"] [style*="background-color:#f5f6fa"] {
            background-color: #333333 !important;
            border-color: #444444 !important;
        }

        /* Badges & Misc */
        .label, .badge {
            font-size: 9px !important;
            font-weight: 700 !important;
            padding: 3px 6px !important;
            border-radius: 4px !important;
        }
        .ps__thumb-y { background-color: #e37209 !important; }
        .dis_td { font-size: 14px; font-weight: bold; }
        .shift_a { background-color: #80d18e; }
        .shift_b { background-color: #d18f80; }

        /* ====================================================================
           UNIFIED ERP REPORT DESIGN SYSTEM
           Normalizes typography, filter bars, cards, buttons & tables across
           ALL legacy & modern ERP list/report pages (Light + Dark theme).
           ==================================================================== */
        body, .main-content, .main-content table, .main-content input,
        .main-content select, .main-content textarea, .main-content button,
        .main-content .btn {
            font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, Roboto, 'Helvetica Neue', Arial, sans-serif !important;
        }

        /* 1. Unified Report Page Titles & Subtitles */
        .main-content .rp-title,
        .main-content .prp-title,
        .main-content .sch-title,
        .main-content .iss-rep-title,
        .main-content .rmrep-title,
        .main-content .qcr-hero h3,
        .main-content .ml-title,
        .main-content .mc-rep-title,
        .main-content .card > .card-body > .card-title {
            font-size: 18px !important;
            font-weight: 700 !important;
            color: var(--erp-text-strong) !important;
            letter-spacing: -0.01em !important;
            line-height: 1.25 !important;
        }
        .main-content .rp-sub,
        .main-content .prp-sub,
        .main-content .iss-rep-sub,
        .main-content .rmrep-sub,
        .main-content .qcr-hero p,
        .main-content .ml-sub,
        .main-content .mc-rep-sub {
            font-size: 11.5px !important;
            color: var(--erp-text-muted) !important;
        }

        /* 2. Unified Legacy Filter Bar (.breadcrumb) & Cards */
        .main-content > .breadcrumb {
            background: var(--erp-surface) !important;
            border: 1px solid var(--erp-border) !important;
            border-radius: 10px !important;
            padding: 13px 15px !important;
            margin: 0 0 14px 0 !important;
            box-shadow: var(--erp-shadow) !important;
            align-items: flex-end;
            row-gap: 8px;
        }
        .main-content .card {
            background: var(--erp-surface) !important;
            border: 1px solid var(--erp-border) !important;
            border-radius: 10px !important;
            box-shadow: var(--erp-shadow) !important;
        }
        .main-content label,
        .main-content .mc-f-lbl,
        .main-content .iss-f-lbl,
        .main-content .ml-lbl,
        .main-content .rmrep-lbl {
            font-size: 10.5px !important;
            font-weight: 700 !important;
            text-transform: uppercase !important;
            letter-spacing: 0.3px !important;
            color: var(--erp-text-label) !important;
            margin-bottom: 4px !important;
        }

        /* 3. Unified Inputs & Selects */
        .main-content input.form-control,
        .main-content select.form-control {
            height: 34px !important;
            font-size: 12px !important;
            border-radius: 6px !important;
            background-color: var(--erp-input-bg) !important;
            border: 1px solid var(--erp-border-strong) !important;
            color: var(--erp-text-strong) !important;
            padding: 4px 9px !important;
        }
        .main-content input.form-control:focus,
        .main-content select.form-control:focus,
        .main-content textarea.form-control:focus {
            border-color: #e37209 !important;
            box-shadow: 0 0 0 2px rgba(227, 114, 9, 0.18) !important;
            outline: none !important;
        }

        /* 4. Unified Action Buttons Across All Reports */
        .main-content .rp-btn,
        .main-content .prp-btn,
        .main-content .sch-btn,
        .main-content .iss-act-btn,
        .main-content .rmrep-btn,
        .main-content .qcr-btn,
        .main-content .ml-btn,
        .main-content .mc-act-btn,
        .main-content .iso-link-btn,
        .main-content .btn.btn-default,
        .main-content .btn.btn-sm.btn-outline-secondary {
            height: 32px !important;
            padding: 0 12px !important;
            border-radius: 6px !important;
            font-size: 11.5px !important;
            font-weight: 600 !important;
            display: inline-flex !important;
            align-items: center !important;
            gap: 5px !important;
            line-height: 1 !important;
            transition: all 0.15s ease !important;
            white-space: nowrap !important;
        }
        .main-content .rp-btn:not(.primary):not(.excel),
        .main-content .prp-btn:not(.primary):not(.excel),
        .main-content .sch-btn:not(.primary):not(.excel),
        .main-content .iss-act-btn:not(.primary):not(.excel),
        .main-content .rmrep-btn:not(.rmrep-btn-primary):not(.rmrep-btn-danger),
        .main-content .qcr-btn:not(.primary),
        .main-content .ml-btn:not(.primary),
        .main-content .mc-act-btn:not(.primary):not(.excel),
        .main-content .btn.btn-default {
            background: var(--erp-surface-raised) !important;
            border: 1px solid var(--erp-border-strong) !important;
            color: var(--erp-text-strong) !important;
        }
        .main-content .rp-btn:not(.primary):not(.excel):hover,
        .main-content .prp-btn:not(.primary):not(.excel):hover,
        .main-content .sch-btn:not(.primary):not(.excel):hover,
        .main-content .iss-act-btn:not(.primary):not(.excel):hover,
        .main-content .rmrep-btn:not(.rmrep-btn-primary):not(.rmrep-btn-danger):hover,
        .main-content .qcr-btn:not(.primary):hover,
        .main-content .ml-btn:not(.primary):hover,
        .main-content .mc-act-btn:not(.primary):not(.excel):hover,
        .main-content .btn.btn-default:hover {
            background: var(--erp-row-hover) !important;
            border-color: #e37209 !important;
            color: var(--erp-accent-text) !important;
        }

        /* Primary Brand Buttons (unified Metalcore orange) */
        .main-content .rp-btn.primary,
        .main-content .prp-btn.primary,
        .main-content .sch-btn.primary,
        .main-content .iss-act-btn.primary,
        .main-content .rmrep-btn-primary,
        .main-content .qcr-btn.primary,
        .main-content .ml-btn.primary,
        .main-content .mc-act-btn.primary,
        .main-content .btn-primary,
        .main-content input[type="button"][value="Search"],
        .main-content button[value="Search"],
        .main-content #supplier_search,
        .main-content #product_search,
        .main-content #customer_search {
            background: #e37209 !important;
            border: 1px solid #e37209 !important;
            color: #ffffff !important;
            border-radius: 6px !important;
            font-weight: 700 !important;
            height: 32px !important;
            font-size: 12px !important;
        }
        .main-content .rp-btn.primary:hover,
        .main-content .prp-btn.primary:hover,
        .main-content .sch-btn.primary:hover,
        .main-content .iss-act-btn.primary:hover,
        .main-content .rmrep-btn-primary:hover,
        .main-content .qcr-btn.primary:hover,
        .main-content .ml-btn.primary:hover,
        .main-content .mc-act-btn.primary:hover,
        .main-content .btn-primary:hover,
        .main-content input[type="button"][value="Search"]:hover,
        .main-content #supplier_search:hover,
        .main-content #product_search:hover,
        .main-content #customer_search:hover {
            background: #c96205 !important;
            border-color: #c96205 !important;
            color: #ffffff !important;
        }

        /* Excel Export Buttons (clean soft-green, Light + Dark theme) */
        html[data-theme="light"] .main-content .excel,
        html[data-theme="light"] .main-content button[onclick*="export"],
        html[data-theme="light"] .main-content button[onclick*="fun_export_xls"] {
            background: #ecfdf5 !important;
            border: 1px solid #86efac !important;
            color: #166534 !important;
        }
        html[data-theme="light"] .main-content .excel:hover,
        html[data-theme="light"] .main-content button[onclick*="fun_export_xls"]:hover {
            background: #dcfce7 !important;
            border-color: #16a34a !important;
            color: #14532d !important;
        }
        html[data-theme="dark"] .main-content .excel,
        html[data-theme="dark"] .main-content button[onclick*="fun_export_xls"] {
            background: rgba(22, 163, 74, 0.16) !important;
            border: 1px solid rgba(74, 222, 128, 0.45) !important;
            color: #86efac !important;
        }
        html[data-theme="dark"] .main-content .excel:hover,
        html[data-theme="dark"] .main-content button[onclick*="fun_export_xls"]:hover {
            background: rgba(22, 163, 74, 0.28) !important;
            color: #bbf7d0 !important;
        }

        /* 5. Unified Data Tables Across All Reports */
        .main-content table.table,
        .main-content .rp-tbl,
        .main-content .prp-tbl,
        .main-content .sch-tbl,
        .main-content .ml-tbl,
        .main-content .rmrep-tbl,
        .main-content .qcr-tbl {
            font-size: 11.8px !important;
            color: var(--erp-text) !important;
        }
        .main-content table.table thead th,
        .main-content .rp-tbl thead th,
        .main-content .prp-tbl thead th,
        .main-content .sch-tbl thead th,
        .main-content .ml-tbl thead th,
        .main-content .rmrep-tbl thead th,
        .main-content .qcr-tbl thead th {
            background: var(--erp-thead-bg) !important;
            color: var(--erp-text-label) !important;
            font-size: 10.5px !important;
            font-weight: 700 !important;
            text-transform: uppercase !important;
            letter-spacing: 0.35px !important;
            padding: 8px 8px !important;
            border-bottom: 2px solid var(--erp-border-strong) !important;
            border-color: var(--erp-border) !important;
            vertical-align: middle !important;
        }
        .main-content table.table tbody td,
        .main-content .rp-tbl tbody td,
        .main-content .prp-tbl tbody td,
        .main-content .sch-tbl tbody td,
        .main-content .ml-tbl tbody td,
        .main-content .rmrep-tbl tbody td,
        .main-content .qcr-tbl tbody td {
            padding: 6px 8px !important;
            border-color: var(--erp-border-soft) !important;
            vertical-align: middle !important;
        }
        .main-content table.table tbody tr:hover td,
        .main-content .rp-tbl tbody tr:hover td,
        .main-content .prp-tbl tbody tr:hover td,
        .main-content .sch-tbl tbody tr:hover td,
        .main-content .ml-tbl tbody tr:hover td,
        .main-content .rmrep-tbl tbody tr:hover td,
        .main-content .qcr-tbl tbody tr:hover td {
            background: var(--erp-row-hover) !important;
        }

        /* 6. Unified KPI Summary Strip (reusable on all reports) */
        .erp-kpi-strip {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 10px;
            margin-bottom: 12px;
        }
        .erp-kpi-card {
            background: var(--erp-surface-2);
            border: 1px solid var(--erp-border);
            border-left: 3px solid var(--erp-border-strong);
            border-radius: 8px;
            padding: 9px 12px;
        }
        .erp-kpi-card.green  { border-left-color: #16a34a; }
        .erp-kpi-card.accent { border-left-color: #e37209; }
        .erp-kpi-card.info   { border-left-color: #0284c7; }
        .erp-kpi-card.red    { border-left-color: #dc2626; }
        .erp-kpi-card .ek-l {
            font-size: 10px; font-weight: 700; text-transform: uppercase;
            letter-spacing: 0.35px; color: var(--erp-text-muted);
        }
        .erp-kpi-card .ek-v {
            font-size: 18px; font-weight: 800; color: var(--erp-text-strong);
            line-height: 1.2; margin-top: 2px;
        }

        /* 7. Unified Table Row Action Buttons (Po/new_po_list, Store/stocklist, Production/list, Supplier, QC, etc.) */
        .main-content table tbody td .btn,
        .main-content table tbody td a.btn,
        .main-content table tbody td .sl-btn,
        .main-content table tbody td .qcr-act,
        .main-content table tbody td .ml-act,
        .main-content table tbody td .prp-act {
            height: 25px !important;
            padding: 0 8px !important;
            font-size: 10.5px !important;
            font-weight: 700 !important;
            border-radius: 5px !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            gap: 3px !important;
            line-height: 1 !important;
            white-space: nowrap !important;
            box-shadow: none !important;
            margin: 1px 0 !important;
            text-decoration: none !important;
        }
        /* Edit / Warning row buttons -> clean soft amber */
        .main-content table tbody td .btn-warning,
        .main-content table tbody td .sl-btn-edit,
        .main-content table tbody td .ml-act.edit {
            background: rgba(217, 119, 6, 0.12) !important;
            border: 1px solid rgba(217, 119, 6, 0.45) !important;
            color: #b45309 !important;
        }
        html[data-theme="dark"] .main-content table tbody td .btn-warning,
        html[data-theme="dark"] .main-content table tbody td .sl-btn-edit,
        html[data-theme="dark"] .main-content table tbody td .ml-act.edit {
            color: #fbbf24 !important;
        }
        /* View / Print / Info row buttons -> clean soft blue */
        .main-content table tbody td .btn-info,
        .main-content table tbody td .btn-primary,
        .main-content table tbody td .sl-btn-rm,
        .main-content table tbody td .ml-act.hist {
            background: rgba(2, 132, 199, 0.10) !important;
            border: 1px solid rgba(2, 132, 199, 0.42) !important;
            color: #0369a1 !important;
        }
        html[data-theme="dark"] .main-content table tbody td .btn-info,
        html[data-theme="dark"] .main-content table tbody td .btn-primary,
        html[data-theme="dark"] .main-content table tbody td .sl-btn-rm,
        html[data-theme="dark"] .main-content table tbody td .ml-act.hist {
            color: #38bdf8 !important;
        }
        /* Success / Eval / Resolve row buttons -> clean soft green */
        .main-content table tbody td .btn-success,
        .main-content table tbody td .sl-btn-eval,
        .main-content table tbody td .ml-act.resolve {
            background: rgba(22, 163, 74, 0.10) !important;
            border: 1px solid rgba(22, 163, 74, 0.42) !important;
            color: #15803d !important;
        }
        html[data-theme="dark"] .main-content table tbody td .btn-success,
        html[data-theme="dark"] .main-content table tbody td .sl-btn-eval,
        html[data-theme="dark"] .main-content table tbody td .ml-act.resolve {
            color: #4ade80 !important;
        }
        /* Delete / Danger row buttons -> clean soft red */
        .main-content table tbody td .btn-danger,
        .main-content table tbody td .qcr-act.del {
            background: rgba(220, 38, 38, 0.10) !important;
            border: 1px solid rgba(220, 38, 38, 0.40) !important;
            color: #b91c1c !important;
        }
        html[data-theme="dark"] .main-content table tbody td .btn-danger,
        html[data-theme="dark"] .main-content table tbody td .qcr-act.del {
            color: #f87171 !important;
        }

        /* 8. Normalize oversized/tiny text inside report tables */
        .main-content table tbody td {
            font-size: 11.5px !important;
            line-height: 1.35 !important;
        }
        .main-content table tbody td small {
            font-size: 10px !important;
        }
        /* Consistent right-aligned header action bars */
        .main-content .rp-head-btns,
        .main-content .sch-btns,
        .main-content .ml-btns,
        .main-content .mc-rep-actions,
        .main-content .iss-rep-actions {
            display: flex !important;
            flex-wrap: wrap !important;
            gap: 6px !important;
            justify-content: flex-end !important;
            align-items: center !important;
        }

        @media print {
            a[href]:after { content: none !important; }
        }
        .loader {
            position: fixed; left: 0px; top: 0px; width: 100%; height: 100%; z-index: 1000000;
            background: url('<?php echo base_url();?>pic/loading.gif') 50% 50% no-repeat var(--erp-loader-bg);
            opacity: .85;
        }
    </style>
    <div class="loader" style="display:none;"></div>
</head>
