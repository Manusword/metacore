<?php 
    $login_emp_id = $this->session->userdata('login_emp_id');
    $empData = $this->Base->emp_details_from_emp_code($login_emp_id);
    /*
?>
<body class="text-left">
    <div class="app-admin-wrap layout-sidebar-large">
        <div class="main-header" style="background-color:<?php if(isset($design[0]['details1'])){echo $design[0]['details1'];}else{echo "red";}?>; color:<?php if(isset($design[0]['details2'])){echo $design[0]['details2'];}else{echo "white";}?>;">
            <div class="logo" >
                <a href="<?php echo base_url();?>index.php/Welcome/home">
                <img  src="<?php echo base_url(); if(isset($company[0]['details3'])){echo $company[0]['details3'];}?>" alt="company logo">
                </a>
            </div>
            <div class="menu-toggle">
                <div></div>
                <div></div>
                <div></div>
            </div>
            <div class="d-flex align-items-center">
                
                <!-- / Mega menu -->
                <div  class="dropdown mega-menu d-none d-md-block">
                    <h3 style="color:<?php if(isset($design[0]['details3'])){echo $design[0]['details3'];}else{echo "white";}?>;">
                    <?php if(isset($company[0]['details1'])){echo $company[0]['details1'];}?>
                    </h3>
                </div>

               
            </div>

            <div style="margin: auto"> </div>
            
            <div class="header-part-right">
                
                <!-- Notificaiton End -->

                <?php 
                if($login_emp_id ==1){
                ?>
                    <div class="dropdown">
                    <button style="margin-left: 200px;"  onclick="fun_ask_to_ai()" type="button" class="btn btn-warning" data-toggle="modal" data-target="#aiModalLong">Ask AI about this page</button>
                    </div>
                <?php }?>


                <!-- User avatar dropdown -->
                <div class="dropdown">
                    <div class="user col align-self-end">
                        <img src="<?php echo base_url();?>dist-assets/images/faces/new.png" id="userDropdown" alt="" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        <div class="dropdown-menu dropdown-menu-right" aria-labelledby="userDropdown">
                            <a class="dropdown-item"></a>
                            <a class="dropdown-item" href="<?php echo base_url();?>index.php/Welcome/home?Welcome/password_update" style="color:blue">Password Change</a>
                            <a class="dropdown-item" href="<?php echo base_url();?>index.php/Welcome/logout" style="color:blue">Sign out</a>
                        </div>
                        <?php if(!empty($empData)){echo $empData[0]['first_name'];}?>
                    </div>
                </div>
            </div>
            
        </div>
         
        <div class="side-content-wrap">
            <div class="sidebar-left open rtl-ps-none" data-perfect-scrollbar="" data-suppress-scroll-x="true">
                <ul class="navigation-left">
                    <style> 
                        /* Style the buttons *-/
                        .menu_item 
                        {
                            border: none;
                            outline: none;
                            padding: 10px 16px;
                            background-color: <?php if(isset($design[0]['details6'])){echo $design[0]['details6'];}else{echo "black";}?>;
                            cursor: pointer;
                        }

                        /* Style the active class (and buttons on mouse-over) *-/
                        .active, .menu_item:hover 
                        {
                            background-color: <?php if(isset($design[0]['details5'])){echo $design[0]['details5'];}else{echo "red";}?>;
                        }
                    </style>

                    <?php 
                        $menu_list = $this->Base->get_all_main_menu();
                        foreach($menu_list as $m)
                        {
                            if(in_array($login_emp_id ,explode(',',$m['access_to_emp_id'])))
                            {
                                ?>
                                    <li class="nav-item menu_item"  data-item="<?php echo $m['id_name']?>"><span class="nav-text"><?php echo $m['name']?></span></li>
                                <?php
                            }
                        }
                    ?>

                  
                   <!--
                         <li class="nav-item menu_item"  data-item="Dashboard"><span class="nav-text">Dashboard</span></li>
                        <li class="nav-item menu_item" data-item="Product"><span class="nav-text">Product</span></li>
                        <li class="nav-item menu_item" data-item="Supplier"><span class="nav-text">Supplier</span></li>
                        <li class="nav-item menu_item" data-item="Customer"><span class="nav-text">Customer</span></li>
                        <li class="nav-item menu_item" data-item="PO"><span class="nav-text">PO</span></li>
                        <li class="nav-item menu_item" data-item="Maintenance"><span class="nav-text">Maintenance</span></li>
                        <li class="nav-item menu_item" data-item="MOM"><span class="nav-text">MOM</span></li>
                        <li class="nav-item menu_item" data-item="Machine"><span class="nav-text">Machine</span></li>
                        <li class="nav-item menu_item" data-item="Production"><span class="nav-text">Production</span></li>
                        <li class="nav-item menu_item" data-item="Store"><span class="nav-text">Store</span></li>
                        <li class="nav-item menu_item" data-item="Dispatch"><span class="nav-text">Dispatch</span></li>
                        <li class="nav-item menu_item" data-item="Hr"><span class="nav-text">HR</span></li>
                    -->
                    <!--
                        <li class="nav-item menu_item" data-item="QC"><span class="nav-text">QC</span></li>
                        <li class="nav-item menu_item" data-item="Account"><span class="nav-text">Account</span></li>
                        <li class="nav-item" data-item="product"><a class="nav-item-hold" href="#"><i class="nav-icon i-Library"></i><span class="nav-text">Product</span></a> </li>
                   -->
                </ul>
              
            </div>
 

            <div class="sidebar-left-secondary rtl-ps-none" data-perfect-scrollbar="" data-suppress-scroll-x="true">
                <!-- Submenu Dashboards-->

                <?php 
                        
                    foreach($menu_list as $m)
                    {
                        if(in_array($login_emp_id ,explode(',',$m['access_to_emp_id'])))
                        {
                            ?>
                                <ul class="childNav" data-parent="<?php echo $m['id_name'];?>">
                                <?php
                                $sub_menu_list = $this->Base->get_all_sub_menu_from_main_id($m['id']);
                                foreach($sub_menu_list as $n)
                                {
                                    if(in_array($login_emp_id ,explode(',',$n['access_to_emp_id'])))
                                    {
                                        if($n['is_direct_link']=='Yes')
                                        {
                                            ?>
                                                <li class="nav-item menu-toggle"><a href="<?php echo base_url();?><?php echo $n['link'];?>"><span class="item-name"><?php echo $n['name'];?></span></a></li>
                                            <?php
                                        }
                                        else
                                        {
                                            ?>
                                                <li class="nav-item menu-toggle"><a href="#"  onClick="showPage(this.id)" id="<?php echo $n['id_name'];?>"><span class="item-name"><?php echo $n['name'];?></span></a></li>
                                            <?php
                                        }
                                    }//sub
                                }//sub for
                                ?>
                                </ul> 
                            <?php
                        }//main menu
                    }//foreach
                ?>

                <?php /*
                <ul class="childNav" data-parent="Dashboard">
                    <li class="nav-item menu-toggle"><a href="<?php echo base_url();?>index.php/Welcome/home"><span class="item-name">Home</span></a></li>
                    <li class="nav-item menu-toggle"><a href="#"  onClick="showPage(this.id)" id="Welcome/dispatch_dashboard"><span class="item-name">Dispatch</span></a></li>
                    <li class="nav-item menu-toggle"><a href="#"  onClick="showPage(this.id)" id="Welcome/energy_dashboard"><span class="item-name">Energy</span></a></li>
                </ul>
                *-/?>

               
            </div>
            <div class="sidebar-overlay"></div>
        </div>
        <!-- =============== Left side End ================-->


       
        <!-- Ai Modal -->
        <div class="modal fade" id="aiModalLong" >
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="aiModalLongTitle" style=" color:#007bff">AI Assistance</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div >
                        <?php $this->Aimodel->ai_box_popup();?>
                    </div>
                </div>
            </div>
        </div>
        <!-- Ai Modal -->
*/?>



<style>
/* Make top navigation bar menu items compact for ERP departments */
.layout-horizontal-bar .header-topnav .topnav a,
.layout-horizontal-bar .header-topnav .topnav label {
    padding: 10px 4px !important;
    font-size: 11px !important;
    font-weight: 600 !important;
    color: #e2e8f0 !important;
    height: 40px !important;
    transition: all 0.25s ease !important;
    position: relative;
    letter-spacing: 0.1px;
}

.layout-horizontal-bar .header-topnav .topnav ul.menu > li > div > a,
.layout-horizontal-bar .header-topnav .topnav ul.menu > li > div > div {
    margin: 0 2px !important;
    height: 40px !important;
}

.layout-horizontal-bar .header-topnav .topnav ul.menu {
    height: auto !important;
    display: flex !important;
    align-items: center !important;
    flex-wrap: nowrap !important;
    width: 100% !important;
}

.layout-horizontal-bar .header-topnav .topnav ul.menu > li {
    position: relative !important;
    display: inline-flex !important;
    flex-shrink: 0 !important;
}

.layout-horizontal-bar .header-topnav .topnav ul.menu > li.menu-right-setting {
    margin-left: auto !important;
}
.layout-horizontal-bar .header-topnav .topnav ul.menu > li.menu-right-setting ul {
    left: auto !important;
    right: 0 !important;
}

.layout-horizontal-bar .header-topnav .topnav ul.menu > li > div,
.layout-horizontal-bar .header-topnav .topnav ul.menu > li > div > div {
    position: relative !important;
}

.layout-horizontal-bar .header-topnav {
    top: 60px !important;
    background-color: #202020 !important;
    border-top: 2px solid #e37209 !important; /* Elegant orange top bar */
    border-bottom: 1px solid #333333 !important;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.15) !important;
    height: auto !important;
}

/* Hide navigation icons on smaller screens to fit all 19 menus in a single row */
@media (max-width: 1400px) {
    .layout-horizontal-bar .header-topnav .topnav .nav-icon {
        display: none !important;
    }
}

/* Push down content dynamically if layout wraps on small screens */
@media (max-width: 1200px) {
    .layout-horizontal-bar .main-content-wrap {
        margin-top: 152px !important;
    }
}

@media (max-width: 991px) {
    .layout-horizontal-bar .main-content-wrap {
        margin-top: 194px !important;
    }
}

.layout-horizontal-bar .header-topnav .topnav ul li ul li a {
    padding: 5px 14px !important;
    font-size: 12px !important;
    font-weight: 600 !important;
    line-height: 1.35 !important;
    min-height: 0 !important;
    height: auto !important;
    color: #e2e8f0 !important;
    border-radius: 5px !important;
    margin: 1px 4px !important;
    white-space: nowrap !important;
    transition: background-color 0.12s ease, color 0.12s ease !important;
}

.layout-horizontal-bar .header-topnav .topnav ul ul {
    top: 38px !important;
    border: 1px solid #3f3f46 !important;
    box-shadow: 0 10px 28px rgba(0, 0, 0, 0.32) !important;
    border-radius: 8px !important;
    background-color: #242426 !important;
    padding: 5px 0 !important;
    overflow: visible !important;
    max-height: none !important;
    min-width: 195px !important;
}
html[data-theme="light"] .layout-horizontal-bar .header-topnav .topnav ul ul {
    background-color: #ffffff !important;
    border: 1px solid #e2e8f0 !important;
    box-shadow: 0 10px 28px rgba(15, 23, 42, 0.14) !important;
}
html[data-theme="light"] .layout-horizontal-bar .header-topnav .topnav ul li ul li a {
    color: #1e293b !important;
}
html[data-theme="light"] .layout-horizontal-bar .header-topnav .topnav ul li ul li:hover > a {
    color: #e37209 !important;
    background-color: rgba(227, 114, 9, 0.08) !important;
}
html[data-theme="dark"] .layout-horizontal-bar .header-topnav .topnav ul li ul li:hover > a {
    color: #fb923c !important;
    background-color: rgba(227, 114, 9, 0.14) !important;
}

/* 3rd level submenu flyout rules — EXACT match with 2nd level submenu */
.layout-horizontal-bar .header-topnav .topnav ul ul ul {
    opacity: 0 !important;
    visibility: hidden !important;
    position: absolute !important;
    top: -5px !important;
    left: 100% !important;
    transform: translateX(6px) !important;
    transition: opacity 0.16s ease, transform 0.16s ease, visibility 0.16s ease !important;
    z-index: 1000 !important;
    background-color: #242426 !important;
    border: 1px solid #3f3f46 !important;
    box-shadow: 0 10px 28px rgba(0, 0, 0, 0.32) !important;
    border-radius: 8px !important;
    padding: 5px 0 !important;
    min-width: 195px !important;
    list-style: none !important;
}
html[data-theme="dark"] .layout-horizontal-bar .header-topnav .topnav ul ul ul,
html[data-theme="dark"] .layout-horizontal-bar .header-topnav .topnav ul ul li.has-submenu > ul,
html[data-theme="dark"] .layout-horizontal-bar .header-topnav .topnav ul ul li.has-submenu > ul > li {
    background-color: #242426 !important;
    color: #e2e8f0 !important;
}
html[data-theme="dark"] .layout-horizontal-bar .header-topnav .topnav ul ul ul li a,
html[data-theme="dark"] .layout-horizontal-bar .header-topnav .topnav ul ul ul li a .item-name,
html[data-theme="dark"] .layout-horizontal-bar .header-topnav .topnav ul ul li.has-submenu > ul > li > a,
html[data-theme="dark"] .layout-horizontal-bar .header-topnav .topnav ul ul li.has-submenu > ul > li > a .item-name {
    padding: 5px 14px !important;
    font-size: 12px !important;
    font-weight: 600 !important;
    line-height: 1.35 !important;
    color: #e2e8f0 !important;
    background-color: transparent !important;
    border-radius: 5px !important;
    margin: 1px 4px !important;
}
html[data-theme="dark"] .layout-horizontal-bar .header-topnav .topnav ul ul ul li:hover > a,
html[data-theme="dark"] .layout-horizontal-bar .header-topnav .topnav ul ul ul li:hover > a .item-name,
html[data-theme="dark"] .layout-horizontal-bar .header-topnav .topnav ul ul li.has-submenu > ul > li:hover > a,
html[data-theme="dark"] .layout-horizontal-bar .header-topnav .topnav ul ul li.has-submenu > ul > li:hover > a .item-name {
    color: #fb923c !important;
    background-color: rgba(227, 114, 9, 0.14) !important;
}

.layout-horizontal-bar .header-topnav .topnav ul ul li {
    position: relative !important;
}

.layout-horizontal-bar .header-topnav .topnav ul ul li:hover > ul {
    opacity: 1 !important;
    visibility: visible !important;
    transform: translateX(0) !important;
}

.layout-horizontal-bar .header-topnav .topnav ul ul li.has-submenu > a::after {
    content: "▸" !important;
    float: right !important;
    margin-left: auto !important;
    padding-left: 10px !important;
    font-size: 10px !important;
    opacity: 0.6 !important;
}

.layout-horizontal-bar .header-topnav .topnav .nav-icon {
    margin-right: 2px !important;
    font-size: 11px !important;
}

/* Premium bottom line indicator on hover (No blocky background) */
.layout-horizontal-bar .header-topnav .topnav ul.menu > li > div > a:after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 15%;
    width: 70%;
    height: 3px;
    background-color: #e37209 !important; /* Orange line */
    transform: scaleX(0);
    transition: transform 0.25s ease;
}

.layout-horizontal-bar .header-topnav .topnav ul.menu > li:hover > div > a:after {
    transform: scaleX(1);
}

.layout-horizontal-bar .header-topnav .topnav ul.menu > li:hover > div > a {
    color: #e37209 !important;
    background-color: transparent !important;
}

.layout-horizontal-bar .header-topnav .topnav ul.menu > li:hover > div > a i {
    color: #e37209 !important;
}

/* Secondary dropdown hover */
.layout-horizontal-bar .header-topnav .topnav ul li ul li:hover a {
    color: #e37209 !important;
    background-color: #404040 !important;
}


/* Main header override: Sleek Matte Black */
.layout-horizontal-bar .main-header {
    background-color: #1c1c1c !important; /* Soft dark gray for main header */
    border-bottom: 2px solid #e37209 !important; /* Orange accent */
    color: #ffffff !important;
    height: 60px !important;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08) !important;
}


/* Align logo nicely inside existing header height with matching popup curve */
.layout-horizontal-bar .main-header .logo {
    height: 52px !important;
    padding: 3px 8px !important;
    border-radius: 10px !important;
    background: #ffffff;
    box-shadow: 0 2px 8px rgba(0,0,0,0.16);
    overflow: hidden;
    display: flex !important;
    align-items: center !important;
}
.layout-horizontal-bar .main-header .logo img {
    height: 100% !important;
    width: auto !important;
    max-height: 46px !important;
    border-radius: 8px !important;
    object-fit: contain !important;
    margin: 0 !important;
}

.layout-horizontal-bar .main-header .menu-toggle div {
    background: #ffffff !important;
}

.layout-horizontal-bar .main-header h3 {
    color: #ffffff !important;
    font-size: 1.15rem !important;
    font-weight: 700 !important;
    letter-spacing: 0.5px !important;
}

.layout-horizontal-bar .main-header .user {
    color: #ffffff !important;
    font-weight: 500 !important;
}

.layout-horizontal-bar .main-header .header-part-right i {
    color: #ffffff !important;
    background-color: rgba(255, 255, 255, 0.1) !important;
    border-radius: 50% !important;
}

.layout-horizontal-bar .main-header .header-part-right i:hover {
    background-color: rgba(255, 255, 255, 0.2) !important;
}

/* Content layout margin matching */
.layout-horizontal-bar .main-content-wrap {
    margin-top: 112px !important;
}

/* Button & Badge branding overrides */
.btn-primary {
    background-color: #e37209 !important;
    border-color: #e37209 !important;
    border-radius: 4px !important;
    font-weight: 600 !important;
    box-shadow: 0 4px 10px rgba(227, 114, 9, 0.15) !important;
}
.btn-primary:hover {
    background-color: #c96205 !important;
    border-color: #c96205 !important;
}
.btn-success {
    background-color: #2ea63b !important;
    border-color: #2ea63b !important;
    border-radius: 4px !important;
    font-weight: 600 !important;
    box-shadow: 0 4px 10px rgba(46, 166, 59, 0.15) !important;
}
.btn-success:hover {
    background-color: #248c30 !important;
    border-color: #248c30 !important;
}

.badge-primary {
    background-color: #e37209 !important;
}
.badge-warning {
    background-color: #2ea63b !important;
    color: white !important;
}

/* Theme Switcher Pill Button in Header */
.hdr-theme-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 12px;
    margin-right: 0;
    border-radius: 999px;
    border: 1px solid rgba(255, 255, 255, 0.22);
    background: rgba(255, 255, 255, 0.1);
    color: #ffffff !important;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.2s ease;
    line-height: 1;
    height: 32px;
}
.hdr-theme-btn:hover {
    border-color: #e37209;
    background: rgba(227, 114, 9, 0.25);
    color: #ffffff !important;
}
.hdr-theme-btn svg {
    width: 15px;
    height: 15px;
    flex-shrink: 0;
}

