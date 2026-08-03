<!DOCTYPE html>
<html lang="en" dir="ltr" translate="no">


<head>
   <meta charset="UTF-8" />
   <meta name="google" content="notranslate">

    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <meta http-equiv="X-UA-Compatible" content="ie=edge" />
    <meta name="author" content="https://keepcoding.in/" />
    <title><?php if(isset($company[0]['full_name'])){echo $company[0]['full_name'];}?></title>
    <link href="<?php echo base_url();?>dist-assets/css/themes/dark-purple.min.css" rel="stylesheet" />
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
        /* ====================================================================
           SOFT DARK GRAY & ORANGE THEMING OVERRIDES (MS OFFICE STYLE)
           ==================================================================== */
        :root {
            --purple: #e37209 !important;
            --primary: #e37209 !important;
            --primary-hover: #c96205 !important;
            --primary-bg: #e37209 !important;
            --primary-color: #ffffff !important;
        }
        
        body, 
        .main-content-wrap, 
        .app-admin-wrap, 
        .layout-horizontal-bar, 
        .main-content,
        .layout-horizontal-bar .main-content-wrap {
            background-color: #262626 !important;
            background: #262626 !important;
            color: #e0e0e0 !important;
        }

        /* Override dark font inline styles to light gray/white */
        [style*="color: #111"], [style*="color:#111"],
        [style*="color: #333"], [style*="color:#333"],
        [style*="color: #555"], [style*="color:#555"],
        .breadcrumb h1, .breadcrumb ul li {
            color: #e0e0e0 !important;
        }
        
        /* Specific header text to pure white */
        .breadcrumb h1,
        .card-title,
        .card-title span,
        .health-check-item span[style*="color: #111"],
        .card-icon-bg-primary .content p.lead {
            color: #ffffff !important;
        }

        /* Override light background inline styles to soft dark gray */
        [style*="background-color: #f8f9fa"], [style*="background-color:#f8f9fa"],
        [style*="background-color: #f5f6fa"], [style*="background-color:#f5f6fa"],
        .card-body .rounded[style*="background-color: #f8f9fa"] {
            background-color: #333333 !important;
            border-color: #444444 !important;
        }

        .text-primary, a {
            color: #e37209 !important;
        }
        a:hover {
            color: #c96205 !important;
            text-decoration: none;
        }
        
        .bg-primary {
            background-color: #e37209 !important;
        }

        .border-primary {
            border-color: #e37209 !important;
        }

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

        /* table hover override & global styling */
        .table-responsive table tbody tr:hover { background-color: #404040 !important; }
        
        /* Unified Modern Table Styles */
        .table, .table-responsive table {
            background-color: #2b2b2b !important;
            color: #f1f5f9 !important;
            font-size: 11px !important;
            border-collapse: collapse !important;
            width: 100% !important;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            border: 1px solid #3d3d3d !important;
        }
        .table th, .table-responsive table th, th {
            background-color: #1e1e1e !important;
            color: #ffffff !important;
            font-weight: 700 !important;
            text-transform: uppercase !important;
            letter-spacing: 0.05em !important;
            padding: 10px 8px !important;
            border: 1px solid #3d3d3d !important;
            border-bottom: 2px solid #555555 !important;
            vertical-align: middle !important;
        }
        .table td, .table-responsive table td, td {
            padding: 8px 8px !important;
            border: 1px solid #3d3d3d !important;
            color: #e2e8f0 !important;
            vertical-align: middle !important;
        }
        .table-striped tbody tr:nth-of-type(odd), .table-responsive table tbody tr:nth-of-type(odd) {
            background-color: #323232 !important;
        }
        .table-striped tbody tr:nth-of-type(even), .table-responsive table tbody tr:nth-of-type(even) {
            background-color: #2b2b2b !important;
        }
        .table-hover tbody tr:hover, .table-responsive table tbody tr:hover, tbody tr:hover {
            background-color: #404040 !important;
            color: #ffffff !important;
        }
        
        /* Badges & Labels adjustments for tables */
        .label, .badge {
            font-size: 9px !important;
            font-weight: 700 !important;
            padding: 3px 6px !important;
            border-radius: 4px !important;
        }
        
        .form-control {
            background-color: #333333 !important;
            border: 1px solid #444444 !important;
            color: #e0e0e0 !important;
        }
        .form-control:focus {
            background-color: #404040 !important;
            border-color: #e37209 !important;
            color: #ffffff !important;
            box-shadow: 0 0 0 0.2rem rgba(227, 114, 9, 0.15) !important;
        }

        .card {
            background-color: #333333 !important;
            border: 1px solid #444444 !important;
            color: #e0e0e0 !important;
        }

        .modal-content {
            background-color: #333333 !important;
            border: 1px solid #444444 !important;
            color: #e0e0e0 !important;
        }
        .modal-header, .modal-footer {
            border-color: #444444 !important;
        }

        .ps__thumb-y {
            background-color: #e37209 !important;
        }
        /* auto complate */
        .dis_td {font-size:14px; font-weight:bold;}
        .shift_a{background-color:#80d18e;}
        .shift_b{background-color:#d18f80;}
        .dis_td {font-size:14px; font-weight:bold;}
        
        .ui-widget-content 
        {
            border: 1px solid #444444;
            color: #222222;
        }
        
        @media print {
            a[href]:after {
                content: none !important;
            }
        }
        .loader {
            position: fixed;
            left: 0px;
            top: 0px;
            width: 100%;
            height: 100%;
            z-index: 1000000;
            background: url('<?php echo base_url();?>pic/loading.gif') 50% 50% no-repeat rgba(38,38,38,0.85);
            opacity: .8;
        }
    </style>
    <div class="loader" style="display:none;"></div></div>
    
</head>