<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>

<style>
body{
    margin:0;
    font-family:'Segoe UI', sans-serif;
    background:#0f1015;
}

/* WRAPPER */
.login-wrapper{
    min-height:100vh;
    display:flex;
}

/* LEFT PANEL */
.login-left{
    flex:1;
    padding:60px;
    color:#ffffff;
    display:flex;
    flex-direction:column;
    justify-content:center;

    background:
        linear-gradient(rgba(15,16,21,.95), rgba(15,16,21,.95)),
        url('<?php echo base_url("pic/a.jpeg"); ?>');
    background-size:cover;
    background-position:center;
}

.login-left img{
    max-width:160px;
    margin-bottom:20px;
}

.login-left h2{
    font-size:30px;
    font-weight:700;
    margin-bottom:10px;
    color:#ffffff;
}

.company-tagline{
    font-size:15px;
    margin-bottom:25px;
    color:#f1f3f6;
}

/* SERVICES */
.service-list h4{
    font-size:17px;
    margin-bottom:12px;
    font-weight:700;
    color:#ffffff;
}

.service-list ul{
    padding-left:18px;
    font-size:14px;
}

.service-list li{
    margin-bottom:7px;
    color:#f1f3f6;
}

/* FOOTER */
.company-footer{
    margin-top:35px;
    font-size:14px;
    color:#e4e8ef;
}

/* RIGHT PANEL */
.login-right{
    flex:1;
    display:flex;
    align-items:center;
    justify-content:center;
    background:#0f1015;
}

.login-box{
    background:#1a1b20;
    width:100%;
    max-width:380px;
    padding:40px;
    border-radius:10px;
    border:1px solid #252630;
    box-shadow:0 10px 30px rgba(0,0,0,.35);
    color:#ffffff;
}

.login-box h3{
    font-size:22px;
    font-weight:700;
    margin-bottom:5px;
    color:#ffffff;
}

.login-box p{
    font-size:14px;
    color:#a0aec0;
}

.auth-logo img{
    max-height:60px;
}

.form-group{
    margin-top:15px;
}

label{
    font-size:14px;
    font-weight:600;
    margin-bottom:5px;
    display:block;
    color:#a0aec0;
}

.form-control{
    width:100%;
    height:45px;
    border-radius:6px;
    border:1px solid #2d2e38;
    background:#252630;
    padding:0 12px;
    font-size:14px;
    color:#ffffff;
}
.form-control:focus {
    border-color:#e37209;
    outline:none;
}

.btn-login{
    width:100%;
    height:45px;
    margin-top:25px;
    background:#e37209;
    color:#ffffff;
    font-weight:600;
    border:none;
    border-radius:6px;
    cursor:pointer;
    box-shadow:0 4px 10px rgba(227,114,9,.25);
    transition:background .2s;
}

.btn-login:hover{
    background:#c96205;
}

.error-msg{
    margin-top:10px;
    color:#ff5a5f;
    font-weight:600;
    text-align:center;
}


.login-left img{
    max-width:120px;   /* logo smaller */
    margin-bottom:25px;
}

.brand-line{
    font-size:16px;
    font-weight:600;
    margin-bottom:30px;
    color:#ffffff;
}

.quick-points{
    display:grid;
    grid-template-columns:1fr;
    gap:10px;
    margin-bottom:35px;
    font-size:14px;
}

.quick-points div{
    display:flex;
    align-items:center;
    gap:10px;
    color:#f1f3f6;
}

.quick-points span{
    font-size:16px;
}

.contact-info{
    font-size:14px;
    color:#e4e8ef;
    line-height:1.8;
}

.contact-info div{
    display:flex;
    align-items:center;
    gap:10px;
}



/* MOBILE */
@media(max-width:768px){
    .login-left{
        display:none;
    }
}
</style>


<div class="login-wrapper">

    <!-- LEFT : KEEP CODING -->
    <div class="login-left">

        <!-- LOGO -->
        <img src="<?php echo base_url('pic/keepcoding.png'); ?>" alt="KeepCoding">

        <!-- BRAND -->
        <h2>KeepCoding</h2>
        <div class="brand-line">
            ERP | Software | Website | Digital Marketing | AI
        </div>

        <!-- CORE MESSAGE -->
        <div style="font-size:15px; margin-bottom:25px; color:#f1f3f6;">
            Reliable software solutions designed to manage
            factory operations, people, and processes.
        </div>

        <!-- QUICK POINTS -->
        <div class="quick-points">
            <div><span>✔</span> Digital Marketing, Website & Social Media Setup</div>
            <div><span>✔</span> Company Profile Videos, Training & Process Documentation Videos</div>
            <div><span>✔</span> ERP : HR, Production, Quality, Purchase, Dispatch & Store Maintenance Systems</div>
            <div><span>✔</span> Maintenance, Dispatch & Store Management</div>
            <div><span>✔</span> CRM & Custom Business Software</div>
            <div><span>✔</span> Fully Customized Software</div>
        </div>

        <!-- CONTACT -->
        <div class="contact-info">
            <div>📍 Bhiwadi, Rajasthan</div>
            <div>📞 +91 97999 58768</div>
            <div>✉️ keepcoding2323@gmail.com</div>
            <div>🌐 https://keepcoding.in</div>
        </div>

    </div>



    <!-- RIGHT : LOGIN -->
    <div class="login-right">
        <div class="login-box">

            
            <div class="auth-logo text-center mb-3">
                <img src="<?php if(isset($company[0]['logo'])){ echo base_url($company[0]['logo']); } ?>" alt="">
            </div>
           

            <h3>ERP Login</h3>
            <p>Enter your credentials to continue</p>

            <?php if(isset($msg)){ ?>
                <div class="error-msg"><?php echo $msg; ?></div>
            <?php } ?>

            <form action="<?php echo base_url('index.php/Welcome/login'); ?>" method="post">

                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" class="form-control" required autofocus>
                </div>

                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>

                <button type="submit" class="btn-login">Sign In</button>
            </form>

        </div>
    </div>

</div>