/* Light Mode Header & Topnav Overrides — Full Specificity for All Menu Levels */
html[data-theme="light"] .layout-horizontal-bar .main-header {
    background-color: #ffffff !important;
    border-bottom: 2px solid #e37209 !important;
    color: #0f172a !important;
    box-shadow: 0 2px 12px rgba(15, 23, 42, 0.08) !important;
}
html[data-theme="light"] .layout-horizontal-bar .main-header h3 {
    color: #0f172a !important;
}
html[data-theme="light"] .layout-horizontal-bar .main-header .user {
    color: #0f172a !important;
}
html[data-theme="light"] .layout-horizontal-bar .main-header .menu-toggle div {
    background: #1e293b !important;
}
html[data-theme="light"] .layout-horizontal-bar .main-header .header-part-right i {
    color: #334155 !important;
    background-color: #f1f5f9 !important;
}
html[data-theme="light"] .layout-horizontal-bar .main-header .header-part-right i:hover {
    background-color: #e2e8f0 !important;
    color: #e37209 !important;
}
html[data-theme="light"] .hdr-theme-btn {
    border-color: #cbd5e1 !important;
    background: #f1f5f9 !important;
    color: #0f172a !important;
}
html[data-theme="light"] .hdr-theme-btn:hover {
    border-color: #e37209 !important;
    background: #fff7ed !important;
    color: #c2410c !important;
}
html[data-theme="light"] .layout-horizontal-bar .header-topnav {
    background-color: #ffffff !important;
    border-top: 2px solid #e37209 !important;
    border-bottom: 1px solid #cbd5e1 !important;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.07) !important;
}
html[data-theme="light"] .layout-horizontal-bar .header-topnav .topnav a,
html[data-theme="light"] .layout-horizontal-bar .header-topnav .topnav label,
html[data-theme="light"] .layout-horizontal-bar .header-topnav .topnav .item-name,
html[data-theme="light"] .layout-horizontal-bar .header-topnav .topnav ul.menu > li > div > div > a,
html[data-theme="light"] .layout-horizontal-bar .header-topnav .topnav ul.menu > li > div > a {
    color: #1e293b !important;
}
html[data-theme="light"] .layout-horizontal-bar .header-topnav .topnav .nav-icon,
html[data-theme="light"] .layout-horizontal-bar .header-topnav .topnav a i {
    color: #475569 !important;
}
html[data-theme="light"] .layout-horizontal-bar .header-topnav .topnav ul.menu > li:hover > div > a,
html[data-theme="light"] .layout-horizontal-bar .header-topnav .topnav ul.menu > li:hover > div > div > a,
html[data-theme="light"] .layout-horizontal-bar .header-topnav .topnav ul.menu > li:hover > div > a i,
html[data-theme="light"] .layout-horizontal-bar .header-topnav .topnav ul.menu > li:hover > div > div > a i {
    color: #e37209 !important;
}
html[data-theme="light"] .layout-horizontal-bar .header-topnav .topnav ul ul,
html[data-theme="light"] .layout-horizontal-bar .header-topnav .topnav ul ul ul,
html[data-theme="light"] .layout-horizontal-bar .header-topnav .topnav ul ul li.has-submenu > ul,
html[data-theme="light"] .layout-horizontal-bar .header-topnav .topnav ul ul li.has-submenu > ul > li,
html[data-theme="light"] .layout-horizontal-bar .header-topnav .topnav li.has-submenu > ul,
html[data-theme="light"] .layout-horizontal-bar .header-topnav .topnav li.has-submenu > ul > li {
    background-color: #ffffff !important;
    background: #ffffff !important;
    color: #1e293b !important;
}
html[data-theme="light"] .layout-horizontal-bar .header-topnav .topnav ul ul,
html[data-theme="light"] .layout-horizontal-bar .header-topnav .topnav ul ul ul,
html[data-theme="light"] .layout-horizontal-bar .header-topnav .topnav li.has-submenu > ul {
    border: 1px solid #cbd5e1 !important;
    box-shadow: 0 10px 28px rgba(15, 23, 42, 0.14) !important;
}
html[data-theme="light"] .layout-horizontal-bar .header-topnav .topnav ul li ul li a,
html[data-theme="light"] .layout-horizontal-bar .header-topnav .topnav ul li ul li a .item-name,
html[data-theme="light"] .layout-horizontal-bar .header-topnav .topnav li.has-submenu > ul > li > a,
html[data-theme="light"] .layout-horizontal-bar .header-topnav .topnav li.has-submenu > ul > li > a .item-name {
    color: #1e293b !important;
    background-color: #ffffff !important;
}
html[data-theme="light"] .layout-horizontal-bar .header-topnav .topnav ul li ul li:hover > a,
html[data-theme="light"] .layout-horizontal-bar .header-topnav .topnav ul li ul li:hover > a .item-name,
html[data-theme="light"] .layout-horizontal-bar .header-topnav .topnav li.has-submenu > ul > li:hover > a,
html[data-theme="light"] .layout-horizontal-bar .header-topnav .topnav li.has-submenu > ul > li:hover > a .item-name {
    color: #e37209 !important;
    background-color: #fff7ed !important;
}
html[data-theme="light"] .layout-horizontal-bar .main-header .dropdown-menu .menu-icon-grid a {
    color: #1e293b !important;
}
html[data-theme="light"] .layout-horizontal-bar .main-header .dropdown-menu .menu-icon-grid a:hover {
    background-color: #fff7ed !important;
    color: #e37209 !important;
}
</style>

