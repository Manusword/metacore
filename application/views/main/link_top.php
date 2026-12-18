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
    <link rel="icon" type="image/png" sizes="32x32" href="<?php echo base_url('pic/favicons/favicon-32x32.png'); ?>">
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