<body class="text-left">
    <div class="app-admin-wrap layout-horizontal-bar">
         <div class="main-header" style="background-color:<?php if(isset($design[0]['design1_bg_color'])){echo $design[0]['design1_bg_color'];}else{echo "red";}?>; color:<?php if(isset($design[0]['design1_ft_color'])){echo $design[0]['design1_ft_color'];}else{echo "white";}?>;">
            <div class="logo" style="width:auto; padding:3px 8px; margin:0 8px 0 0; flex-shrink:0; display:flex; align-items:center; border-radius:10px; background:#ffffff; box-shadow:0 2px 8px rgba(0,0,0,0.16); overflow:hidden;">
            <a href="<?php echo base_url();?>index.php/Welcome/home" style="display:flex; align-items:center; height:100%;">
            <img src="<?php echo base_url(); if(isset($company[0]['logo'])){echo $company[0]['logo'];}?>" alt="company logo" style="max-height:46px; width:auto; max-width:145px; object-fit:contain; border-radius:8px;"> </a> </div>
            <div class="menu-toggle">
                <div></div>
                <div></div>
                <div></div>
            </div>
            <?php
            $h_c = isset($company[0]) ? $company[0] : array();
            $h_cname = trim((string)($h_c['full_name'] ?? 'Metalcore Industries'));
            $h_caddr = trim(preg_replace('/\s+/', ' ', (string)($h_c['full_address'] ?? '')));
            $h_cgst  = trim((string)($h_c['gstno'] ?? ''));
            $h_cmob  = trim((string)($h_c['mob1'] ?? ''));
            $h_cmail = trim((string)($h_c['email'] ?? ''));
            $h_copy_txt = $h_cname
                . ($h_caddr ? ("\nAddress: " . $h_caddr) : '')
                . ($h_cgst  ? ("\nGST: " . $h_cgst) : '')
                . ($h_cmob  ? ("\nMob: " . $h_cmob) : '')
                . ($h_cmail ? ("\nEmail: " . $h_cmail) : '');
            ?>
            <style>
                .hdr-pill-clock {
                    display: inline-flex; align-items: center; gap: 5px;
                    padding: 5px 10px; border-radius: 999px; font-size: 11px; font-weight: 700;
                    background: rgba(255,255,255,0.10); border: 1px solid rgba(255,255,255,0.22);
                    color: #f1f5f9; white-space: nowrap;
                }
                .hdr-ico-btn {
                    display: inline-flex; align-items: center; justify-content: center;
                    width: 34px; height: 34px; border-radius: 8px; font-size: 15px; cursor: pointer;
                    background: rgba(255,255,255,0.10); border: 1px solid rgba(255,255,255,0.22);
                    color: #ffffff; transition: all 0.14s ease;
                }
                .hdr-ico-btn:hover { border-color: #e37209; background: rgba(227,114,9,0.22); }
                .hdr-comp-meta { font-size: 10.5px; color: rgba(255,255,255,0.72); line-height: 1.25; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 58vw; }
                .hdr-copy-btn {
                    display: inline-flex; align-items: center; gap: 3px;
                    padding: 2px 7px; border-radius: 5px; font-size: 10px; font-weight: 700; cursor: pointer;
                    background: rgba(227,114,9,0.20); border: 1px solid rgba(227,114,9,0.45); color: #fdba74;
                }
                .hdr-copy-btn:hover { background: #e37209; color: #fff; }
                html[data-theme="light"] .hdr-pill-clock {
                    background: #f1f5f9 !important; border-color: #cbd5e1 !important; color: #1e293b !important;
                }
                html[data-theme="light"] .hdr-ico-btn {
                    background: #f1f5f9 !important; border-color: #cbd5e1 !important; color: #1e293b !important;
                }
                html[data-theme="light"] .hdr-ico-btn:hover {
                    background: #fff7ed !important; border-color: #e37209 !important; color: #e37209 !important;
                }
                html[data-theme="light"] .hdr-comp-meta { color: #475569 !important; }
                html[data-theme="light"] .hdr-copy-btn {
                    background: #fff7ed !important; border-color: #fdba74 !important; color: #c2410c !important;
                }
                html[data-theme="light"] .hdr-copy-btn:hover { background: #e37209 !important; color: #fff !important; }

                /* Responsive Header — Never wrap, overlap, or overflow on smaller screens */
                .layout-horizontal-bar .main-header {
                    display: flex !important;
                    flex-wrap: nowrap !important;
                    align-items: center !important;
                    justify-content: space-between !important;
                    gap: 8px !important;
                    padding: 0 12px !important;
                }
                .layout-horizontal-bar .main-header .header-part-right {
                    flex-shrink: 0 !important;
                    display: flex !important;
                    flex-wrap: nowrap !important;
                    align-items: center !important;
                    gap: 6px !important;
                    margin: 0 !important;
                }
                .hdr-left-brand { flex: 1 1 auto !important; min-width: 0 !important; overflow: hidden !important; }
                @media (min-width: 769px) {
                    .layout-horizontal-bar .main-header .menu-toggle { display: none !important; }
                }
                .hdr-comp-meta { max-width: 100% !important; }
                .hdr-spacer { flex: 0 1 auto !important; min-width: 4px !important; }

                @media (max-width: 1320px) {
                    #hdrLiveClock { display: none !important; }
                    .hdr-comp-meta { font-size: 10px !important; }
                }
                @media (max-width: 992px) {
                    .hdr-comp-meta { display: none !important; }
                    .hdr-left-brand h3 { font-size: 15px !important; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
                }
                @media (max-width: 768px) {
                    .hdr-ico-btn { width: 30px !important; height: 30px !important; font-size: 13px !important; }
                    #hdrNotifBtn { width: 30px !important; height: 30px !important; font-size: 14px !important; }
                    #hdr_theme_label { display: none !important; }
                    .hdr-theme-btn { padding: 0 7px !important; height: 30px !important; }
                    .layout-horizontal-bar .main-header .header-part-right { gap: 4px !important; }
                }
                @media (max-width: 480px) {
                    .hdr-copy-btn { padding: 2px 5px !important; font-size: 10px !important; }
                    .hdr-copy-txt { display: none !important; }
                    .hdr-left-brand h3 { font-size: 13.5px !important; }
                }
            </style>

            <!-- LEFT: Clean Logo + Clickable Company Name (Opens Full Company Details Popup) -->
            <div class="d-flex align-items-center hdr-left-brand">
                <div class="d-none d-sm-flex align-items-center" style="min-width:0; max-width:100%;">
                    <h3 onclick="$('#hdrCompanyModal').modal('show');"
                        title="Click to view full Company Logo, Address, GST, Mobile &amp; Email"
                        style="margin:0; font-size:18px; font-weight:800; line-height:1.15; letter-spacing:0.2px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; cursor:pointer; display:inline-flex; align-items:center; gap:6px;">
                        <?php echo htmlspecialchars($h_cname); ?>
                    </h3>
                </div>
            </div>
            <textarea id="hdrCompanyCopyText" style="position:fixed;left:-9999px;opacity:0;"><?php echo htmlspecialchars($h_copy_txt); ?></textarea>
            <script>
                window.hdrCopyCompanyInfo = function() {
                    var ta = document.getElementById('hdrCompanyCopyText');
                    if (!ta) return;
                    if (navigator.clipboard && navigator.clipboard.writeText) {
                        navigator.clipboard.writeText(ta.value).then(function(){
                            if (typeof fun_message === 'function') fun_message('success', 'Copied!', 'Company details copied for WhatsApp / Email', 'toast-bottom-right');
                            else alert('Copied company details!');
                        });
                    } else {
                        ta.select(); document.execCommand('copy');
                        alert('Copied company details!');
                    }
                };
            </script>
            <!-- CENTER: Intentionally Clean & Empty -->
            <div class="hdr-spacer"></div>

            <!-- RIGHT: Compact Aligned Action Bar -->
            <div class="header-part-right" style="gap:7px; align-items:center;">
                <!-- 1. Global Search (Ctrl+K) -->
                <button type="button" class="hdr-ico-btn" onclick="hdrOpenSearch()" title="Quick Search (Ctrl + K)">🔍</button>

                <!-- 2. Quick Sticky Note -->
                <button type="button" class="hdr-ico-btn" onclick="hdrOpenSticky()" title="Quick Sticky Note (syncs with Tasks & Notes)">📝</button>

                <!-- 2b. Context-Aware AI Factory Co-Pilot Drawer -->
                <button type="button" class="hdr-ico-btn" onclick="erpOpenCopilotDrawer()" title="AI Factory Co-Pilot — इस पेज पर AI से निर्णय पूछें" style="background:rgba(227,114,9,0.18); border-color:rgba(227,114,9,0.5);">🤖</button>

                <!-- 3. My Daily Checklist (DWM) — Icon Only + Badge -->
                <button type="button" id="hdrDwmBtn" class="hdr-ico-btn" onclick="openDwmModal()" title="My Daily Checklist (DWM)" style="position:relative;">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M9 11l3 3L22 4"></path>
                        <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
                    </svg>
                    <span id="hdrDwmBadge" style="display:none; position:absolute; top:-4px; right:-5px; min-width:18px; height:18px; padding:0 4px; border-radius:999px; background:#f59e0b; color:#fff; font-size:10px; font-weight:800; line-height:18px; text-align:center; box-shadow:0 2px 5px rgba(0,0,0,0.25);">0</span>
                </button>

                <!-- 4. Quick + Create Dropdown (Redesigned Icon Button) -->
                <div class="dropdown d-none d-sm-inline-block">
                    <button type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" title="Quick Create (+ New)"
                        style="display:inline-flex; align-items:center; justify-content:center; width:34px; height:34px; border-radius:10px; border:none; background:linear-gradient(135deg,#10b981,#059669); color:#ffffff; cursor:pointer; box-shadow:0 3px 10px rgba(16,185,129,0.35); transition:transform 0.15s ease;">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                    </button>
                    <div class="dropdown-menu dropdown-menu-right" style="min-width:205px; font-size:12.5px;">
                        <a class="dropdown-item" href="javascript:void(0)" onclick="showPage('Po/add')">🛒 New Purchase Order</a>
                        <a class="dropdown-item" href="javascript:void(0)" onclick="showPage('Production/rope_pro_add')">⚙️ New Production Entry</a>
                        <a class="dropdown-item" href="javascript:void(0)" onclick="showPage('Qc/rm_qc_add')">🔬 New RM QC Check</a>
                        <a class="dropdown-item" href="javascript:void(0)" onclick="showPage('Dispatch/add_dispatch')">🧾 New Sale Invoice</a>
                        <a class="dropdown-item" href="javascript:void(0)" onclick="showPage('Gatepass/add')">🚪 New Gate Pass</a>
                        <div class="dropdown-divider"></div>
                        <a class="dropdown-item" href="javascript:void(0)" onclick="showPage('Meeting/list_mom')">📋 New Task / Reminder</a>
                        <a class="dropdown-item" href="javascript:void(0)" onclick="showPage('Iso/shopfloor_5s')">🧹 New 5S / Kaizen</a>
                        <a class="dropdown-item" href="javascript:void(0)" onclick="showPage('Iso/calibration')">📏 Calibration &amp; MSA</a>
                    </div>
                </div>

                <!-- 5. Live In-App Notification Bell (Indigo-Blue Accent) -->
                <div class="dropdown" style="position:relative; margin:0;">
                    <button type="button" id="hdrNotifBtn" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"
                        title="Factory Alerts &amp; Notifications"
                        style="position:relative; background:rgba(99,102,241,0.16); border:1px solid rgba(99,102,241,0.45); color:#6366f1; width:34px; height:34px; border-radius:50%; display:inline-flex; align-items:center; justify-content:center; cursor:pointer;">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                            <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                        </svg>
                        <span id="hdrNotifBadge" style="display:none; position:absolute; top:-4px; right:-5px; min-width:18px; height:18px; padding:0 4px; border-radius:999px; background:#ef4444; color:#fff; font-size:10px; font-weight:800; line-height:18px; text-align:center; box-shadow:0 2px 6px rgba(239,68,68,0.5);">0</span>
                    </button>
                    <div class="dropdown-menu dropdown-menu-right" aria-labelledby="hdrNotifBtn" style="width:360px; padding:0; border-radius:10px; overflow:hidden; background:var(--erp-surface-raised); border:1px solid var(--erp-border-strong); box-shadow:0 16px 40px rgba(0,0,0,0.35);">
                        <div style="padding:7px 11px; background:var(--erp-surface-2); border-bottom:1px solid var(--erp-border); display:flex; align-items:center; justify-content:space-between;">
                            <strong style="font-size:12.5px; color:var(--erp-text-strong);">&#128276; Live Factory Alerts</strong>
                            <button type="button" onclick="pushFactoryDigestNow(this)" style="background:#e37209; color:#fff; border:none; border-radius:5px; padding:2px 7px; font-size:10.5px; font-weight:700; cursor:pointer;" title="Send Today's Factory Digest to Telegram">&#128242; TG Digest</button>
                        </div>
                        <div id="hdrNotifList" style="max-height:360px; overflow-y:auto; padding:3px 0;">
                            <div style="padding:12px; text-align:center; font-size:11.5px; color:var(--erp-text-muted);">Loading alerts...</div>
                        </div>
                        <div style="padding:6px 11px; background:var(--erp-surface-2); border-top:1px solid var(--erp-border); display:flex; justify-content:space-between; font-size:11px;">
                            <a href="javascript:void(0)" onclick="showPage('Plantops/floor_mobile')" style="font-weight:700;">&#128241; Mobile Floor Hub</a>
                            <a href="javascript:void(0)" onclick="refreshHeaderNotifs()" style="font-weight:700;">&#8635; Refresh</a>
                        </div>
                    </div>
                </div>

                <!-- 6. Permanent Per-User Dark / Light Theme Toggle -->
                <?php $hdr_cur_theme = (isset($user_theme) && $user_theme === 'light') ? 'light' : 'dark'; ?>
                <button type="button" id="hdr_theme_toggle_btn" class="hdr-theme-btn" onclick="toggleUserThemeMode();" title="Switch Dark / Light Theme (Saved to your account)">
                    <span id="hdr_theme_icon">
                        <?php if ($hdr_cur_theme === 'light') { ?>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>
                        <?php } else { ?>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="5"></circle><line x1="12" y1="1" x2="12" y2="3"></line><line x1="12" y1="21" x2="12" y2="23"></line><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line><line x1="1" y1="12" x2="3" y2="12"></line><line x1="21" y1="12" x2="23" y2="12"></line><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line></svg>
                        <?php } ?>
                    </span>
                    <span id="hdr_theme_label"><?php echo ($hdr_cur_theme === 'light') ? 'Dark' : 'Light'; ?></span>
                </button>

                <!-- 7. User Avatar Dropdown (Indigo-Cyan Gradient) -->
                <?php
                $u_name = !empty($empData[0]['first_name']) ? trim($empData[0]['first_name'] . ' ' . ($empData[0]['last_name'] ?? '')) : ($this->session->userdata('login_username') ?: 'User');
                $u_init = strtoupper(substr(trim($u_name), 0, 1)) ?: 'U';
                $u_cid  = intval($empData[0]['company_id'] ?? ($this->session->userdata('company_id') ?: 1));
                $u_dp   = '';
                if (!empty($empData[0]['profile_pic'])) {
                    $u_fn = trim((string)$empData[0]['profile_pic']);
                    if (file_exists(FCPATH . "pic/{$u_cid}/employee/dp/{$u_fn}")) $u_dp = base_url("pic/{$u_cid}/employee/dp/{$u_fn}");
                    elseif (file_exists(FCPATH . "pic/employee/dp/{$u_fn}")) $u_dp = base_url("pic/employee/dp/{$u_fn}");
                }
                ?>
                <div class="dropdown" style="position:relative;">
                    <div id="userDropdown" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"
                         title="<?php echo htmlspecialchars($u_name); ?>"
                         style="position:relative; width:35px; height:35px; border-radius:50%; cursor:pointer; display:inline-flex; align-items:center; justify-content:center; border:2px solid #06b6d4; background:linear-gradient(135deg,#4f46e5,#06b6d4); color:#ffffff; font-weight:800; font-size:14px; box-shadow:0 3px 10px rgba(79,70,229,0.35); overflow:visible; transition:transform 0.15s ease;">
                        <?php if ($u_dp !== ''): ?>
                            <img src="<?php echo htmlspecialchars($u_dp); ?>" alt="<?php echo htmlspecialchars($u_init); ?>" style="width:100%; height:100%; border-radius:50%; object-fit:cover; display:block;" onerror="this.outerHTML='<span><?php echo htmlspecialchars($u_init); ?></span>'">
                        <?php else: ?>
                            <span style="line-height:1; letter-spacing:0.5px;"><?php echo htmlspecialchars($u_init); ?></span>
                        <?php endif; ?>
                        <span style="position:absolute; bottom:-1px; right:-1px; width:10px; height:10px; border-radius:50%; background:#22c55e; border:2px solid #1e293b;"></span>
                    </div>
                    <div class="dropdown-menu dropdown-menu-right" aria-labelledby="userDropdown" style="min-width:190px; border-radius:10px; padding:6px 0; box-shadow:0 12px 30px rgba(0,0,0,0.28);">
                        <div style="padding:8px 14px; border-bottom:1px solid var(--erp-border); margin-bottom:4px;">
                            <div style="font-size:13px; font-weight:800; color:var(--erp-text-strong);"><?php echo htmlspecialchars($u_name); ?></div>
                            <div style="font-size:10.5px; color:#22c55e; font-weight:700;">● Online</div>
                        </div>
                        <a class="dropdown-item" href="<?php echo base_url();?>index.php/Welcome/home?Welcome/password_update" style="font-size:12.5px;">🔑 Password Change</a>
                        <a class="dropdown-item" href="<?php echo base_url();?>index.php/Welcome/logout" style="font-size:12.5px; color:#ef4444; font-weight:700;">🚪 Sign out</a>
                    </div>
                </div>

                <script>
                    function toggleUserThemeMode() {
                        var htmlEl = document.documentElement;
                        var cur = htmlEl.getAttribute('data-theme') === 'light' ? 'light' : 'dark';
                        var next = (cur === 'dark') ? 'light' : 'dark';

                        htmlEl.setAttribute('data-theme', next);
                        var cssLink = document.getElementById('gull_theme_css');
                        if (cssLink) {
                            cssLink.href = "<?php echo base_url(); ?>dist-assets/css/themes/" + (next === 'light' ? 'lite-purple.min.css' : 'dark-purple.min.css');
                        }

                        var iconEl = document.getElementById('hdr_theme_icon');
                        var lblEl = document.getElementById('hdr_theme_label');
                        if (next === 'light') {
                            if (iconEl) iconEl.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>';
                            if (lblEl) lblEl.textContent = 'Dark';
                        } else {
                            if (iconEl) iconEl.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="5"></circle><line x1="12" y1="1" x2="12" y2="3"></line><line x1="12" y1="21" x2="12" y2="23"></line><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line><line x1="1" y1="12" x2="3" y2="12"></line><line x1="21" y1="12" x2="23" y2="12"></line><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line></svg>';
                            if (lblEl) lblEl.textContent = 'Light';
                        }

                        if (typeof jQuery !== 'undefined') {
                            jQuery.post("<?php echo base_url() . 'index.php/Welcome/save_user_theme'; ?>", { theme: next }, function(res) {
                                if (typeof fun_message === 'function') {
                                    fun_message('success', 'Theme Saved', (next === 'light' ? 'Light Mode' : 'Dark Mode') + ' saved for your account', 'toast-bottom-right');
                                }
                            });
                        }
                    }
                </script>
                <script>
                (function() {
                    var DWM_BASE = "<?php echo base_url('index.php/Dwm/'); ?>";
                    var dwmState = null;

                    function dwmEsc(s) {
                        return String(s || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
                    }
                    function dwmUpdateBadge(res) {
                        if (!res) return;
                        var p = parseInt(res.pending_cnt, 10) || 0;
                        var t = parseInt(res.total_cnt, 10) || 0;
                        var $b = jQuery('#hdrDwmBadge');
                        if (t === 0) { $b.hide(); return; }
                        if (p > 0) {
                            $b.text(p).css({ background: '#f59e0b', color: '#fff' }).show();
                        } else {
                            $b.html('&#10003;').css({ background: '#16a34a', color: '#fff' }).show();
                        }
                    }
                    function dwmEnsureModal() {
                        if (document.getElementById('dwmChecklistModal')) return;
                        var html = ''
                        + '<div class="modal fade" id="dwmChecklistModal" tabindex="-1" role="dialog" aria-hidden="true">'
                        + '  <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">'
                        + '    <div class="modal-content" style="background:var(--erp-surface); color:var(--erp-text); border:1px solid var(--erp-border-strong); border-radius:12px;">'
                        + '      <div class="modal-header" style="background:var(--erp-surface-2); border-bottom:1px solid var(--erp-border); padding:12px 16px;">'
                        + '        <div>'
                        + '          <h5 class="modal-title" style="font-size:15px; font-weight:800; color:var(--erp-text-strong); margin:0;">&#9745; My Daily Checklist (DWM)</h5>'
                        + '          <div id="dwmTodayMeta" style="font-size:11.5px; color:var(--erp-text-muted); margin-top:2px;">Loading...</div>'
                        + '        </div>'
                        + '        <div style="display:flex; align-items:center; gap:8px;">'
                        + '          <button type="button" id="dwmTabTodayBtn" class="btn btn-sm btn-primary" onclick="dwmSwitchTab(\'today\')">Today</button>'
                        + '          <button type="button" id="dwmTabManageBtn" class="btn btn-sm btn-outline-secondary" onclick="dwmSwitchTab(\'manage\')">Manage Tasks</button>'
                        + '          <button type="button" class="close" data-dismiss="modal" style="color:var(--erp-text); margin-left:4px;">&times;</button>'
                        + '        </div>'
                        + '      </div>'
                        + '      <div class="modal-body" style="padding:14px 16px;">'
                        + '        <div id="dwmTabToday">'
                        + '          <div style="margin-bottom:12px;">'
                        + '            <div style="display:flex; justify-content:space-between; font-size:11.5px; font-weight:700; margin-bottom:4px;">'
                        + '              <span id="dwmProgText">0 / 0 Completed</span>'
                        + '              <span id="dwmProgPct" style="color:#e37209;">0%</span>'
                        + '            </div>'
                        + '            <div style="height:7px; background:var(--erp-surface-2); border-radius:999px; overflow:hidden;">'
                        + '              <div id="dwmProgBar" style="height:100%; width:0%; background:#16a34a; transition:width .25s;"></div>'
                        + '            </div>'
                        + '          </div>'
                        + '          <div id="dwmListBody"><div style="padding:20px; text-align:center; color:var(--erp-text-muted);">Loading checklist...</div></div>'
                        + '        </div>'
                        + '        <div id="dwmTabManage" style="display:none;">'
                        + '          <form id="dwmAddForm" onsubmit="return dwmSaveTask(event);" style="background:var(--erp-surface-2); border:1px solid var(--erp-border); border-radius:10px; padding:10px 12px; margin-bottom:12px;">'
                        + '            <div class="form-row">'
                        + '              <div class="col-md-5 mb-2"><label style="font-size:11px;font-weight:700;margin-bottom:2px;">Task Title *</label><input name="title" id="dwm_f_title" class="form-control form-control-sm" placeholder="e.g. Check wire stock" required></div>'
                        + '              <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;margin-bottom:2px;">Dept</label><input name="dept" id="dwm_f_dept" class="form-control form-control-sm" value="General"></div>'
                        + '              <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;margin-bottom:2px;">Frequency</label>'
                        + '                <select name="frequency" id="dwm_f_freq" class="form-control form-control-sm" onchange="dwmFreqChange()">'
                        + '                  <option value="Daily">Daily</option><option value="Weekly">Weekly</option><option value="Monthly">Monthly</option>'
                        + '                </select>'
                        + '              </div>'
                        + '              <div class="col-md-3 mb-2" id="dwm_f_day_wrap" style="display:none;"><label id="dwm_f_day_lbl" style="font-size:11px;font-weight:700;margin-bottom:2px;">Day</label><select name="due_day" id="dwm_f_day" class="form-control form-control-sm"></select></div>'
                        + '              <div class="col-md-6 mb-2"><label style="font-size:11px;font-weight:700;margin-bottom:2px;">ERP Page Link (Optional)</label><input name="route" id="dwm_f_route" class="form-control form-control-sm" placeholder="e.g. Production/rope_pro_add"></div>'
                        + '              <div class="col-md-6 mb-2 d-flex align-items-end justify-content-end"><button type="submit" class="btn btn-sm btn-primary">+ Add Task</button></div>'
                        + '            </div>'
                        + '          </form>'
                        + '          <div id="dwmManageList" style="max-height:300px; overflow-y:auto;"></div>'
                        + '        </div>'
                        + '      </div>'
                        + '    </div>'
                        + '  </div>'
                        + '</div>';
                        jQuery('body').append(html);
                    }
                    function dwmRenderToday(res) {
                        dwmState = res;
                        dwmUpdateBadge(res);
                        jQuery('#dwmTodayMeta').text((res.today_label || '') + ' • Unchecked Weekly/Monthly tasks auto-carry forward (no duplicates)');
                        var done = parseInt(res.done_cnt, 10) || 0;
                        var tot  = parseInt(res.total_cnt, 10) || 0;
                        var pct  = tot > 0 ? Math.round((done / tot) * 100) : 100;
                        jQuery('#dwmProgText').text(done + ' / ' + tot + ' Completed');
                        jQuery('#dwmProgPct').text(pct + '%');
                        jQuery('#dwmProgBar').css('width', pct + '%');

                        var items = res.items || [];
                        if (!items.length) {
                            jQuery('#dwmListBody').html('<div style="padding:20px;text-align:center;color:var(--erp-green);font-weight:700;">&#10004; No DWM tasks scheduled for today!</div>');
                            return;
                        }
                        var groups = { Daily: [], Weekly: [], Monthly: [] };
                        items.forEach(function(it) { (groups[it.frequency] || groups.Daily).push(it); });
                        var h = '';
                        ['Daily', 'Weekly', 'Monthly'].forEach(function(g) {
                            if (!groups[g].length) return;
                            var badgeCol = g === 'Daily' ? '#e37209' : (g === 'Weekly' ? '#0284c7' : '#7c3aed');
                            h += '<div style="margin-bottom:8px;">';
                            h += '<div style="font-size:10.5px;font-weight:800;text-transform:uppercase;letter-spacing:.4px;color:' + badgeCol + ';margin-bottom:4px;">'
                               + g + ' Tasks (' + groups[g].length + ')</div>';
                            groups[g].forEach(function(it) {
                                var chk = it.is_done ? 'checked' : '';
                                var rowBg = it.is_done ? 'rgba(22,163,74,0.06)' : (it.is_carried ? 'rgba(245,158,11,0.08)' : 'var(--erp-surface-raised)');
                                var txtStyle = it.is_done ? 'text-decoration:line-through; color:var(--erp-text-muted);' : 'color:var(--erp-text-strong); font-weight:600;';
                                h += '<div style="display:flex;align-items:center;justify-content:space-between;gap:8px;padding:4px 8px;margin-bottom:3px;border-radius:6px;border:1px solid var(--erp-border);background:' + rowBg + ';min-height:28px;">';
                                h += '  <label style="display:flex;align-items:center;gap:7px;margin:0;cursor:pointer;flex:1;min-width:0;">';
                                h += '    <input type="checkbox" ' + chk + ' onchange="dwmToggle(' + it.task_id + ',\'' + dwmEsc(it.period_key) + '\',\'' + dwmEsc(it.scheduled_date) + '\',this.checked)" style="width:14px;height:14px;flex-shrink:0;cursor:pointer;accent-color:#16a34a;">';
                                h += '    <span style="font-size:12px;line-height:1.25;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;' + txtStyle + '" title="' + dwmEsc(it.title) + '">' + dwmEsc(it.title) + '</span>';
                                h += '  </label>';
                                h += '  <div style="display:flex;align-items:center;gap:5px;flex-shrink:0;">';
                                if (it.time_slot) h += '<span style="font-size:9.5px;font-weight:700;padding:1px 5px;border-radius:4px;background:var(--erp-surface-2);color:var(--erp-text-muted);">' + dwmEsc(it.time_slot) + '</span>';
                                h += '    <span style="font-size:9.5px;color:var(--erp-text-muted);display:inline-block;">' + dwmEsc(it.dept) + '</span>';
                                if (it.is_done && it.completed_at) h += '<span style="font-size:9.5px;color:#16a34a;font-weight:700;">&#10004; ' + dwmEsc(it.completed_at) + '</span>';
                                if (!it.is_done && it.carry_note) h += '<span style="font-size:9.5px;color:#d97706;font-weight:700;">&#9888; ' + dwmEsc(it.carry_note) + '</span>';
                                if (it.route) {
                                    var rtClean = String(it.route).replace(/^\/+/, '');
                                    var openHref = /^https?:\/\//i.test(rtClean)
                                        ? rtClean
                                        : (/^(Iso\/qms_|Whywhy\/print_|Whywhy\/fishbone_print|Redbin\/print_)/i.test(rtClean)
                                            ? ("<?php echo base_url('index.php/'); ?>" + rtClean)
                                            : ("<?php echo base_url('index.php/Welcome/home?'); ?>" + rtClean));
                                    h += '<a href="' + dwmEsc(openHref) + '" target="_blank" rel="noopener" style="font-size:10.5px;font-weight:700;padding:1px 6px;border-radius:5px;border:1px solid var(--erp-border-strong);color:#e37209;text-decoration:none;white-space:nowrap;">Open &#8599;</a>';
                                }
                                h += '  </div>';
                                h += '</div>';
                            });
                            h += '</div>';
                        });
                        jQuery('#dwmListBody').html(h);
                    }

                    window.refreshDwmBadge = function() {
                        if (typeof jQuery === 'undefined') return;
                        jQuery.getJSON(DWM_BASE + 'summary', function(res) {
                            if (res && res.ok) {
                                dwmState = res;
                                dwmUpdateBadge(res);
                            }
                        });
                    };
                    window.openDwmModal = function() {
                        dwmEnsureModal();
                        dwmSwitchTab('today');
                        jQuery('#dwmChecklistModal').modal('show');
                        jQuery.getJSON(DWM_BASE + 'summary', function(res) {
                            if (res && res.ok) dwmRenderToday(res);
                        });
                    };
                    window.dwmToggle = function(tid, pk, sd, checked) {
                        jQuery.post(DWM_BASE + 'toggle', { task_id: tid, period_key: pk, scheduled_date: sd, checked: checked ? 1 : 0 }, function(res) {
                            if (res && res.ok) dwmRenderToday(res);
                        }, 'json');
                    };
                    window.dwmGo = function(route) {
                        var rtClean = String(route || '').replace(/^\/+/, '');
                        var url = /^https?:\/\//i.test(rtClean)
                            ? rtClean
                            : (/^(Iso\/qms_|Whywhy\/print_|Whywhy\/fishbone_print|Redbin\/print_)/i.test(rtClean)
                                ? ("<?php echo base_url('index.php/'); ?>" + rtClean)
                                : ("<?php echo base_url('index.php/Welcome/home?'); ?>" + rtClean));
                        window.open(url, '_blank', 'noopener');
                    };
                    window.dwmSwitchTab = function(tab) {
                        if (tab === 'manage') {
                            jQuery('#dwmTabToday').hide(); jQuery('#dwmTabManage').show();
                            jQuery('#dwmTabManageBtn').removeClass('btn-outline-secondary').addClass('btn-primary');
                            jQuery('#dwmTabTodayBtn').removeClass('btn-primary').addClass('btn-outline-secondary');
                            dwmLoadManage();
                        } else {
                            jQuery('#dwmTabManage').hide(); jQuery('#dwmTabToday').show();
                            jQuery('#dwmTabTodayBtn').removeClass('btn-outline-secondary').addClass('btn-primary');
                            jQuery('#dwmTabManageBtn').removeClass('btn-primary').addClass('btn-outline-secondary');
                        }
                    };
                    window.dwmFreqChange = function() {
                        var f = jQuery('#dwm_f_freq').val();
                        var $w = jQuery('#dwm_f_day_wrap'), $s = jQuery('#dwm_f_day');
                        if (f === 'Daily') { $w.hide(); return; }
                        $w.show();
                        var opts = '';
                        if (f === 'Weekly') {
                            jQuery('#dwm_f_day_lbl').text('Day of Week');
                            ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'].forEach(function(d, i) {
                                opts += '<option value="' + (i+1) + '"' + (i===5 ? ' selected' : '') + '>' + d + '</option>';
                            });
                        } else {
                            jQuery('#dwm_f_day_lbl').text('Day of Month');
                            for (var i = 1; i <= 28; i++) opts += '<option value="' + i + '">' + i + '</option>';
                        }
                        $s.html(opts);
                    };
                    window.dwmLoadManage = function() {
                        var days = ['','Mon','Tue','Wed','Thu','Fri','Sat','Sun'];
                        jQuery.getJSON(DWM_BASE + 'tasks', function(res) {
                            var list = (res && res.tasks) ? res.tasks : [];
                            var h = '<table class="table table-sm table-bordered mb-0" style="font-size:11.8px;"><thead><tr><th>Task</th><th>Dept</th><th>Schedule</th><th>Action</th></tr></thead><tbody>';
                            list.forEach(function(t) {
                                var sch = t.frequency === 'Daily' ? 'Every Day'
                                    : (t.frequency === 'Weekly' ? ('Weekly (' + (days[parseInt(t.due_day,10)] || 'Sat') + ')')
                                    : ('Monthly (Day ' + t.due_day + ')'));
                                h += '<tr><td><strong>' + dwmEsc(t.title) + '</strong>' + (t.route ? '<br><small style="color:var(--erp-text-muted);">' + dwmEsc(t.route) + '</small>' : '') + '</td>'
                                   + '<td>' + dwmEsc(t.dept) + '</td><td>' + sch + '</td>'
                                   + '<td><button type="button" class="btn btn-xs btn-outline-danger" style="padding:1px 6px;font-size:11px;" onclick="dwmDelTask(' + t.id + ')">Delete</button></td></tr>';
                            });
                            h += '</tbody></table>';
                            jQuery('#dwmManageList').html(h);
                        });
                    };
                    window.dwmSaveTask = function(e) {
                        e.preventDefault();
                        jQuery.post(DWM_BASE + 'save_task', jQuery('#dwmAddForm').serialize(), function(res) {
                            if (res && res.ok) {
                                jQuery('#dwmAddForm')[0].reset();
                                dwmFreqChange();
                                dwmLoadManage();
                                jQuery.getJSON(DWM_BASE + 'summary', function(r) { if (r && r.ok) dwmRenderToday(r); });
                            } else {
                                alert((res && res.message) || 'Could not save task');
                            }
                        }, 'json');
                        return false;
                    };
                    window.dwmDelTask = function(id) {
                        if (!confirm('Remove this task from DWM checklist?')) return;
                        jQuery.post(DWM_BASE + 'delete_task', { id: id }, function() {
                            dwmLoadManage();
                            jQuery.getJSON(DWM_BASE + 'summary', function(r) { if (r && r.ok) dwmRenderToday(r); });
                        }, 'json');
                    };
                    function dwmBootBadge() {
                        if (typeof jQuery !== 'undefined') { refreshDwmBadge(); return; }
                        if (typeof fetch === 'function') {
                            fetch(DWM_BASE + 'summary', { credentials: 'same-origin' })
                                .then(function(r){ return r.json(); })
                                .then(function(res){
                                    if (!res || !res.ok) return;
                                    var b = document.getElementById('hdrDwmBadge');
                                    if (!b) return;
                                    var p = parseInt(res.pending_cnt, 10) || 0;
                                    var t = parseInt(res.total_cnt, 10) || 0;
                                    if (t === 0) { b.style.display = 'none'; return; }
                                    b.style.display = 'inline-block';
                                    if (p > 0) { b.textContent = p; b.style.background = '#f59e0b'; b.style.color = '#fff'; }
                                    else { b.innerHTML = '&#10003;'; b.style.background = '#16a34a'; b.style.color = '#fff'; }
                                }).catch(function(){});
                        }
                    }
                    if (document.readyState === 'complete' || document.readyState === 'interactive') {
                        setTimeout(dwmBootBadge, 300);
                    } else {
                        window.addEventListener('DOMContentLoaded', function() { setTimeout(dwmBootBadge, 300); });
                    }
                    setInterval(function(){ if (typeof refreshDwmBadge === 'function') refreshDwmBadge(); }, 300000);
                })();

                // Global Reusable 5-Why Root Cause Analysis Modal (CAPA / Red Bin / Breakdown)
                (function() {
                    var WW_BASE = "<?php echo base_url('index.php/Whywhy/'); ?>";
                    function wwEnsureModal() {
                        if (document.getElementById('whyWhyModal')) return;
                        var html = ''
                        + '<div class="modal fade" id="whyWhyModal" tabindex="-1" role="dialog" aria-hidden="true">'
                        + '  <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">'
                        + '    <div class="modal-content" style="background:var(--erp-surface); color:var(--erp-text); border:1px solid var(--erp-border-strong); border-radius:12px;">'
                        + '      <div class="modal-header" style="background:var(--erp-surface-2); border-bottom:1px solid var(--erp-border); padding:10px 16px;">'
                        + '        <div>'
                        + '          <h5 class="modal-title" style="font-size:15px; font-weight:800; color:var(--erp-text-strong); margin:0;">🔍 5-Why Root Cause Analysis (MCI-QMS-WWA-01)</h5>'
                        + '          <div id="wwSubMeta" style="font-size:11px; color:var(--erp-text-muted);">Step-by-step Why 1 to Why 5 → Root Cause &amp; Permanent Countermeasure</div>'
                        + '        </div>'
                        + '        <div style="display:flex; align-items:center; gap:6px;">'
                        + '          <button type="button" id="wwAiBtn" class="btn btn-sm btn-warning" style="font-weight:700;" onclick="wwRunAiSuggest()">✨ AI Suggest 5-Why</button>'
                        + '          <a id="wwPrintBtn" href="#" target="_blank" class="btn btn-sm btn-outline-dark" style="display:none;">🖨 Print A4</a>'
                        + '          <button type="button" class="close" data-dismiss="modal" style="color:var(--erp-text);">&times;</button>'
                        + '        </div>'
                        + '      </div>'
                        + '      <form id="whyWhyForm" onsubmit="return saveWhyWhyForm(event);">'
                        + '        <div class="modal-body" style="padding:12px 16px;">'
                        + '          <div id="wwEvidenceBox" style="display:none; background:rgba(2,132,199,0.08); border:1px solid rgba(2,132,199,0.3); border-radius:8px; padding:8px 10px; margin-bottom:10px; font-size:11.5px;"></div>'
                        + '          <input type="hidden" name="source_type" id="ww_st">'
                        + '          <input type="hidden" name="source_id" id="ww_sid">'
                        + '          <div class="form-row">'
                        + '            <div class="col-md-7 mb-2"><label style="font-size:11px;font-weight:700;margin-bottom:2px;">Problem Statement *</label><input name="problem_title" id="ww_prob" class="form-control form-control-sm" required></div>'
                        + '            <div class="col-md-3 mb-2"><label style="font-size:11px;font-weight:700;margin-bottom:2px;">Machine / Item</label><input name="mc_or_item" id="ww_mc" class="form-control form-control-sm"></div>'
                        + '            <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;margin-bottom:2px;">Status</label><select name="status" id="ww_status" class="form-control form-control-sm"><option value="Open">Open</option><option value="Closed">Closed</option></select></div>'
                        + '          </div>'
                        + '          <div class="form-row">'
                        + '            <div class="col-md-6 mb-1"><label style="font-size:11px;font-weight:800;color:#e37209;margin-bottom:1px;">Why 1?</label><input name="why1" id="ww_w1" class="form-control form-control-sm" placeholder="First reason why problem happened..."></div>'
                        + '            <div class="col-md-6 mb-1"><label style="font-size:11px;font-weight:800;color:#e37209;margin-bottom:1px;">Why 2?</label><input name="why2" id="ww_w2" class="form-control form-control-sm" placeholder="Why did Why 1 happen?"></div>'
                        + '            <div class="col-md-6 mb-1"><label style="font-size:11px;font-weight:800;color:#e37209;margin-bottom:1px;">Why 3?</label><input name="why3" id="ww_w3" class="form-control form-control-sm" placeholder="Why did Why 2 happen?"></div>'
                        + '            <div class="col-md-6 mb-1"><label style="font-size:11px;font-weight:800;color:#e37209;margin-bottom:1px;">Why 4?</label><input name="why4" id="ww_w4" class="form-control form-control-sm" placeholder="Why did Why 3 happen?"></div>'
                        + '            <div class="col-md-12 mb-2"><label style="font-size:11px;font-weight:800;color:#e37209;margin-bottom:1px;">Why 5? (Deepest Cause)</label><input name="why5" id="ww_w5" class="form-control form-control-sm" placeholder="Why did Why 4 happen?"></div>'
                        + '          </div>'
                        + '          <div class="form-row">'
                        + '            <div class="col-md-6 mb-2"><label style="font-size:11px;font-weight:800;color:#16a34a;margin-bottom:2px;">Verified Root Cause</label><textarea name="root_cause" id="ww_rc" rows="2" class="form-control form-control-sm" placeholder="Auto-filled from last Why if left blank"></textarea></div>'
                        + '            <div class="col-md-6 mb-2"><label style="font-size:11px;font-weight:800;color:#0284c7;margin-bottom:2px;">Permanent Countermeasure / Action</label><textarea name="countermeasure" id="ww_cm" rows="2" class="form-control form-control-sm" placeholder="Action to prevent recurrence..."></textarea></div>'
                        + '            <div class="col-md-4 mb-1"><label style="font-size:11px;font-weight:700;margin-bottom:2px;">Responsibility</label><input name="responsibility" id="ww_resp" class="form-control form-control-sm"></div>'
                        + '            <div class="col-md-4 mb-1"><label style="font-size:11px;font-weight:700;margin-bottom:2px;">Target Date</label><input type="date" name="target_date" id="ww_td" class="form-control form-control-sm"></div>'
                        + '            <div class="col-md-4 mb-1"><label style="font-size:11px;font-weight:700;margin-bottom:2px;">Analysis Date</label><input type="date" name="entry_date" id="ww_dt" class="form-control form-control-sm"></div>'
                        + '          </div>'
                        + '        </div>'
                        + '        <div class="modal-footer" style="padding:8px 16px; border-top:1px solid var(--erp-border);">'
                        + '          <span id="wwMsg" style="margin-right:auto; font-size:11.5px; font-weight:700; color:#16a34a;"></span>'
                        + '          <button type="button" class="btn btn-sm btn-outline-secondary" data-dismiss="modal">Close</button>'
                        + '          <button type="submit" class="btn btn-sm btn-primary">💾 Save 5-Why</button>'
                        + '        </div>'
                        + '      </form>'
                        + '    </div>'
                        + '  </div>'
                        + '</div>';
                        jQuery('body').append(html);
                    }
                    window.openWhyWhyModal = function(st, sid, title, mc) {
                        wwEnsureModal();
                        jQuery('#wwMsg').text('');
                        jQuery('#wwEvidenceBox').hide().html('');
                        jQuery('#ww_st').val(st || 'general');
                        jQuery('#ww_sid').val(sid || 0);
                        jQuery('#wwPrintBtn').attr('href', WW_BASE + 'print_sheet/' + encodeURIComponent(st || 'general') + '/' + encodeURIComponent(sid || 0)).show();
                        jQuery('#whyWhyModal').modal('show');
                        jQuery.getJSON(WW_BASE + 'get?source_type=' + encodeURIComponent(st || 'general') + '&source_id=' + encodeURIComponent(sid || 0) + '&title=' + encodeURIComponent(title || '') + '&mc=' + encodeURIComponent(mc || ''), function(res) {
                            if (!res || !res.ok || !res.data) return;
                            var d = res.data;
                            jQuery('#ww_prob').val(d.problem_title || title || '');
                            jQuery('#ww_mc').val(d.mc_or_item || mc || '');
                            jQuery('#ww_status').val(d.status || 'Open');
                            jQuery('#ww_w1').val(d.why1 || '');
                            jQuery('#ww_w2').val(d.why2 || '');
                            jQuery('#ww_w3').val(d.why3 || '');
                            jQuery('#ww_w4').val(d.why4 || '');
                            jQuery('#ww_w5').val(d.why5 || '');
                            jQuery('#ww_rc').val(d.root_cause || '');
                            jQuery('#ww_cm').val(d.countermeasure || '');
                            jQuery('#ww_resp').val(d.responsibility || '');
                            jQuery('#ww_td').val(d.target_date || '');
                            jQuery('#ww_dt').val(d.entry_date || '<?php echo date("Y-m-d"); ?>');
                        });
                    };
                    window.wwRunAiSuggest = function() {
                        var $btn = jQuery('#wwAiBtn');
                        $btn.prop('disabled', true).text('⏳ Analyzing ERP...');
                        jQuery('#wwMsg').text('');
                        jQuery.post(WW_BASE + 'ai_suggest', {
                            source_type: jQuery('#ww_st').val(),
                            source_id: jQuery('#ww_sid').val(),
                            problem_title: jQuery('#ww_prob').val(),
                            mc_or_item: jQuery('#ww_mc').val()
                        }, function(res) {
                            $btn.prop('disabled', false).text('✨ AI Suggest 5-Why');
                            if (!res || !res.ok) {
                                alert((res && res.message) || 'Could not analyze');
                                return;
                            }
                            var evs = res.evidence || [];
                            if (evs.length) {
                                var eh = '<div style="font-weight:800; color:#0284c7; margin-bottom:3px;">🔎 ERP Live Evidence Found (' + (res.mode === 'ai_llm' ? 'AI + ERP Data' : 'Smart ERP Engine') + '):</div><ul style="margin:0; padding-left:16px;">';
                                evs.forEach(function(b){ eh += '<li>' + jQuery('<div>').text(b).html() + '</li>'; });
                                eh += '</ul>';
                                jQuery('#wwEvidenceBox').html(eh).show();
                            }
                            var d = res.draft || {};
                            if (d.why1) jQuery('#ww_w1').val(d.why1);
                            if (d.why2) jQuery('#ww_w2').val(d.why2);
                            if (d.why3) jQuery('#ww_w3').val(d.why3);
                            if (d.why4) jQuery('#ww_w4').val(d.why4);
                            if (d.why5) jQuery('#ww_w5').val(d.why5);
                            if (d.root_cause) jQuery('#ww_rc').val(d.root_cause);
                            if (d.countermeasure) jQuery('#ww_cm').val(d.countermeasure);
                            jQuery('#wwMsg').text('✨ 5-Why drafted! Review & click Save.');
                        }, 'json').fail(function() {
                            $btn.prop('disabled', false).text('✨ AI Suggest 5-Why');
                            alert('Network error while analyzing ERP data.');
                        });
                    };
                    window.saveWhyWhyForm = function(e) {
                        e.preventDefault();
                        jQuery.post(WW_BASE + 'save', jQuery('#whyWhyForm').serialize(), function(res) {
                            if (res && res.ok) {
                                jQuery('#wwMsg').text('✔ ' + (res.message || 'Saved!'));
                                if (res.print_url) jQuery('#wwPrintBtn').attr('href', res.print_url).show();
                            } else {
                                alert((res && res.message) || 'Could not save');
                            }
                        }, 'json');
                        return false;
                    };
                })();
                </script>
                <script>
                var _hdrNotifBusy = false;
                var _hdrNotifPostTimer = null;
                function refreshHeaderNotifs() {
                    if (typeof jQuery === 'undefined' || _hdrNotifBusy) return;
                    _hdrNotifBusy = true;
                    jQuery.getJSON("<?php echo base_url('index.php/Welcome/notifications_json'); ?>?_t=" + Date.now(), function(res) {
                        _hdrNotifBusy = false;
                        if (!res) return;
                        var cnt = parseInt(res.total_count, 10) || 0;
                        var $b = jQuery('#hdrNotifBadge');
                        if (cnt > 0) $b.text(cnt > 99 ? '99+' : cnt).show(); else $b.hide();
                        var items = res.items || [];
                        if (!items.length) {
                            jQuery('#hdrNotifList').html('<div style="padding:18px;text-align:center;font-size:12px;color:var(--erp-green);font-weight:700;">&#10004; All clear! No pending alerts.</div>');
                            return;
                        }
                        var html = '';
                        for (var i = 0; i < items.length; i++) {
                            var it = items[i];
                            html += '<a href="javascript:void(0)" onclick="showPage(\'' + String(it.route).replace(/'/g, '') + '\')" style="display:flex;align-items:center;gap:7px;padding:5px 10px;border-bottom:1px solid var(--erp-border-soft);text-decoration:none;line-height:1.2;">'
                                  + '<span style="font-size:13.5px;flex-shrink:0;">' + (it.icon || '&#128276;') + '</span>'
                                  + '<div style="flex:1;min-width:0;"><div style="font-size:11.5px;font-weight:700;color:var(--erp-text-strong);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">' + jQuery('<div>').text(it.title || '').html() + '</div>'
                                  + '<div style="font-size:10px;color:var(--erp-text-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">' + jQuery('<div>').text(it.sub || '').html() + '</div></div>'
                                  + '</a>';
                        }
                        jQuery('#hdrNotifList').html(html);
                    }).fail(function() {
                        _hdrNotifBusy = false;
                    });
                }
                function pushFactoryDigestNow(btn) {
                    var $btn = jQuery(btn);
                    $btn.prop('disabled', true).text('Sending...');
                    jQuery.post("<?php echo base_url('index.php/Ai_telegram/send_digest_now'); ?>", {}, function(res) {
                        $btn.prop('disabled', false).html('&#128242; TG Digest');
                        if (res && res.ok) {
                            if (typeof fun_message === 'function') fun_message('success', 'Factory Digest Sent', 'Telegram chats notified: ' + (res.telegram_sent || 0), 'toast-bottom-right');
                            else alert('Factory Digest sent! Telegram recipients: ' + (res.telegram_sent || 0));
                        } else {
                            alert('Could not send digest: ' + (res ? (res.error || 'Check Telegram settings') : 'Error'));
                        }
                    }, 'json').fail(function() {
                        $btn.prop('disabled', false).html('&#128242; TG Digest');
                    });
                }
                (function() {
                    function wireLiveNotifTriggers() {
                        if (typeof jQuery === 'undefined') return;
                        var btn = document.getElementById('hdrNotifBtn');
                        if (btn && !btn._notifBound) {
                            btn._notifBound = true;
                            btn.addEventListener('click', function() { refreshHeaderNotifs(); });
                        }
                        // Refresh alerts & DWM immediately after any AJAX POST save in the same tab
                        if (!window._hdrNotifAjaxBound) {
                            window._hdrNotifAjaxBound = true;
                            jQuery(document).ajaxComplete(function(evt, xhr, settings) {
                                var m = String((settings && settings.type) || 'GET').toUpperCase();
                                var u = String((settings && settings.url) || '');
                                if (m !== 'POST') return;
                                if (/Page\/pagename|notifications_json|Ownerai\/page_context|Ownerai\/ask_page_ai|Dwm\/|quick_sticky|poll_now|bots_list/i.test(u)) return;
                                if (_hdrNotifPostTimer) clearTimeout(_hdrNotifPostTimer);
                                _hdrNotifPostTimer = setTimeout(function() {
                                    refreshHeaderNotifs();
                                    if (window.refreshDwmBadge) window.refreshDwmBadge();
                                }, 450);
                            });
                        }
                        window.addEventListener('popstate', function() {
                            refreshHeaderNotifs();
                            if (window.refreshDwmBadge) window.refreshDwmBadge();
                        });
                    }
                    function bootNotifs() {
                        if (typeof jQuery !== 'undefined') {
                            wireLiveNotifTriggers();
                            refreshHeaderNotifs();
                        } else if (typeof fetch === 'function') {
                            fetch("<?php echo base_url('index.php/Welcome/notifications_json'); ?>?_t=" + Date.now(), { credentials: 'same-origin' })
                                .then(function(r){ return r.json(); })
                                .then(function(res){
                                    if (!res) return;
                                    var b = document.getElementById('hdrNotifBadge');
                                    var cnt = parseInt(res.total_count, 10) || 0;
                                    if (b) {
                                        if (cnt > 0) { b.textContent = cnt > 99 ? '99+' : String(cnt); b.style.display = 'inline-block'; }
                                        else { b.style.display = 'none'; }
                                    }
                                }).catch(function(){});
                        }
                    }
                    if (document.readyState === 'complete') {
                        setTimeout(bootNotifs, 400);
                    } else {
                        window.addEventListener('load', function() {
                            setTimeout(bootNotifs, 400);
                            setInterval(refreshHeaderNotifs, 60000);
                        });
                    }
                })();
                </script>
            </div>
        </div>
        <!-- header top menu end-->
        <div class="horizontal-bar-wrap">
            <div class="header-topnav">
                <div class="container-fluid">
                    <div class="topnav rtl-ps-none" id="" data-perfect-scrollbar="" data-suppress-scroll-x="true">
                        <ul class="menu">
    
                        <?php
                        $menu_list = $this->Company->get_all_main_menu();
                        
                        foreach ($menu_list as $m):
                            if (!empty($m['is_direct_link']) && $m['is_direct_link'] === 'Yes' && !empty($m['link'])):
                                $direct_target = trim((string)$m['link']);
                                $is_abs_url = (stripos($direct_target, 'http://') === 0 || stripos($direct_target, 'https://') === 0);
                            ?>
                                <li>
                                    <div>
                                        <div>
                                            <?php if ($is_abs_url): ?>
                                                <a href="<?= htmlspecialchars($direct_target, ENT_QUOTES, 'UTF-8'); ?>">
                                                    <i class="nav-icon mr-2 <?= $m['icon']; ?>"></i>
                                                    <?= $m['name']; ?>
                                                </a>
                                            <?php else: ?>
                                                <a href="javascript:void(0)" onclick="showPage('<?= htmlspecialchars($direct_target, ENT_QUOTES, 'UTF-8'); ?>')">
                                                    <i class="nav-icon mr-2 <?= $m['icon']; ?>"></i>
                                                    <?= $m['name']; ?>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </li>
                            <?php
                                continue;
                            endif;
                            ?>
                                <li class="<?= (strtolower(trim($m['name'])) === 'setting') ? 'menu-right-setting' : ''; ?>">
                                    <div>
                                        <div>
                                            <label class="toggle" for="drop-<?= $m['id']; ?>">
                                                <?= $m['name']; ?>
                                            </label>

                                            <a href="#">
                                                <i class="nav-icon mr-2 <?= $m['icon']; ?>"></i>
                                                <?= $m['name']; ?>
                                            </a>

                                            <input id="drop-<?= $m['id']; ?>" type="checkbox" />

                                            <ul>
                                                <?php
                                                $sub_menu_list = $this->Company->get_all_sub_menu_from_main_id($m['id']);
                                                
                                                foreach ($sub_menu_list as $n):
                                                    $child_menu_list = ($m['id'] == 12) ? $this->Company->get_all_sub_menu2_from_sub_id($m['id'], $n['id']) : [];
                                                    $has_children = !empty($child_menu_list);
                                                    
                                                    if ($has_children):
                                                ?>
                                                        <li class="nav-item menu-toggle has-submenu">
                                                            <a href="#">
                                                                <span class="item-name"><?= $n['name']; ?></span>
                                                            </a>
                                                            <ul>
                                                                <?php foreach ($child_menu_list as $c): ?>
                                                                    <?php if ($c['is_direct_link'] === 'Yes'): ?>
                                                                        <li class="nav-item">
                                                                            <a href="<?= base_url($c['link']); ?>" target="_blank" rel="noopener">
                                                                                <span class="item-name"><?= $c['name']; ?></span>
                                                                            </a>
                                                                        </li>
                                                                    <?php else: ?>
                                                                        <li class="nav-item menu-toggle">
                                                                            <a href="#" onclick="showPage(this.id)" id="<?= $c['id_name']; ?>">
                                                                                <span class="item-name"><?= $c['name']; ?></span>
                                                                            </a>
                                                                        </li>
                                                                    <?php endif; ?>
                                                                <?php endforeach; ?>
                                                            </ul>
                                                        </li>
                                                <?php else: ?>
                                                    <?php if ($n['is_direct_link'] === 'Yes'): ?>
                                                        <li class="nav-item">
                                                            <a href="<?= base_url($n['link']); ?>" target="_blank" rel="noopener">
                                                                <span class="item-name"><?= $n['name']; ?></span>
                                                            </a>
                                                        </li>
                                                    <?php else: ?>
                                                        <li class="nav-item menu-toggle">
                                                            <a href="#" onclick="showPage(this.id)" id="<?= $n['id_name']; ?>">
                                                                <span class="item-name"><?= $n['name']; ?></span>
                                                            </a>
                                                        </li>
                                                    <?php endif; ?>
                                                <?php
                                                    endif;
                                                endforeach;
                                                ?>
                                            </ul>
                                        </div>
                                    </div>
                                </li>
                            <?php endforeach; /*?>

                        

                        <li>
                            <div>
                                <div>
                                    <label class="toggle" for="drop-2">Traning</label><a href="#"><i class="nav-icon mr-2 i-Bar-Chart-5"></i>Traning</a>
                                    <input id="drop-2" type="checkbox" />
                                    <ul>
                                        <li class="nav-item"><a href="#" title="charts"><i class="nav-icon mr-2 i-Bar-Chart-2"></i><span class="item-name">Entry</span></a></li>
                                        <li class="nav-item"><a href="#"><i class="nav-icon mr-2 i-File-Clipboard-Text--Image"></i><span class="item-name">Reports</span></a></li>
                                        
                                    </ul>
                                </div>
                            </div>
                        </li>

                         <li>
                            <div>
                                <div>
                                    <label class="toggle" for="drop-2">Reports</label><a href="#"><i class="nav-icon mr-2 i-Windows-2"></i> Reports</a>
                                    <input id="drop-2" type="checkbox" />
                                    <ul>
                                        <li class="nav-item"><a href="#" title="charts"><i class="nav-icon mr-2 i-Receipt-4"></i><span class="item-name">Absent</span></a></li>
                                        <li class="nav-item"><a href="#"><i class="nav-icon mr-2 i-Receipt-4"></i><span class="item-name">Late</span></a></li>
                                        <li><a href="#"><i class="nav-icon mr-2 i-Receipt-4"></i>Missing Punch</a></li>
                                        <li><a href="#"><i class="nav-icon mr-2 i-Receipt-4"></i>Leave</a></li>
                                        <li><a href="#"><i class="nav-icon mr-2 i-Receipt-4"></i>GatePass</a></li>
                                    </ul>
                                </div>
                            </div>
                        </li>
                        */?>

                        
                            
                           
                            <!--end-doc  -->
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

<!-- ================= COMPANY DETAILS POPUP MODAL ================= -->
<div class="modal fade" id="hdrCompanyModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-md" role="document" style="margin-top:10vh;">
        <div class="modal-content" style="background:var(--erp-surface-raised); color:var(--erp-text); border:1px solid var(--erp-border-strong); border-top:4px solid #e37209; border-radius:12px;">
            <div class="modal-header py-2" style="border-bottom:1px solid var(--erp-border);">
                <h6 class="modal-title font-weight-bold" style="color:var(--erp-text-strong);">🏢 Company Profile</h6>
                <button type="button" class="close" data-dismiss="modal" style="color:var(--erp-text-strong);">&times;</button>
            </div>
            <div class="modal-body p-3">
                <div class="text-center mb-3">
                    <?php if (!empty($h_c['logo'])): ?>
                        <div style="display:inline-flex; padding:12px 22px; border-radius:12px; background:#ffffff; box-shadow:0 4px 16px rgba(0,0,0,0.14); margin-bottom:12px;">
                            <img src="<?php echo base_url($h_c['logo']); ?>" alt="<?php echo htmlspecialchars($h_cname); ?>" style="max-height:115px; max-width:300px; width:auto; height:auto; object-fit:contain;">
                        </div>
                    <?php endif; ?>
                    <h4 style="margin:0; font-weight:800; color:var(--erp-text-strong);"><?php echo htmlspecialchars($h_cname); ?></h4>
                </div>
                <table class="table table-sm table-bordered mb-0" style="font-size:12.5px;">
                    <tbody>
                        <?php if ($h_caddr): ?><tr><th style="width:110px;">Address</th><td><?php echo nl2br(htmlspecialchars((string)($h_c['full_address'] ?? ''))); ?></td></tr><?php endif; ?>
                        <?php if ($h_cgst): ?><tr><th>GST No.</th><td><strong style="color:#e37209;"><?php echo htmlspecialchars($h_cgst); ?></strong></td></tr><?php endif; ?>
                        <?php if (!empty($h_c['state'])): ?><tr><th>State</th><td><?php echo htmlspecialchars($h_c['state'] . (!empty($h_c['state_code']) ? (' (' . $h_c['state_code'] . ')') : '')); ?></td></tr><?php endif; ?>
                        <?php if ($h_cmob): ?><tr><th>Mobile</th><td><a href="tel:<?php echo htmlspecialchars($h_cmob); ?>"><?php echo htmlspecialchars($h_cmob); ?></a></td></tr><?php endif; ?>
                        <?php if ($h_cmail): ?><tr><th>Email</th><td><a href="mailto:<?php echo htmlspecialchars($h_cmail); ?>"><?php echo htmlspecialchars($h_cmail); ?></a></td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="modal-footer py-2" style="border-top:1px solid var(--erp-border);">
                <button type="button" class="btn btn-sm font-weight-bold" style="background:#e37209; color:#fff;" onclick="hdrCopyCompanyInfo()">📋 Copy Details</button>
                <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- ================= GLOBAL QUICK SEARCH (CTRL+K) MODAL ================= -->
<div class="modal fade" id="hdrSearchModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document" style="margin-top:8vh;">
        <div class="modal-content" style="background:var(--erp-surface-raised); color:var(--erp-text); border:1px solid var(--erp-border-strong); border-top:4px solid #e37209; border-radius:12px;">
            <div class="modal-body p-3">
                <div class="d-flex align-items-center" style="gap:8px; border-bottom:1px solid var(--erp-border); padding-bottom:10px;">
                    <span style="font-size:18px;">🔍</span>
                    <input type="text" id="hdrSearchInp" class="form-control form-control-sm" placeholder="Type page, customer, supplier, PO#, invoice#, or emp code..." autocomplete="off" style="font-size:14px; border:none; box-shadow:none; background:transparent; color:var(--erp-text-strong);">
                    <button type="button" class="close" data-dismiss="modal" style="color:var(--erp-text-strong);">&times;</button>
                </div>
                <div id="hdrSearchRes" style="max-height:360px; overflow-y:auto; margin-top:10px; font-size:12.5px;">
                    <div style="color:var(--erp-text-muted); padding:10px;">Try typing: <b>EMP1003</b>, <b>ISO</b>, <b>PO</b>, <b>Balance</b>, or any Customer / Supplier name...</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ================= GLOBAL MINI STICKY NOTE MODAL (Persistent Single Note + Rich Format) ================= -->
<div class="modal fade" id="hdrStickyModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document" style="margin-top:10vh; max-width:390px;">
        <div class="modal-content" id="hdrStickyCard" style="background:#fef08a; color:#1e293b; border:2px solid #eab308; border-radius:10px; box-shadow:0 18px 42px rgba(0,0,0,0.35);">
            <div class="modal-header py-2 px-3" style="border-bottom:1px dashed rgba(15,23,42,0.22); align-items:center;">
                <h6 class="modal-title font-weight-bold mb-0" style="color:#0f172a;">📝 Quick Note</h6>
                <div class="d-flex align-items-center" style="gap:5px;">
                    <button type="button" onmousedown="event.preventDefault();document.execCommand('bold',false,null);hdrScheduleStickySave();" title="Bold" style="width:26px;height:24px;border:1px solid rgba(15,23,42,0.3);border-radius:4px;background:rgba(255,255,255,0.7);color:#0f172a;font-weight:900;font-size:12px;cursor:pointer;">B</button>
                    <button type="button" onmousedown="event.preventDefault();document.execCommand('strikeThrough',false,null);hdrScheduleStickySave();" title="Strikethrough (Mark Done / Cut text)" style="width:26px;height:24px;border:1px solid rgba(15,23,42,0.3);border-radius:4px;background:rgba(255,255,255,0.7);color:#0f172a;font-weight:800;font-size:12px;text-decoration:line-through;cursor:pointer;">S</button>
                    <button type="button" onmousedown="event.preventDefault();document.execCommand('insertUnorderedList',false,null);hdrScheduleStickySave();" title="Bullet List" style="width:26px;height:24px;border:1px solid rgba(15,23,42,0.3);border-radius:4px;background:rgba(255,255,255,0.7);color:#0f172a;font-weight:800;font-size:13px;cursor:pointer;">•</button>
                    <button type="button" class="close ml-1" data-dismiss="modal" style="color:#0f172a; padding:0; margin:0;">&times;</button>
                </div>
            </div>
            <form id="hdrStickyForm" onsubmit="return hdrSaveSticky(event);">
                <div class="modal-body p-2">
                    <div id="hdrStickyEditor" contenteditable="true" oninput="hdrScheduleStickySave()" onblur="hdrSaveStickyNow()"
                         style="min-height:190px; max-height:340px; overflow-y:auto; padding:10px 12px; border-radius:7px; background:rgba(255,255,255,0.68); color:#0f172a; border:1px solid #eab308; font-size:13px; line-height:1.5; outline:none;"
                         data-placeholder="Write notes... Auto-saves as you type!"></div>
                    <div class="d-flex justify-content-between align-items-center mt-2">
                        <select name="color" id="hdrStickyColor" onchange="hdrApplyStickyColor(this.value);hdrScheduleStickySave();" class="form-control form-control-sm" style="width:110px; background:rgba(255,255,255,0.75); color:#0f172a; border:1px solid rgba(15,23,42,0.25);">
                            <option value="yellow">Yellow</option><option value="green">Green</option><option value="blue">Blue</option><option value="orange">Orange</option><option value="pink">Pink</option>
                        </select>
                        <small id="hdrStickyStatus" style="font-size:10.5px; font-weight:700; color:rgba(15,23,42,0.65);"></small>
                        <button type="submit" class="btn btn-sm font-weight-bold" style="background:#15803d !important; color:#ffffff !important; border:none !important; border-radius:6px; padding:5px 14px; box-shadow:0 2px 6px rgba(21,128,61,0.35);">💾 Save Note</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
<style>
    #hdrStickyEditor:empty::before { content: attr(data-placeholder); color: rgba(15,23,42,0.45); pointer-events: none; }

    /* Distinct ISO / QMS Printable Report Link Buttons (Light + Dark theme aware) */
    .iso-link-btn {
        display: inline-flex !important;
        align-items: center !important;
        gap: 5px !important;
        padding: 6px 12px !important;
        border-radius: 6px !important;
        font-size: 11.5px !important;
        font-weight: 700 !important;
        text-decoration: none !important;
        cursor: pointer !important;
        background: #eef2ff !important;
        color: #3730a3 !important;
        border: 1px dashed #6366f1 !important;
        transition: all 0.15s ease !important;
        white-space: nowrap !important;
        line-height: 1.25 !important;
    }
    .iso-link-btn:hover {
        background: #e0e7ff !important;
        border-style: solid !important;
        border-color: #4f46e5 !important;
        color: #312e81 !important;
        transform: translateY(-1px);
    }
    .iso-link-btn::after {
        content: "↗";
        font-size: 10px;
        opacity: 0.78;
        margin-left: 2px;
    }
    html[data-theme="dark"] .iso-link-btn {
        background: rgba(99, 102, 241, 0.16) !important;
        color: #c7d2fe !important;
        border: 1px dashed rgba(129, 140, 248, 0.75) !important;
    }
    html[data-theme="dark"] .iso-link-btn:hover {
        background: rgba(99, 102, 241, 0.30) !important;
        border-style: solid !important;
        color: #e0e7ff !important;
    }
</style>

<script>
(function(){

    // Ctrl+K Global Search Shortcut & Handler
    window.hdrOpenSearch = function() {
        if (typeof jQuery !== 'undefined') {
            jQuery('#hdrSearchModal').modal('show');
            setTimeout(function(){ var i = document.getElementById('hdrSearchInp'); if(i) i.focus(); }, 250);
        }
    };
    document.addEventListener('keydown', function(e) {
        if ((e.ctrlKey || e.metaKey) && (e.key === 'k' || e.key === 'K')) {
            e.preventDefault();
            window.hdrOpenSearch();
        }
    });

    var hsTimer = null;
    var hsInp = document.getElementById('hdrSearchInp');
    if (hsInp) {
        hsInp.addEventListener('input', function() {
            var q = hsInp.value.trim();
            clearTimeout(hsTimer);
            var box = document.getElementById('hdrSearchRes');
            if (q.length < 2) {
                box.innerHTML = '<div style="color:var(--erp-text-muted); padding:10px;">Type at least 2 characters...</div>';
                return;
            }
            hsTimer = setTimeout(function() {
                var html = '';
                // Also match visible top-nav menu links instantly!
                var ql = q.toLowerCase();
                var mHits = 0;
                document.querySelectorAll('.topnav a[id]').forEach(function(a) {
                    if (mHits >= 6) return;
                    var nm = (a.textContent || '').trim();
                    var rt = a.getAttribute('id') || '';
                    if (nm && rt && (nm.toLowerCase().indexOf(ql) !== -1 || rt.toLowerCase().indexOf(ql) !== -1)) {
                        mHits++;
                        html += '<a href="javascript:void(0)" onclick="$(\'#hdrSearchModal\').modal(\'hide\');showPage(\'' + rt + '\');" style="display:flex;justify-content:space-between;padding:7px 10px;border-radius:6px;text-decoration:none;color:var(--erp-text-strong);border-bottom:1px solid var(--erp-border);"><span>🧭 <b>' + nm + '</b></span><small style="color:var(--erp-text-muted);">Menu</small></a>';
                    }
                });
                jQuery.getJSON('<?php echo base_url('index.php/Welcome/quick_search'); ?>', { q: q }, function(r) {
                    if (r && r.ok && r.results && r.results.length) {
                        r.results.forEach(function(it) {
                            html += '<a href="<?php echo base_url('index.php/Welcome/home?'); ?>' + it.route + '" style="display:flex;justify-content:space-between;padding:7px 10px;border-radius:6px;text-decoration:none;color:var(--erp-text-strong);border-bottom:1px solid var(--erp-border);"><span>' + it.icon + ' <b>' + it.label + '</b> <small style="color:var(--erp-text-muted);">(' + it.sub + ')</small></span><small style="color:#e37209;font-weight:700;">' + it.type + '</small></a>';
                        });
                    }
                    box.innerHTML = html || '<div style="color:var(--erp-text-muted); padding:12px; text-align:center;">No matching records or pages found.</div>';
                });
            }, 180);
        });
    }

    // 4. Persistent Single Quick Note (Load on open + Save + Rich Bold / Strikethrough)
    var stickyColors = {
        yellow: ['#fef08a', '#eab308'],
        green:  ['#bbf7d0', '#22c55e'],
        blue:   ['#bae6fd', '#0284c7'],
        orange: ['#fed7aa', '#ea580c'],
        pink:   ['#fbcfe8', '#db2777']
    };
    window.hdrApplyStickyColor = function(c) {
        var pair = stickyColors[c] || stickyColors.yellow;
        var card = document.getElementById('hdrStickyCard');
        if (card) { card.style.background = pair[0]; card.style.borderColor = pair[1]; }
    };
    window.hdrOpenSticky = function() {
        jQuery('#hdrStickyModal').modal('show');
        var ed = document.getElementById('hdrStickyEditor');
        var st = document.getElementById('hdrStickyStatus');
        if (st) st.textContent = 'Loading...';
        jQuery.getJSON('<?php echo base_url('index.php/Welcome/quick_sticky_get'); ?>?t=' + Date.now(), function(r) {
            if (r && r.ok && r.note) {
                if (ed) ed.innerHTML = r.note.content || '';
                var sel = document.getElementById('hdrStickyColor');
                if (sel && r.note.color) { sel.value = r.note.color; window.hdrApplyStickyColor(r.note.color); }
                if (st) st.textContent = 'Synced ✓';
            } else {
                if (ed && !ed.innerHTML.trim()) ed.innerHTML = '';
                if (st) st.textContent = 'Ready';
            }
        });
    };
    var hdrStickyTimer = null;
    window.hdrScheduleStickySave = function() {
        var st = document.getElementById('hdrStickyStatus');
        if (st) st.textContent = 'Typing...';
        clearTimeout(hdrStickyTimer);
        hdrStickyTimer = setTimeout(window.hdrSaveStickyNow, 500);
    };
    window.hdrSaveStickyNow = function() {
        clearTimeout(hdrStickyTimer);
        var ed = document.getElementById('hdrStickyEditor');
        var sel = document.getElementById('hdrStickyColor');
        var st = document.getElementById('hdrStickyStatus');
        if (!ed) return;
        var html = ed.innerHTML;
        var clr = sel ? sel.value : 'yellow';
        if (st) st.textContent = 'Saving...';
        jQuery.post('<?php echo base_url('index.php/Welcome/quick_sticky_save'); ?>', { content: html, color: clr }, function(r) {
            if (r && r.ok) {
                if (st) st.textContent = 'Saved ✓';
            } else {
                if (st) st.textContent = 'Error';
            }
        }, 'json');
    };
    window.hdrSaveSticky = function(e) {
        if (e) e.preventDefault();
        window.hdrSaveStickyNow();
        return false;
    };

    // Active Menu Highlighting (Top-level + Submenu + Submenu2)
    window.erpHighlightActiveMenu = function(route) {
        var r = String(route || '').split('?')[0].split('&')[0].trim().toLowerCase();
        if (!r) {
            var qs = (window.location.search || '').replace(/^\?/, '').split('&')[0].split('?')[0].trim().toLowerCase();
            r = qs;
        }
        var menuRoot = document.querySelector('.header-topnav ul.menu');
        if (!menuRoot) return;
        menuRoot.querySelectorAll('.erp-menu-active').forEach(function(el) {
            el.classList.remove('erp-menu-active');
        });
        if (!r) return;

        var matched = null;
        var links = menuRoot.querySelectorAll('a');
        for (var i = 0; i < links.length; i++) {
            var a = links[i];
            var idVal = (a.getAttribute('id') || '').split('?')[0].trim().toLowerCase();
            var oc = a.getAttribute('onclick') || '';
            var ocMatch = oc.match(/showPage\(\s*['"]([^'"]+)['"]/i);
            var ocVal = ocMatch ? ocMatch[1].split('?')[0].trim().toLowerCase() : '';
            if ((idVal && idVal === r) || (ocVal && ocVal === r)) {
                matched = a;
                break;
            }
        }
        if (!matched) return;
        matched.classList.add('erp-menu-active');
        var curLi = matched.closest('li');
        while (curLi && menuRoot.contains(curLi)) {
            curLi.classList.add('erp-menu-active');
            var parentUl = curLi.parentElement;
            if (!parentUl || parentUl === menuRoot) break;
            curLi = parentUl.closest('li');
        }
    };
    // Global Indian Number System Formatter (11,015,000 -> 1,10,15,000 | 567,344.00 -> 5,67,344.00)
    function erpFormatIndianStr(numStr) {
        var neg = numStr.charAt(0) === '-';
        var clean = numStr.replace(/[, -]/g, '');
        var parts = clean.split('.');
        var intP = parts[0] || '0';
        var decP = parts.length > 1 ? '.' + parts[1] : '';
        if (intP.length > 3) {
            var last3 = intP.slice(-3);
            var rest = intP.slice(0, -3).replace(/\B(?=(\d{2})+(?!\d))/g, ',');
            intP = rest + ',' + last3;
        }
        return (neg ? '-' : '') + intP + decP;
    }
    var erpWestRe = /\b(?:\d{3},\d{3}(?:,\d{3})*|\d{1,2}(?:,\d{3}){2,})(?:\.\d+)?\b/g;
    window.erpApplyIndianNumbers = function(root) {
        root = root || document.body;
        if (!root || !document.createTreeWalker) return;
        var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, null, false);
        var node;
        while ((node = walker.nextNode())) {
            var p = node.parentNode;
            if (!p || p.nodeType !== 1) continue;
            var tag = p.tagName;
            if (tag === 'SCRIPT' || tag === 'STYLE' || tag === 'TEXTAREA' || tag === 'INPUT' || tag === 'SELECT' || tag === 'CODE' || tag === 'PRE') continue;
            if (p.isContentEditable) continue;
            var v = node.nodeValue;
            if (v && v.indexOf(',') !== -1 && erpWestRe.test(v)) {
                erpWestRe.lastIndex = 0;
                node.nodeValue = v.replace(erpWestRe, erpFormatIndianStr);
            }
            erpWestRe.lastIndex = 0;
        }
    };
    if (typeof jQuery !== 'undefined') {
        var erpIndTimer = null;
        jQuery(document).ajaxComplete(function(evt, xhr, settings) {
            var u = (settings && settings.url) ? String(settings.url) : '';
            if (/notifications_json|poll_now|bots_list|toggle_master|quick_sticky|bot_save|bot_set_webhook|get_header|Dwm\/|Whywhy\/|Ownerai\/page_context|Ownerai\/ask_page_ai/i.test(u)) return;
            var ct = (xhr && xhr.getResponseHeader) ? String(xhr.getResponseHeader('Content-Type') || '') : '';
            if (ct.indexOf('application/json') !== -1) return;
            if (erpIndTimer) clearTimeout(erpIndTimer);
            erpIndTimer = setTimeout(function() {
                window.erpApplyIndianNumbers(document.getElementById('page_show') || document.body);
            }, 180);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function() {
            window.erpHighlightActiveMenu();
            window.erpApplyIndianNumbers(document.body);
        });
    } else {
        window.erpHighlightActiveMenu();
        window.erpApplyIndianNumbers(document.body);
    }
})();
</script>
<style>
/* Top-level active menu tab: bottom border + font color only */
.layout-horizontal-bar .header-topnav .topnav ul.menu > li.erp-menu-active > div > div > a,
.layout-horizontal-bar .header-topnav .topnav ul.menu > li.erp-menu-active > div > div > label {
    background: transparent !important;
    color: #e37209 !important;
    font-weight: 800 !important;
    box-shadow: inset 0 -2px 0 #e37209 !important;
}
html[data-theme="dark"] .layout-horizontal-bar .header-topnav .topnav ul.menu > li.erp-menu-active > div > div > a,
html[data-theme="dark"] .layout-horizontal-bar .header-topnav .topnav ul.menu > li.erp-menu-active > div > div > label {
    background: transparent !important;
    color: #fb923c !important;
    font-weight: 800 !important;
    box-shadow: inset 0 -2px 0 #fb923c !important;
}

/* Submenu & Submenu2 (including HR): soft orange bg + bold font color */
html[data-theme="light"] .layout-horizontal-bar .header-topnav .topnav ul li ul li.erp-menu-active > a,
html[data-theme="light"] .layout-horizontal-bar .header-topnav .topnav ul li ul li > a.erp-menu-active,
html[data-theme="light"] .layout-horizontal-bar .header-topnav .topnav ul ul ul li.erp-menu-active > a,
html[data-theme="light"] .layout-horizontal-bar .header-topnav .topnav ul ul li.has-submenu > ul > li.erp-menu-active > a {
    background: rgba(227, 114, 9, 0.14) !important;
    color: #c25e00 !important;
    font-weight: 800 !important;
    box-shadow: none !important;
    border-radius: 5px !important;
}
html[data-theme="light"] .layout-horizontal-bar .header-topnav .topnav ul li ul li.erp-menu-active > a .item-name,
html[data-theme="light"] .layout-horizontal-bar .header-topnav .topnav ul li ul li > a.erp-menu-active .item-name,
html[data-theme="light"] .layout-horizontal-bar .header-topnav .topnav ul ul ul li.erp-menu-active > a .item-name,
html[data-theme="light"] .layout-horizontal-bar .header-topnav .topnav ul ul li.has-submenu > ul > li.erp-menu-active > a .item-name {
    color: #c25e00 !important;
    font-weight: 800 !important;
}

html[data-theme="dark"] .layout-horizontal-bar .header-topnav .topnav ul li ul li.erp-menu-active > a,
html[data-theme="dark"] .layout-horizontal-bar .header-topnav .topnav ul li ul li > a.erp-menu-active,
html[data-theme="dark"] .layout-horizontal-bar .header-topnav .topnav ul ul ul li.erp-menu-active > a,
html[data-theme="dark"] .layout-horizontal-bar .header-topnav .topnav ul ul li.has-submenu > ul > li.erp-menu-active > a {
    background: rgba(251, 146, 60, 0.22) !important;
    color: #fb923c !important;
    font-weight: 800 !important;
    box-shadow: none !important;
    border-radius: 5px !important;
}
html[data-theme="dark"] .layout-horizontal-bar .header-topnav .topnav ul li ul li.erp-menu-active > a .item-name,
html[data-theme="dark"] .layout-horizontal-bar .header-topnav .topnav ul li ul li > a.erp-menu-active .item-name,
html[data-theme="dark"] .layout-horizontal-bar .header-topnav .topnav ul ul ul li.erp-menu-active > a .item-name,
html[data-theme="dark"] .layout-horizontal-bar .header-topnav .topnav ul ul li.has-submenu > ul > li.erp-menu-active > a .item-name {
    color: #fb923c !important;
    font-weight: 800 !important;
}

/* ================= CONNECTED REPORTS & CONTEXT-AWARE AI CO-PILOT BAR + DRAWER ================= */
#erpPageCopilotBar {
    margin: 4px 12px 6px 12px;
    padding: 6px 10px;
    border-radius: 9px;
    background: linear-gradient(90deg, rgba(227,114,9,0.10) 0%, rgba(99,102,241,0.08) 100%);
    border: 1px solid rgba(227,114,9,0.32);
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 7px;
    font-size: 11.5px;
    line-height: 1.3;
}
html[data-theme="light"] #erpPageCopilotBar {
    background: linear-gradient(90deg, #fff7ed 0%, #eef2ff 100%);
    border-color: #fdba74;
}
.ecp-flow-wrap {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 4px;
}
.ecp-dept-tag {
    display: inline-flex;
    align-items: center;
    padding: 2px 8px;
    border-radius: 999px;
    font-weight: 800;
    font-size: 11px;
    background: #e37209;
    color: #ffffff;
    white-space: nowrap;
}
.ecp-flow-pill {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 2px 8px;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 700;
    text-decoration: none !important;
    cursor: pointer;
    border: 1px solid rgba(148,163,184,0.38);
    background: rgba(15,23,42,0.38);
    color: #e2e8f0 !important;
    transition: all 0.14s ease;
    white-space: nowrap;
}
html[data-theme="light"] .ecp-flow-pill {
    background: #ffffff;
    color: #1e293b !important;
    border-color: #cbd5e1;
}
.ecp-flow-pill:hover {
    border-color: #e37209;
    color: #fb923c !important;
    transform: translateY(-0.5px);
}
html[data-theme="light"] .ecp-flow-pill:hover {
    color: #c2410c !important;
    background: #fff7ed;
}
.ecp-flow-pill.active {
    background: rgba(227,114,9,0.24) !important;
    border-color: #e37209 !important;
    color: #fdba74 !important;
    box-shadow: 0 0 0 1px rgba(227,114,9,0.25);
}
html[data-theme="light"] .ecp-flow-pill.active {
    background: #ffedd5 !important;
    color: #9a3412 !important;
}
.ecp-flow-cnt {
    display: inline-block;
    padding: 0 5px;
    border-radius: 999px;
    font-size: 10px;
    font-weight: 800;
    background: rgba(255,255,255,0.14);
}
html[data-theme="light"] .ecp-flow-cnt {
    background: #f1f5f9;
    color: #334155;
}
.ecp-flow-arr {
    color: #94a3b8;
    font-size: 10px;
    font-weight: 800;
}
.ecp-pulse-wrap {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 6px;
    flex: 1 1 280px;
    justify-content: flex-end;
}
.ecp-pulse-txt {
    font-size: 11.5px;
    font-weight: 600;
    color: var(--erp-text-strong, #f1f5f9);
}
html[data-theme="light"] .ecp-pulse-txt { color: #0f172a; }
.ecp-ask-btn {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 3px 10px;
    border-radius: 999px;
    border: none;
    background: linear-gradient(135deg, #e37209, #ea580c);
    color: #ffffff !important;
    font-size: 11px;
    font-weight: 800;
    cursor: pointer;
    white-space: nowrap;
    box-shadow: 0 2px 8px rgba(227,114,9,0.32);
}
.ecp-ask-btn:hover { filter: brightness(1.07); }
.ecp-cta-btn {
    display: inline-flex;
    align-items: center;
    padding: 2px 8px;
    border-radius: 6px;
    border: 1px solid rgba(99,102,241,0.5);
    background: rgba(99,102,241,0.16);
    color: #a5b4fc !important;
    font-size: 10.5px;
    font-weight: 800;
    text-decoration: none !important;
    cursor: pointer;
    white-space: nowrap;
}
html[data-theme="light"] .ecp-cta-btn {
    background: #e0e7ff;
    color: #3730a3 !important;
    border-color: #818cf8;
}

/* Slide-Over AI Co-Pilot Drawer */
#erpAiDrawerBackdrop {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(15,23,42,0.55);
    z-index: 10540;
}
#erpAiCopilotDrawer {
    position: fixed;
    top: 0;
    right: -460px;
    width: 440px;
    max-width: 94vw;
    height: 100vh;
    z-index: 10550;
    background: #18181b;
    color: #f1f5f9;
    border-left: 2px solid #e37209;
    box-shadow: -12px 0 38px rgba(0,0,0,0.48);
    display: flex;
    flex-direction: column;
    transition: right 0.22s ease;
}
#erpAiCopilotDrawer.open { right: 0; }
html[data-theme="light"] #erpAiCopilotDrawer {
    background: #ffffff;
    color: #0f172a;
}
.ecp-drw-hdr {
    padding: 11px 14px;
    background: linear-gradient(135deg, #1e1b4b, #312e81);
    color: #ffffff;
    border-bottom: 1px solid rgba(255,255,255,0.14);
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.ecp-drw-body {
    flex: 1 1 auto;
    overflow-y: auto;
    padding: 12px 14px;
    font-size: 12.5px;
    line-height: 1.55;
}
.ecp-q-chip {
    display: block;
    width: 100%;
    text-align: left;
    margin-bottom: 6px;
    padding: 7px 10px;
    border-radius: 7px;
    border: 1px solid rgba(227,114,9,0.4);
    background: rgba(227,114,9,0.10);
    color: inherit;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.14s ease;
}
.ecp-q-chip:hover {
    background: rgba(227,114,9,0.22);
    border-color: #e37209;
}
.ecp-ans-box h3 {
    font-size: 14px;
    font-weight: 800;
    color: #fb923c;
    margin: 10px 0 6px 0;
}
html[data-theme="light"] .ecp-ans-box h3 { color: #c2410c; }
.ecp-ans-box ul, .ecp-ans-box ol { padding-left: 18px; margin-bottom: 8px; }
.ecp-ans-box li { margin-bottom: 4px; }
.ecp-ans-box blockquote {
    border-left: 3px solid #e37209;
    padding: 5px 10px;
    margin: 6px 0 10px 0;
    background: rgba(227,114,9,0.08);
    border-radius: 0 6px 6px 0;
    font-size: 11.5px;
}
@media print {
    #erpPageCopilotBar, #erpAiCopilotDrawer, #erpAiDrawerBackdrop { display: none !important; }
}
</style>

<!-- ================= GLOBAL SLIDE-OVER AI FACTORY CO-PILOT DRAWER ================= -->
<div id="erpAiDrawerBackdrop" class="no-print" onclick="erpCloseCopilotDrawer()"></div>
<div id="erpAiCopilotDrawer" class="no-print" aria-hidden="true">
    <div class="ecp-drw-hdr">
        <div>
            <div style="font-size:14px; font-weight:800;">🤖 AI फ़ैक्ट्री सह-पायलट (Co-Pilot)</div>
            <div id="ecpDrwSub" style="font-size:11px; color:#c7d2fe;">लाइव पेज डेटा व प्रॉफिट निर्णय सलाहकार</div>
        </div>
        <div style="display:flex; align-items:center; gap:6px;">
            <a href="javascript:void(0)" onclick="erpCloseCopilotDrawer();showPage('Ownerai/index');" style="font-size:11px; font-weight:800; color:#fdba74; text-decoration:none; border:1px solid rgba(253,186,116,0.45); padding:2px 8px; border-radius:6px;">कमांड सेंटर ↗</a>
            <button type="button" onclick="erpCloseCopilotDrawer()" style="background:transparent; border:none; color:#fff; font-size:20px; line-height:1; cursor:pointer;">&times;</button>
        </div>
    </div>
    <div class="ecp-drw-body">
        <div id="ecpDrwPulseBox" style="padding:8px 10px; border-radius:8px; background:rgba(99,102,241,0.12); border:1px solid rgba(99,102,241,0.35); margin-bottom:10px; font-size:12px;">
            <strong>📡 लाइव पेज स्टेटस:</strong> <span id="ecpDrwPulseTxt">डेटा लोड हो रहा है...</span>
        </div>

        <div style="margin-bottom:10px;">
            <div style="font-size:11px; font-weight:800; text-transform:uppercase; opacity:0.75; margin-bottom:5px;">⚡ इस पेज के स्मार्ट सवाल (1-Click):</div>
            <div id="ecpDrwPrompts"></div>
        </div>

        <form onsubmit="return erpSubmitPageAi(event);" style="margin-bottom:12px;">
            <div style="display:flex; gap:6px;">
                <input type="text" id="ecpCustomQ" class="form-control form-control-sm" placeholder="हिंदी या English में कुछ भी पूछें (उदा. आज क्या चलाऊँ, प्रॉफिट कैसे बढ़ाऊँ)..." style="font-size:12px;">
                <button type="submit" id="ecpSendBtn" class="ecp-ask-btn" style="border-radius:6px; padding:4px 12px;">पूछें</button>
            </div>
        </form>

        <div id="ecpDrwAnswer" class="ecp-ans-box" style="padding:10px; border-radius:8px; border:1px solid rgba(148,163,184,0.28); min-height:120px;">
            <div style="opacity:0.72; font-size:12px;">ऊपर दिए किसी भी सवाल पर क्लिक करें या अपना सवाल लिखें — AI आपके लाइव ERP डेटा से तुरंत सटीक निर्णय और अगले कदम बताएगा।</div>
        </div>

        <div style="margin-top:12px;">
            <div style="font-size:11px; font-weight:800; opacity:0.75; margin-bottom:5px;">🔗 इस पेज से जुड़ी रिपोर्ट्स (1-Click Jump):</div>
            <div id="ecpDrwLinks" class="ecp-flow-wrap"></div>
        </div>
    </div>
</div>

<script>
(function(){
    var curCopilotRoute = '';
    var curCopilotCtx   = null;

    function escH(s) {
        var d = document.createElement('div');
        d.textContent = String(s == null ? '' : s);
        return d.innerHTML;
    }

    function renderMdLite(md) {
        var lines = String(md || '').split('\n');
        var out = [], inUl = false, inOl = false;
        function closeLists() {
            if (inUl) { out.push('</ul>'); inUl = false; }
            if (inOl) { out.push('</ol>'); inOl = false; }
        }
        function fmtInline(t) {
            return escH(t).replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>');
        }
        for (var i = 0; i < lines.length; i++) {
            var ln = lines[i].trim();
            if (!ln) { closeLists(); continue; }
            if (ln.indexOf('### ') === 0 || ln.indexOf('## ') === 0) {
                closeLists();
                out.push('<h3>' + fmtInline(ln.replace(/^#+\s*/, '')) + '</h3>');
            } else if (ln.indexOf('> ') === 0) {
                closeLists();
                out.push('<blockquote>' + fmtInline(ln.slice(2)) + '</blockquote>');
            } else if (/^[-*]\s+/.test(ln)) {
                if (inOl) { out.push('</ol>'); inOl = false; }
                if (!inUl) { out.push('<ul>'); inUl = true; }
                out.push('<li>' + fmtInline(ln.replace(/^[-*]\s+/, '')) + '</li>');
            } else if (/^\d+\.\s+/.test(ln)) {
                if (inUl) { out.push('</ul>'); inUl = false; }
                if (!inOl) { out.push('<ol>'); inOl = true; }
                out.push('<li>' + fmtInline(ln.replace(/^\d+\.\s+/, '')) + '</li>');
            } else {
                closeLists();
                out.push('<p style="margin:0 0 6px 0;">' + fmtInline(ln) + '</p>');
            }
        }
        closeLists();
        return out.join('');
    }

    function buildFlowPillsHtml(list, closeDrawerOnJump) {
        if (!list || !list.length) return '';
        var parts = [];
        for (var i = 0; i < list.length; i++) {
            var it = list[i];
            var cls = 'ecp-flow-pill' + (it.active ? ' active' : '');
            var rtJs = String(it.route || '').replace(/'/g, "\\'");
            var oc = (closeDrawerOnJump ? 'erpCloseCopilotDrawer();' : '') + "showPage('" + rtJs + "');";
            var bdg = (it.badge !== undefined && it.badge !== '' && it.badge !== null)
                ? ' <span class="ecp-flow-cnt">' + escH(it.badge) + '</span>' : '';
            parts.push('<a href="javascript:void(0)" class="' + cls + '" onclick="' + oc + '">' + escH(it.label) + bdg + '</a>');
            if (i < list.length - 1) parts.push('<span class="ecp-flow-arr">&rarr;</span>');
        }
        return parts.join('');
    }

    function applyCopilotCtx(ctx) {
        curCopilotCtx = ctx;
        var bar = document.getElementById('erpPageCopilotBar');
        if (bar) {
            if (!ctx || !ctx.ok || ctx.hide_strip) {
                bar.style.display = 'none';
            } else {
                var ctaHtml = '';
                if (ctx.cta && ctx.cta.route && ctx.cta.label) {
                    var cRt = String(ctx.cta.route).replace(/'/g, "\\'");
                    ctaHtml = '<a href="javascript:void(0)" class="ecp-cta-btn" onclick="showPage(\'' + cRt + '\')">' + escH(ctx.cta.label) + '</a>';
                }
                bar.innerHTML =
                    '<div class="ecp-flow-wrap">' +
                        '<span class="ecp-dept-tag">' + escH(ctx.dept_badge || 'ERP') + '</span>' +
                        buildFlowPillsHtml(ctx.connected_reports || [], false) +
                    '</div>' +
                    '<div class="ecp-pulse-wrap">' +
                        '<span class="ecp-pulse-txt">🤖 ' + escH(ctx.ai_pulse || '') + '</span>' +
                        ctaHtml +
                        '<button type="button" class="ecp-ask-btn" onclick="erpOpenCopilotDrawer(true)">✨ AI सलाह</button>' +
                    '</div>';
                bar.style.display = 'flex';
            }
        }

        // Sync Drawer Header, Pulse, Quick Prompts & Links
        var sub = document.getElementById('ecpDrwSub');
        if (sub && ctx) sub.textContent = (ctx.dept_badge || '') + ' • ' + (ctx.route || '');
        var ptxt = document.getElementById('ecpDrwPulseTxt');
        if (ptxt && ctx) ptxt.textContent = ctx.ai_pulse || '';
        var pbox = document.getElementById('ecpDrwPrompts');
        if (pbox && ctx && ctx.quick_prompts) {
            var qh = '';
            ctx.quick_prompts.forEach(function(q) {
                var qEsc = String(q).replace(/'/g, "\\'").replace(/"/g, '&quot;');
                qh += '<button type="button" class="ecp-q-chip" onclick="erpAskCopilotQuestion(\'' + qEsc + '\')">💬 ' + escH(q) + '</button>';
            });
            pbox.innerHTML = qh;
        }
        var lbox = document.getElementById('ecpDrwLinks');
        if (lbox && ctx) {
            lbox.innerHTML = buildFlowPillsHtml(ctx.connected_reports || [], true);
        }
    }

    window.erpLoadPageCopilot = function(route) {
        curCopilotRoute = String(route || '').trim();
        var url = '<?php echo base_url('index.php/Ownerai/page_context'); ?>?route=' + encodeURIComponent(curCopilotRoute);
        fetch(url, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function(r) { return r.json(); })
            .then(function(res) { if (res && res.ok) applyCopilotCtx(res); })
            .catch(function() {});
    };

    window.erpOpenCopilotDrawer = function(autoAskFirst) {
        var drw = document.getElementById('erpAiCopilotDrawer');
        var bkp = document.getElementById('erpAiDrawerBackdrop');
        if (bkp) bkp.style.display = 'block';
        if (drw) drw.classList.add('open');
        if (!curCopilotCtx) {
            var qs = (window.location.search || '').replace(/^\?/, '');
            window.erpLoadPageCopilot(curCopilotRoute || qs || 'Welcome/factory_dashboard');
        }
        if (autoAskFirst && curCopilotCtx && curCopilotCtx.quick_prompts && curCopilotCtx.quick_prompts[0]) {
            window.erpAskCopilotQuestion(curCopilotCtx.quick_prompts[0]);
        }
    };

    window.erpCloseCopilotDrawer = function() {
        var drw = document.getElementById('erpAiCopilotDrawer');
        var bkp = document.getElementById('erpAiDrawerBackdrop');
        if (drw) drw.classList.remove('open');
        if (bkp) bkp.style.display = 'none';
    };

    window.erpAskCopilotQuestion = function(qText) {
        var ans = document.getElementById('ecpDrwAnswer');
        var btn = document.getElementById('ecpSendBtn');
        if (ans) ans.innerHTML = '<div style="padding:12px; font-weight:700; color:#fb923c;">⏳ AI आपके लाइव फ़ैक्ट्री डेटा का विश्लेषण कर रहा है...</div>';
        if (btn) btn.disabled = true;

        var fd = new URLSearchParams();
        fd.append('route', curCopilotRoute || (window.location.search || '').replace(/^\?/, ''));
        fd.append('question', qText || '');

        fetch('<?php echo base_url('index.php/Ownerai/ask_page_ai'); ?>', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: fd.toString()
        })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (btn) btn.disabled = false;
            if (!res || !res.ok) {
                if (ans) ans.innerHTML = '<div style="color:#ef4444;">' + escH((res && res.error) || 'AI उत्तर प्राप्त नहीं हो सका।') + '</div>';
                return;
            }
            var badgeHtml = '<div style="margin-bottom:6px;"><span style="display:inline-block;padding:2px 8px;border-radius:999px;font-size:10.5px;font-weight:800;background:rgba(16,185,129,0.16);color:#10b981;border:1px solid rgba(16,185,129,0.4);">' + escH(res.mode_badge || 'AI Advisor') + '</span></div>';
            if (ans) ans.innerHTML = badgeHtml + renderMdLite(res.markdown || '');
        })
        .catch(function() {
            if (btn) btn.disabled = false;
            if (ans) ans.innerHTML = '<div style="color:#ef4444;">नेटवर्क त्रुटि — कृपया पुनः प्रयास करें।</div>';
        });
    };

    window.erpSubmitPageAi = function(e) {
        if (e) e.preventDefault();
        var inp = document.getElementById('ecpCustomQ');
        var q = inp ? inp.value.trim() : '';
        if (!q && curCopilotCtx && curCopilotCtx.quick_prompts && curCopilotCtx.quick_prompts[0]) {
            q = curCopilotCtx.quick_prompts[0];
        }
        if (q) window.erpAskCopilotQuestion(q);
        return false;
    };
})();

/* ================= UNIVERSAL FORM DRAFT AUTO-SAVE (localStorage) ================= */
(function() {
    var DRAFT_PREFIX = 'metalcore_erp_draft::';
    var activeRoute = '';
    var saveTimer = null;
    var suppressSave = false;

    function normalizeRoute(route) {
        var r = String(route || '').trim();
        if (!r) r = (window.location.search || '').replace(/^\?/, '');
        r = r.split('&')[0].split('?')[0].replace(/^\/+|\/+$/g, '');
        return r;
    }

    function isEntryFormRoute(r) {
        if (!r) return false;
        var lc = r.toLowerCase();
        if (/(dashboard|list|report|register|summary|ageing|daybook|statement|balance_sheet|profit_loss|trial_balance|calendar|timeline|traceability|datahealth|ownerai|print|scorecard|pareto|trend|fifo_alerts|reliability|ai_hub|gst_hub|tally_export|cashflow)/i.test(lc)
            && !/(add|entry|new|edit|save|plan|issue_request|voucher\/index|rewinding_production|rewinding_checksheet)/i.test(lc)) {
            return false;
        }
        return true;
    }

    function isInsideHiddenTemplate(el, container) {
        var p = el ? el.parentElement : null;
        while (p && p !== container) {
            var pid = p.id || '';
            if (pid === 'readrootjr' || /^readroot/i.test(pid)) {
                var st = (p.style && p.style.display) ? p.style.display : '';
                if (st === 'none') return true;
                try {
                    if (window.getComputedStyle(p).display === 'none') return true;
                } catch (e) {}
            }
            p = p.parentElement;
        }
        return false;
    }

    function getVisibleRepeatRows(container) {
        if (!container) return { type: '', rows: [] };
        var invRows = Array.prototype.slice.call(container.querySelectorAll('.inv-item-row')).filter(function(r) {
            return r.id !== 'readrootjr' && !isInsideHiddenTemplate(r, container) && r.style.display !== 'none';
        });
        if (invRows.length) return { type: 'po_inv', rows: invRows };

        var poRows = Array.prototype.slice.call(container.querySelectorAll('.po-item-row')).filter(function(r) {
            return r.id !== 'readrootjr' && !isInsideHiddenTemplate(r, container) && r.style.display !== 'none';
        });
        if (poRows.length) return { type: 'po_add', rows: poRows };

        var rmRows = Array.prototype.slice.call(container.querySelectorAll('#rmCoilBody tr.rm-coil-row'));
        if (rmRows.length) return { type: 'rm_qc', rows: rmRows };

        var issRows = Array.prototype.slice.call(container.querySelectorAll('#iss_items_container .iss-item-card')).filter(function(r) {
            return r.id !== 'readrootjr' && !isInsideHiddenTemplate(r, container) && r.style.display !== 'none';
        });
        if (issRows.length) return { type: 'store_issue', rows: issRows };

        var gpRows = Array.prototype.slice.call(container.querySelectorAll('#gpItemsBody tr'));
        if (gpRows.length) return { type: 'gatepass', rows: gpRows };

        return { type: '', rows: [] };
    }

    function getRowFieldKey(el) {
        var nm = el.getAttribute('name') || '';
        if (nm) return 'name:' + nm;
        var id = el.getAttribute('id') || '';
        if (id) return 'idpref:' + id.replace(/\d+$/, '');
        var cls = String(el.className || '').trim().split(/\s+/)[0] || '';
        if (cls) return 'cls:' + cls;
        return '';
    }

    function shouldSkipInput(el, container) {
        if (!el || el.disabled) return true;
        if (isInsideHiddenTemplate(el, container)) return true;
        var tp = String(el.type || '').toLowerCase();
        if (tp === 'password' || tp === 'file' || tp === 'submit' || tp === 'button' || tp === 'reset' || tp === 'image') return true;
        if (el.closest('#erpPageCopilotBar, #erpAiCopilotDrawer, #erpDraftNoticeBar, .dataTables_filter, .dataTables_length')) return true;
        var nm = el.getAttribute('name') || '';
        var id = el.getAttribute('id') || '';
        if (!nm && !id) return true;
        if (/^(search|filter|search1|search_date|q$)/i.test(nm) || /^(search|filter)/i.test(id)) return true;
        if (tp === 'hidden' && /^(id|url|po_id|po_no|current_stage|entry_id|dispatch_id|schedule_id|rmqc_id|old_entry_date|old_invoice_no)$/i.test(id || nm)) return true;
        return false;
    }

    function getTrackedInputs(container) {
        if (!container) return [];
        var nodes = container.querySelectorAll('input, select, textarea');
        var out = [];
        for (var i = 0; i < nodes.length; i++) {
            if (!shouldSkipInput(nodes[i], container)) out.push(nodes[i]);
        }
        return out;
    }

    function readElVal(el) {
        var tp = String(el.type || '').toLowerCase();
        if (tp === 'checkbox' || tp === 'radio') {
            return el.checked ? (el.value || '1') : '__UNCHECKED__';
        }
        return el.value;
    }

    function collectFormDraft(container) {
        var inputs = getTrackedInputs(container);
        if (!inputs.length) return null;

        var rep = getVisibleRepeatRows(container);
        var rowElSet = new Set();
        var rowsData = [];
        var filledCount = 0;

        if (rep.rows.length) {
            rep.rows.forEach(function(row) {
                var rObj = {};
                var rNodes = row.querySelectorAll('input, select, textarea');
                for (var j = 0; j < rNodes.length; j++) {
                    var el = rNodes[j];
                    if (shouldSkipInput(el, container)) continue;
                    rowElSet.add(el);
                    var key = getRowFieldKey(el);
                    if (!key) continue;
                    var v = readElVal(el);
                    rObj[key] = v;
                    if (v !== '' && v !== '__UNCHECKED__' && v !== '0') filledCount++;
                }
                rowsData.push(rObj);
            });
        }

        var byId = {};
        var byName = {};
        inputs.forEach(function(el) {
            if (rowElSet.has(el)) return;
            var val = readElVal(el);
            var nm = el.getAttribute('name') || '';
            var id = el.getAttribute('id') || '';
            if (val !== '' && val !== '__UNCHECKED__' && val !== '0') filledCount++;
            if (nm && nm.slice(-2) === '[]') {
                if (!byName[nm]) byName[nm] = [];
                byName[nm].push(val);
            } else if (id) {
                byId[id] = val;
            } else if (nm) {
                if (!byName[nm]) byName[nm] = [];
                byName[nm].push(val);
            }
        });

        if (filledCount === 0) return null;
        return {
            v: 2,
            saved_at: new Date().toLocaleTimeString('en-IN', { hour: '2-digit', minute: '2-digit' }),
            ts: Date.now(),
            count: filledCount,
            byId: byId,
            byName: byName,
            rowMeta: { type: rep.type, count: rowsData.length },
            rows: rowsData
        };
    }

    function hasSelectOption(sel, val) {
        var sv = String(val);
        for (var i = 0; i < sel.options.length; i++) {
            if (String(sel.options[i].value) === sv) return true;
        }
        return false;
    }

    function setElValue(el, val, fireEvents) {
        if (!el || typeof val === 'undefined' || val === null) return false;
        var tp = String(el.type || '').toLowerCase();
        var tag = String(el.tagName || '').toLowerCase();

        if (tp === 'checkbox' || tp === 'radio') {
            var want = (val !== '__UNCHECKED__' && val !== false);
            if (el.checked === want) return false;
            el.checked = want;
            if (fireEvents) {
                try { el.dispatchEvent(new Event('change', { bubbles: true })); } catch (e) {}
                if (typeof jQuery !== 'undefined') try { jQuery(el).trigger('change'); } catch (e) {}
            }
            return true;
        }

        if (tag === 'select') {
            var sv = String(val);
            if (!hasSelectOption(el, sv)) return 'PENDING';
            var changed = (String(el.value) !== sv);
            if (changed) el.value = sv;
            if (fireEvents) {
                try { el.dispatchEvent(new Event('change', { bubbles: true })); } catch (e) {}
                if (typeof jQuery !== 'undefined') {
                    try { jQuery(el).trigger('change'); } catch (e) {}
                }
            } else if (typeof jQuery !== 'undefined') {
                // Keep Select2 UI visually synced without firing destructive onChange AJAX
                try {
                    if (jQuery(el).hasClass('select2-hidden-accessible')) {
                        jQuery(el).trigger('change.select2');
                    }
                } catch (e) {}
            }
            return changed;
        }

        var strVal = String(val);
        if (String(el.value) === strVal) return false;
        el.value = strVal;
        if (fireEvents) {
            try { el.dispatchEvent(new Event('input', { bubbles: true })); } catch (e) {}
            try { el.dispatchEvent(new Event('change', { bubbles: true })); } catch (e) {}
        }
        return true;
    }

    function waitForAjaxIdle(cb, maxWaitMs) {
        var limit = maxWaitMs || 4000;
        var start = Date.now();
        var idleHits = 0;
        setTimeout(function poll() {
            var active = (typeof jQuery !== 'undefined' && typeof jQuery.active === 'number') ? jQuery.active : 0;
            if (active === 0) {
                idleHits++;
                if (idleHits >= 2 || (Date.now() - start) >= limit) {
                    cb();
                    return;
                }
            } else {
                idleHits = 0;
            }
            if ((Date.now() - start) >= limit) {
                cb();
                return;
            }
            setTimeout(poll, 80);
        }, 140);
    }

    function findRowInput(row, key) {
        if (key.indexOf('name:') === 0) {
            var nm = key.slice(5);
            return row.querySelector('[name="' + nm.replace(/"/g, '\\"') + '"]');
        }
        if (key.indexOf('idpref:') === 0) {
            var pref = key.slice(7);
            var list = row.querySelectorAll('input, select, textarea');
            for (var i = 0; i < list.length; i++) {
                var id = list[i].getAttribute('id') || '';
                if (id && id.replace(/\d+$/, '') === pref) return list[i];
            }
        }
        if (key.indexOf('cls:') === 0) {
            return row.querySelector('.' + CSS.escape(key.slice(4)));
        }
        return null;
    }

    function ensureRowCount(container, rowMeta) {
        if (!rowMeta || !rowMeta.type || !rowMeta.count) return;
        var target = parseInt(rowMeta.count, 10) || 0;
        if (target <= 0) return;

        if (rowMeta.type === 'rm_qc' && typeof window.addRmCoilRow === 'function') {
            var cur = container.querySelectorAll('#rmCoilBody tr.rm-coil-row');
            for (var a = cur.length; a < target; a++) window.addRmCoilRow();
            cur = container.querySelectorAll('#rmCoilBody tr.rm-coil-row');
            for (var b = cur.length - 1; b >= target; b--) {
                cur[b].remove();
            }
            if (typeof window.renumberRmCoils === 'function') window.renumberRmCoils();
            return;
        }

        if (rowMeta.type === 'gatepass' && typeof window.addGpItemRow === 'function') {
            var gCur = container.querySelectorAll('#gpItemsBody tr');
            for (var ga = gCur.length; ga < target; ga++) window.addGpItemRow();
            gCur = container.querySelectorAll('#gpItemsBody tr');
            for (var gb = gCur.length - 1; gb >= target; gb--) {
                gCur[gb].remove();
            }
            return;
        }

        if ((rowMeta.type === 'po_inv' || rowMeta.type === 'po_add' || rowMeta.type === 'store_issue') && typeof window.moreFields1 === 'function') {
            var sel = (rowMeta.type === 'po_inv') ? '.inv-item-row' : ((rowMeta.type === 'store_issue') ? '#iss_items_container .iss-item-card' : '.po-item-row');
            var getVis = function() {
                return Array.prototype.slice.call(container.querySelectorAll(sel)).filter(function(r) {
                    return r.id !== 'readrootjr' && !isInsideHiddenTemplate(r, container) && r.style.display !== 'none';
                });
            };
            var curRows = getVis();
            var guard = 0;
            while (curRows.length < target && guard < 40) {
                window.moreFields1('readrootjr', 'writerootjr');
                curRows = getVis();
                guard++;
            }
            // Ensure cloned PO invoice rows inherit loaded goods options
            if (rowMeta.type === 'po_inv' && curRows.length > 1) {
                var firstGoods = curRows[0].querySelector('select.goods');
                if (firstGoods && firstGoods.options.length > 1) {
                    for (var i = 1; i < curRows.length; i++) {
                        var g = curRows[i].querySelector('select.goods');
                        if (g && g.options.length <= 1) g.innerHTML = firstGoods.innerHTML;
                    }
                }
            }
        }
    }

    function applyFormDraft(container, draft, onDone) {
        if (!container || !draft) { if (onDone) onDone(); return; }
        var runRoute = activeRoute;
        suppressSave = true;

        var finish = function() {
            setTimeout(function() {
                suppressSave = false;
                if (onDone) onDone();
            }, 220);
        };

        // Step 0: Wait for any initial page-load AJAX (e.g. Qc/rm_qc_add auto-selecting single invoice)
        waitForAjaxIdle(function() {
            if (activeRoute !== runRoute) { finish(); return; }

            // Step 1: Restore parent trigger selects / mode switches first
            if (draft.byId && draft.byId['gp_pass_type'] && typeof window.setGpMode === 'function') {
                window.setGpMode(draft.byId['gp_pass_type']);
            }
            if (draft.byId && typeof draft.byId['gp_is_mc'] !== 'undefined') {
                var gpMcChk = container.querySelector('#gp_is_mc');
                if (gpMcChk) {
                    setElValue(gpMcChk, draft.byId['gp_is_mc'], false);
                    if (typeof window.toggleMachinePanel === 'function') window.toggleMachinePanel();
                }
            }
            var parentIds = ['issue_type', 'supplier_id', 'rmqc_inv_det_id', 'dept', 'customer_id', 'party_id', 'company_id', 'machine_id', 'gp_party_type', 'gp_machine_id'];
            var triggeredParent = false;
            if (draft.byId) {
                parentIds.forEach(function(pid) {
                    if (typeof draft.byId[pid] !== 'undefined' && draft.byId[pid] !== '') {
                        var el = container.querySelector('#' + CSS.escape(pid));
                        if (el && String(el.value) !== String(draft.byId[pid])) {
                            var res = setElValue(el, draft.byId[pid], true);
                            if (res === true) triggeredParent = true;
                        } else if (el && typeof jQuery !== 'undefined' && jQuery(el).hasClass('select2-hidden-accessible')) {
                            try { jQuery(el).trigger('change.select2'); } catch (e) {}
                        }
                    }
                });
            }

            var afterParent = function() {
                if (activeRoute !== runRoute) { finish(); return; }

                // Step 2: Ensure dynamic row count matches draft
                ensureRowCount(container, draft.rowMeta);
                var rep = getVisibleRepeatRows(container);

                // Step 3A: For Po/add_invoice2, restore row goods[] -> triggers AJAX to load poid[]
                var triggeredGoods = false;
                if (draft.rows && draft.rows.length && rep.type === 'po_inv') {
                    for (var i = 0; i < Math.min(draft.rows.length, rep.rows.length); i++) {
                        var gVal = draft.rows[i]['name:goods[]'];
                        if (gVal) {
                            var gEl = findRowInput(rep.rows[i], 'name:goods[]');
                            if (gEl) {
                                var gRes = setElValue(gEl, gVal, true);
                                if (gRes === true) triggeredGoods = true;
                            }
                        }
                    }
                }

                var afterGoods = function() {
                    if (activeRoute !== runRoute) { finish(); return; }

                    // Step 3B: For Po/add_invoice2, restore row poid[] -> triggers AJAX to load PO qty/rate/GST
                    var triggeredPoid = false;
                    if (draft.rows && draft.rows.length && rep.type === 'po_inv') {
                        for (var i = 0; i < Math.min(draft.rows.length, rep.rows.length); i++) {
                            var pVal = draft.rows[i]['name:poid[]'];
                            if (pVal) {
                                var pEl = findRowInput(rep.rows[i], 'name:poid[]');
                                if (pEl) {
                                    var pRes = setElValue(pEl, pVal, true);
                                    if (pRes === true) triggeredPoid = true;
                                }
                            }
                        }
                    }

                    var afterPoid = function() {
                        if (activeRoute !== runRoute) { finish(); return; }

                        // Step 4: Final exact-value pass across ALL scalar fields, ALL row fields, and ALL generic byName fields
                        if (draft.byId) {
                            Object.keys(draft.byId).forEach(function(id) {
                                if (parentIds.indexOf(id) !== -1) return; // already synced
                                var el = container.querySelector('#' + CSS.escape(id));
                                if (el) setElValue(el, draft.byId[id], false);
                            });
                        }

                        if (draft.rows && draft.rows.length) {
                            var repFinal = getVisibleRepeatRows(container);
                            for (var r = 0; r < Math.min(draft.rows.length, repFinal.rows.length); r++) {
                                var rMap = draft.rows[r];
                                var rNode = repFinal.rows[r];
                                Object.keys(rMap).forEach(function(k) {
                                    if (repFinal.type === 'po_inv' && (k === 'name:goods[]' || k === 'name:poid[]')) {
                                        var sEl = findRowInput(rNode, k);
                                        if (sEl && String(sEl.value) !== String(rMap[k])) setElValue(sEl, rMap[k], false);
                                        return;
                                    }
                                    var inp = findRowInput(rNode, k);
                                    if (inp) setElValue(inp, rMap[k], false);
                                });
                            }
                        }

                        if (draft.byName) {
                            // Legacy v1 RM QC compatibility + generic ERP forms
                            var coilArr = draft.byName['coil_no[]'];
                            if (coilArr && coilArr.length && typeof window.addRmCoilRow === 'function') {
                                var curRows = container.querySelectorAll('#rmCoilBody tr.rm-coil-row').length;
                                for (var k = curRows; k < coilArr.length; k++) window.addRmCoilRow();
                            }
                            Object.keys(draft.byName).forEach(function(nm) {
                                var arr = draft.byName[nm];
                                var els = Array.prototype.slice.call(container.querySelectorAll('[name="' + nm.replace(/"/g, '\\"') + '"]')).filter(function(el) {
                                    return !isInsideHiddenTemplate(el, container);
                                });
                                for (var j = 0; j < Math.min(arr.length, els.length); j++) {
                                    setElValue(els[j], arr[j], false);
                                }
                            });
                        }

                        // Step 5: Re-run live form recalculations / validations
                        try {
                            if (rep.type === 'po_inv') {
                                if (typeof window.fun_invoice_net_weight === 'function') window.fun_invoice_net_weight();
                                if (typeof window.fun_invoice_net_total === 'function') window.fun_invoice_net_total();
                                if (typeof window.fun_invoice_grand_total === 'function') window.fun_invoice_grand_total();
                            } else if (rep.type === 'po_add') {
                                if (typeof window.fun_grand_total === 'function') window.fun_grand_total();
                            } else if (rep.type === 'rm_qc') {
                                if (typeof window.checkChem === 'function') window.checkChem(false);
                                if (typeof window.recheckAllCoils === 'function') window.recheckAllCoils(false);
                                if (typeof window.recalcRmSummary === 'function') window.recalcRmSummary();
                            } else if (rep.type === 'store_issue') {
                                // Trigger lot/stock fetch for restored product rows, then re-apply saved lotno & uom once AJAX finishes
                                if (typeof window.applyIssueTypeFields === 'function') window.applyIssueTypeFields();
                                if (typeof window.recalcIssueSummary === 'function') window.recalcIssueSummary();
                                if (draft.rows && draft.rows.length) {
                                    waitForAjaxIdle(function() {
                                        if (activeRoute !== runRoute) return;
                                        var rf2 = getVisibleRepeatRows(container);
                                        for (var si = 0; si < Math.min(draft.rows.length, rf2.rows.length); si++) {
                                            var svLot = draft.rows[si]['name:lotno[]'];
                                            var lotEl = findRowInput(rf2.rows[si], 'name:lotno[]');
                                            if (svLot && lotEl && hasSelectOption(lotEl, svLot)) {
                                                setElValue(lotEl, svLot, true);
                                            }
                                            var svUom = draft.rows[si]['name:uom[]'];
                                            var uomEl = findRowInput(rf2.rows[si], 'name:uom[]');
                                            if (svUom && uomEl && hasSelectOption(uomEl, svUom)) {
                                                setElValue(uomEl, svUom, false);
                                            }
                                        }
                                        if (typeof window.recalcIssueSummary === 'function') window.recalcIssueSummary();
                                    }, 3000);
                                }
                            } else if (rep.type === 'gatepass') {
                                if (typeof window.onGpPartyTypeChange === 'function') window.onGpPartyTypeChange();
                                if (typeof window.toggleMachinePanel === 'function') window.toggleMachinePanel();
                                if (typeof window.recalcGpTotals === 'function') window.recalcGpTotals();
                            } else if (typeof window.recalcRmSummary === 'function') {
                                window.recalcRmSummary();
                            }
                        } catch (e) {}

                        finish();
                    };

                    if (triggeredPoid) waitForAjaxIdle(afterPoid, 4000);
                    else afterPoid();
                };

                if (triggeredGoods) waitForAjaxIdle(afterGoods, 4000);
                else afterGoods();
            };

            if (triggeredParent) waitForAjaxIdle(afterParent, 4000);
            else afterParent();
        }, 3500);
    }

    function showDraftBanner(container, route, draft, restored) {
        var old = document.getElementById('erpDraftNoticeBar');
        if (old) old.remove();
        var bar = document.createElement('div');
        bar.id = 'erpDraftNoticeBar';
        bar.className = 'no-print';
        bar.style.cssText = 'margin:0 12px 8px 12px;padding:6px 12px;border-radius:8px;background:rgba(245,158,11,0.14);border:1px solid #f59e0b;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;font-size:12px;';
        bar.innerHTML =
            '<span><strong>💾 ' + (restored ? 'Unsaved Draft Auto-Restored' : 'Unsaved Draft Available') + '</strong> ' +
            '<span style="opacity:0.8;">(Saved at ' + (draft.saved_at || 'recently') + ' • ' + (draft.count || 0) + ' fields)</span></span>' +
            '<span style="display:flex;gap:6px;">' +
                '<button type="button" onclick="erpRestoreDraftNow()" style="padding:2px 9px;border-radius:5px;border:1px solid #0284c7;background:#0284c7;color:#fff;font-size:11px;font-weight:700;cursor:pointer;">↺ Re-Apply Draft</button>' +
                '<button type="button" onclick="erpDiscardDraftNow()" style="padding:2px 9px;border-radius:5px;border:1px solid #dc2626;background:rgba(220,38,38,0.12);color:#dc2626;font-size:11px;font-weight:700;cursor:pointer;">🗑 Discard &amp; Fresh Form</button>' +
            '</span>';
        container.insertBefore(bar, container.firstChild);
    }

    function flashDraftSavedToast() {
        var t = document.getElementById('erpDraftSavedPill');
        if (!t) {
            t = document.createElement('div');
            t.id = 'erpDraftSavedPill';
            t.className = 'no-print';
            t.style.cssText = 'position:fixed;bottom:14px;right:16px;z-index:10490;padding:4px 10px;border-radius:999px;background:#0f172a;color:#4ade80;border:1px solid rgba(74,222,128,0.45);font-size:11px;font-weight:700;box-shadow:0 4px 12px rgba(0,0,0,0.3);opacity:0;pointer-events:none;transition:opacity 0.2s ease;';
            t.textContent = '💾 Draft auto-saved';
            document.body.appendChild(t);
        }
        t.style.opacity = '1';
        clearTimeout(t._tm);
        t._tm = setTimeout(function() { t.style.opacity = '0'; }, 1400);
    }

    window.erpClearFormDraft = function(route) {
        clearTimeout(saveTimer);
        saveTimer = null;
        suppressSave = true;
        setTimeout(function() { suppressSave = false; }, 1200);
        var r = normalizeRoute(route || activeRoute);
        var cur = normalizeRoute(activeRoute);
        try {
            if (r) localStorage.removeItem(DRAFT_PREFIX + r);
            if (cur && cur !== r) localStorage.removeItem(DRAFT_PREFIX + cur);
        } catch (e) {}
        var bar = document.getElementById('erpDraftNoticeBar');
        if (bar) bar.remove();
    };

    window.erpRestoreDraftNow = function() {
        var c = document.getElementById('page_show');
        if (!c || !activeRoute) return;
        try {
            var raw = localStorage.getItem(DRAFT_PREFIX + activeRoute);
            if (!raw) return;
            applyFormDraft(c, JSON.parse(raw));
        } catch (e) {}
    };

    window.erpDiscardDraftNow = function() {
        window.erpClearFormDraft(activeRoute);
        if (typeof showPage === 'function' && activeRoute) {
            showPage(activeRoute);
        }
    };

    function scheduleDraftSave(container) {
        if (suppressSave || !activeRoute || !isEntryFormRoute(activeRoute)) return;
        clearTimeout(saveTimer);
        saveTimer = setTimeout(function() {
            if (suppressSave || !activeRoute) return;
            var d = collectFormDraft(container);
            if (!d) return;
            try {
                localStorage.setItem(DRAFT_PREFIX + activeRoute, JSON.stringify(d));
                flashDraftSavedToast();
            } catch (e) {}
        }, 420);
    }

    window.erpInitFormDraft = function(route) {
        var r = normalizeRoute(route);
        activeRoute = r;
        var container = document.getElementById('page_show');
        if (!container || !isEntryFormRoute(r)) return;

        if (getTrackedInputs(container).length < 2) return;

        // 1. Check for existing saved draft (valid for 7 days)
        try {
            var raw = localStorage.getItem(DRAFT_PREFIX + r);
            if (raw) {
                var draft = JSON.parse(raw);
                if (draft && draft.ts && (Date.now() - draft.ts) < 7 * 86400 * 1000) {
                    setTimeout(function() {
                        if (activeRoute !== r) return;
                        applyFormDraft(container, draft, function() {
                            if (activeRoute === r) showDraftBanner(container, r, draft, true);
                        });
                    }, 300);
                } else {
                    localStorage.removeItem(DRAFT_PREFIX + r);
                }
            }
        } catch (e) {}

        // 2. Auto-save on input, change, Select2 change, autocomplete click, and row action buttons
        if (!container._erpDraftBound) {
            container._erpDraftBound = true;
            var onEv = function(ev) {
                if (suppressSave || !activeRoute || !isEntryFormRoute(activeRoute)) return;
                var tg = ev && ev.target;
                if (!tg || (tg.closest && tg.closest('#erpDraftNoticeBar, .dataTables_filter, .dataTables_length'))) return;
                scheduleDraftSave(container);
            };
            container.addEventListener('input', onEv, true);
            container.addEventListener('change', onEv, true);
            container.addEventListener('focusout', onEv, true);
            container.addEventListener('click', function(ev) {
                var tg = ev && ev.target;
                if (!tg || !tg.closest) return;
                if (tg.closest('#erpDraftNoticeBar')) return;
                if (tg.closest('.gp-mode-card')) {
                    setTimeout(function() { scheduleDraftSave(container); }, 120);
                    return;
                }
                var btn = tg.closest('button, a.btn, .rmqc-cell-cp, #moreFields');
                if (btn) {
                    var bType = String(btn.getAttribute('type') || '').toLowerCase();
                    var bMeta = String(btn.id || '') + ' ' + String(btn.textContent || '');
                    if (bType === 'submit' || /\b(save|update|submit|cancel|discard)\b/i.test(bMeta)) return;
                    scheduleDraftSave(container);
                }
            }, true);

            // Also catch Select2 selections (keyboard or mouse) & jQuery-triggered changes
            if (typeof jQuery !== 'undefined') {
                jQuery(container).on('change.erpDraft select2:select.erpDraft', 'input, select, textarea', function() {
                    if (suppressSave || !activeRoute || !isEntryFormRoute(activeRoute)) return;
                    scheduleDraftSave(container);
                });
            }

            // Also catch jQuery UI Autocomplete, Select2, and Gatepass Floating AC selections (rendered in <body>)
            document.addEventListener('click', function(ev) {
                var tg = ev && ev.target;
                if (tg && tg.closest && tg.closest('.ui-autocomplete, .select2-results, .gp-ac-menu')) {
                    setTimeout(function() { scheduleDraftSave(container); }, 180);
                }
            }, true);
        }
    };

    // 3. Auto-clear draft as soon as the form saves successfully via AJAX POST
    if (typeof jQuery !== 'undefined' && !window._erpDraftAjaxClearBound) {
        window._erpDraftAjaxClearBound = true;
        jQuery(document).ajaxSend(function(evt, xhr, settings) {
            if (settings) settings._erpDraftRoute = activeRoute;
        });
        jQuery(document).ajaxSuccess(function(evt, xhr, settings) {
            var reqRoute = (settings && settings._erpDraftRoute) ? settings._erpDraftRoute : activeRoute;
            if (!reqRoute) return;
            var m = String((settings && settings.type) || 'GET').toUpperCase();
            var u = String((settings && settings.url) || '');
            if (m !== 'POST') return;
            if (/Page\/pagename|notifications_json|Ownerai\/|Dwm\/|quick_sticky|poll_now|get_|check_|search|context|preview|autocomp|fetch/i.test(u)) return;
            var txt = String((xhr && xhr.responseText) || '').trim();
            var savedOk = false;
            try {
                var j = JSON.parse(txt);
                if (j && (j.status === 'success' || j.status === 'ok' || j.ok === true)) savedOk = true;
            } catch (e) {
                if (/^(save|saved|update|updated|ok|success|insert|inserted)/i.test(txt) || /saved successfully/i.test(txt)) {
                    savedOk = true;
                }
            }
            if (savedOk) {
                window.erpClearFormDraft(reqRoute);
            }
        });
    }
})();
</script>