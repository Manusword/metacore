<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$comp_name = !empty($company[0]['full_name']) ? $company[0]['full_name'] : 'Metalcore Industries';
$comp_logo = !empty($company[0]['logo']) ? base_url($company[0]['logo']) : '';
$comp_city = !empty($company[0]['city']) ? $company[0]['city'] : 'Khushkhera, Rajasthan';
?>
<style>
    *, *::before, *::after { box-sizing: border-box; }
    html, body {
        margin: 0; padding: 0; height: 100%;
        font-family: 'Segoe UI', system-ui, -apple-system, Roboto, Arial, sans-serif;
        background: #0b0d12; color: #e2e8f0;
        overflow-x: hidden;
    }

    .mc-login-wrap {
        min-height: 100vh;
        display: flex;
        position: relative;
        overflow: hidden;
        background: #0b0d12;
    }
    /* Flip bg horizontally so the orange wire rope spool sits clearly on the LEFT/CENTER (NOT hidden behind the login form!) */
    .mc-login-wrap::before {
        content: "";
        position: fixed; inset: 0; z-index: 0;
        background: url('<?php echo base_url("pic/login_rope_spool_bg.jpg"); ?>') center center / cover no-repeat;
        transform: scaleX(-1);
        pointer-events: none;
    }
    .mc-login-wrap::after {
        content: "";
        position: fixed; inset: 0; z-index: 0;
        background: linear-gradient(90deg, rgba(11, 13, 18, 0.58) 0%, rgba(11, 13, 18, 0.16) 46%, rgba(11, 13, 18, 0.72) 100%);
        pointer-events: none;
    }

    /* ================= LEFT BRAND / HERO PANEL ================= */
    .mc-hero {
        flex: 1.25;
        position: relative; z-index: 1;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        padding: 46px 56px;
        overflow: hidden;
        background: transparent;
    }

    .mc-hero::before {
        content: "";
        position: absolute; inset: 0;
        background-image:
            linear-gradient(rgba(255,255,255,0.03) 1px, transparent 1px),
            linear-gradient(90deg, rgba(255,255,255,0.03) 1px, transparent 1px);
        background-size: 38px 38px;
        pointer-events: none;
    }

    .mc-hero-inner { position: relative; z-index: 2; }

    .mc-brand-row {
        display: flex; align-items: center; gap: 14px; margin-bottom: 34px;
    }
    .mc-brand-badge {
        display: inline-flex; align-items: center; gap: 6px;
        padding: 5px 12px; border-radius: 999px;
        background: rgba(227, 114, 9, 0.16);
        border: 1px solid rgba(227, 114, 9, 0.42);
        color: #fb923c; font-size: 11px; font-weight: 700; letter-spacing: 0.6px; text-transform: uppercase;
    }
    .mc-brand-dot {
        width: 7px; height: 7px; border-radius: 50%; background: #f97316;
        box-shadow: 0 0 8px #f97316;
    }

    .mc-hero-title {
        font-size: clamp(28px, 3vw, 40px);
        font-weight: 800; line-height: 1.14;
        color: #ffffff; margin: 0 0 14px;
        letter-spacing: -0.5px;
    }
    .mc-hero-title span {
        background: linear-gradient(90deg, #f97316, #fbbf24);
        -webkit-background-clip: text; -webkit-text-fill-color: transparent;
    }
    .mc-hero-sub {
        font-size: 15px; line-height: 1.55;
        color: #cbd5e1; max-width: 540px; margin: 0 0 30px;
    }

    /* Feature Grid */
    .mc-feat-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px; max-width: 580px;
    }
    .mc-feat-card {
        display: flex; align-items: flex-start; gap: 11px;
        padding: 13px 14px; border-radius: 10px;
        background: rgba(255, 255, 255, 0.045);
        border: 1px solid rgba(255, 255, 255, 0.08);
        backdrop-filter: blur(6px);
        transition: border-color 0.2s ease, transform 0.2s ease;
    }
    .mc-feat-card:hover {
        border-color: rgba(249, 115, 22, 0.45);
        transform: translateY(-2px);
    }
    .mc-feat-ico {
        width: 34px; height: 34px; border-radius: 8px; flex-shrink: 0;
        display: flex; align-items: center; justify-content: center;
        font-size: 16px;
        background: rgba(227, 114, 9, 0.16);
        border: 1px solid rgba(227, 114, 9, 0.3);
    }
    .mc-feat-card b { display: block; font-size: 13px; color: #f8fafc; margin-bottom: 2px; }
    .mc-feat-card small { display: block; font-size: 11.5px; color: #94a3b8; line-height: 1.35; }

    /* Partner Footer */
    .mc-hero-foot {
        position: relative; z-index: 2;
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px;
        padding-top: 22px; margin-top: 28px;
        border-top: 1px solid rgba(255, 255, 255, 0.09);
        font-size: 12px; color: #94a3b8;
    }
    .mc-kc-brand { display: flex; align-items: center; gap: 10px; }
    .mc-kc-brand img { height: 26px; width: auto; object-fit: contain; opacity: 0.92; }
    .mc-kc-contact { display: flex; flex-wrap: wrap; gap: 14px; }
    .mc-kc-contact a { color: #cbd5e1; text-decoration: none; }
    .mc-kc-contact a:hover { color: #fb923c; }

    /* ================= RIGHT AUTH PANEL ================= */
    .mc-auth-side {
        flex: 0.85;
        position: relative; z-index: 1;
        display: flex; align-items: center; justify-content: center;
        padding: 36px 28px;
        background: transparent;
    }

    .mc-auth-card {
        width: 100%; max-width: 400px;
        text-align: center;
        background: rgba(17, 20, 27, 0.86);
        backdrop-filter: blur(14px);
        -webkit-backdrop-filter: blur(14px);
        border: 1px solid rgba(255, 255, 255, 0.14);
        border-top: 4px solid #e37209;
        border-radius: 14px;
        padding: 32px 32px 26px;
        box-shadow: 0 24px 60px rgba(0, 0, 0, 0.55);
    }

    .mc-auth-card form { text-align: left; }

    .mc-logo-wrap {
        display: inline-flex; align-items: center; justify-content: center;
        margin: 0 auto 16px; padding: 8px 16px;
        border-radius: 10px;
        background: rgba(255, 255, 255, 0.96);
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.18);
    }
    .mc-logo-wrap img { max-height: 48px; max-width: 165px; width: auto; height: auto; object-fit: contain; display: block; }

    .mc-auth-title {
        text-align: center; font-size: 22px; font-weight: 800;
        color: #f8fafc; margin: 0 0 4px;
    }
    .mc-auth-sub {
        text-align: center; font-size: 13px; color: #94a3b8;
        margin: 0 0 24px;
    }

    .mc-alert-err {
        display: flex; align-items: center; gap: 8px;
        padding: 10px 13px; border-radius: 8px; margin-bottom: 18px;
        background: rgba(239, 68, 68, 0.14);
        border: 1px solid rgba(239, 68, 68, 0.45);
        color: #fca5a5; font-size: 12.5px; font-weight: 600;
    }

    .mc-field { margin-bottom: 16px; }
    .mc-field label {
        display: block; font-size: 12px; font-weight: 700;
        color: #cbd5e1; margin-bottom: 6px; letter-spacing: 0.3px;
    }
    .mc-inp-wrap { position: relative; }
    .mc-inp-ico {
        position: absolute; left: 13px; top: 50%; transform: translateY(-50%);
        font-size: 15px; opacity: 0.65; pointer-events: none;
    }
    .mc-inp {
        width: 100%; height: 46px;
        padding: 0 42px 0 40px;
        border-radius: 9px;
        border: 1px solid #2b3242;
        background: #0d1016;
        color: #f8fafc; font-size: 14px; font-weight: 500;
        outline: none; transition: border-color 0.18s ease, box-shadow 0.18s ease;
    }
    .mc-inp:focus {
        border-color: #e37209;
        box-shadow: 0 0 0 3px rgba(227, 114, 9, 0.22);
    }
    .mc-eye-btn {
        position: absolute; right: 10px; top: 50%; transform: translateY(-50%);
        background: transparent; border: none; color: #94a3b8;
        cursor: pointer; font-size: 16px; padding: 4px 6px; line-height: 1;
    }
    .mc-eye-btn:hover { color: #f8fafc; }

    .mc-submit {
        width: 100%; height: 47px; margin-top: 8px;
        border: none; border-radius: 9px; cursor: pointer;
        background: linear-gradient(135deg, #e37209, #f59e0b);
        color: #ffffff; font-size: 14.5px; font-weight: 800; letter-spacing: 0.3px;
        box-shadow: 0 8px 22px rgba(227, 114, 9, 0.34);
        transition: transform 0.15s ease, filter 0.15s ease;
    }
    .mc-submit:hover { filter: brightness(1.06); transform: translateY(-1px); }
    .mc-submit:active { transform: translateY(0); }

    .mc-trust {
        display: flex; align-items: center; justify-content: center; gap: 14px;
        margin-top: 22px; padding-top: 16px;
        border-top: 1px solid rgba(255, 255, 255, 0.08);
        font-size: 11px; color: #94a3b8; font-weight: 600;
    }

    /* Light-Theme Clean Support (Keep spool bg visible!) */
    html[data-theme="light"] .mc-auth-side {
        background: transparent;
    }
    html[data-theme="light"] .mc-auth-card {
        background: #ffffff;
        border-color: #cbd5e1;
        border-top: 4px solid #e37209;
        box-shadow: 0 18px 46px rgba(15, 23, 42, 0.12);
    }
    html[data-theme="light"] .mc-auth-title { color: #0f172a; }
    html[data-theme="light"] .mc-auth-sub { color: #475569; }
    html[data-theme="light"] .mc-field label { color: #334155; }
    html[data-theme="light"] .mc-inp {
        background: #f8fafc; border-color: #cbd5e1; color: #0f172a;
    }
    html[data-theme="light"] .mc-inp:focus { background: #ffffff; }
    html[data-theme="light"] .mc-trust { border-top-color: #e2e8f0; color: #64748b; }
    html[data-theme="light"] .mc-alert-err { background: #fee2e2; border-color: #fca5a5; color: #991b1b; }

    /* Responsive */
    @media (max-width: 960px) {
        .mc-hero { display: none; }
        .mc-auth-side { flex: 1; padding: 20px; }
        .mc-auth-card { padding: 28px 22px 24px; }
    }
</style>

<div class="mc-login-wrap">

    <!-- LEFT: INDUSTRIAL BRAND HERO PANEL -->
    <div class="mc-hero">
        <div class="mc-hero-inner">
            <div class="mc-brand-row">
                <span class="mc-brand-badge"><span class="mc-brand-dot"></span> <?php echo htmlspecialchars($comp_name); ?></span>
                <span style="font-size:12px; color:#94a3b8;">📍 <?php echo htmlspecialchars($comp_city); ?></span>
            </div>

            <h1 class="mc-hero-title">
                Smart ERP for <span>Wire Rope &amp; Strand</span> Manufacturing
            </h1>
            <p class="mc-hero-sub">
                End-to-end control from RM Wire inward &amp; Bobbin Winding to Stranding, Rope Closing,
                QC Test Certificates, ISO 9001:2015 Compliance, Dispatch &amp; AI Telegram Automation.
            </p>

            <div class="mc-feat-grid">
                <div class="mc-feat-card">
                    <div class="mc-feat-ico">⚙️</div>
                    <div>
                        <b>Production &amp; OEE</b>
                        <small>Winding, Stranding, Rope Closing &amp; live scrap Pareto</small>
                    </div>
                </div>
                <div class="mc-feat-card">
                    <div class="mc-feat-ico">🔬</div>
                    <div>
                        <b>QC &amp; Test Certificates</b>
                        <small>RM inspection, spool testing, lot traceability &amp; TC</small>
                    </div>
                </div>
                <div class="mc-feat-card">
                    <div class="mc-feat-ico">🏛</div>
                    <div>
                        <b>ISO 9001:2015 QMS</b>
                        <small>Controlled docs, calibration, 5S audits &amp; CAPA</small>
                    </div>
                </div>
                <div class="mc-feat-card">
                    <div class="mc-feat-ico">📦</div>
                    <div>
                        <b>FIFO Store &amp; Dispatch</b>
                        <small>Stock age alerts, schedule vs supply &amp; GST hub</small>
                    </div>
                </div>
                <div class="mc-feat-card">
                    <div class="mc-feat-ico">👥</div>
                    <div>
                        <b>HR 360° &amp; Payroll</b>
                        <small>Attendance matrix, skills, incentives &amp; training</small>
                    </div>
                </div>
                <div class="mc-feat-card">
                    <div class="mc-feat-ico">🤖</div>
                    <div>
                        <b>AI Telegram Bots</b>
                        <small>Scan invoices, registers &amp; create dispatches via chat</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="mc-hero-foot">
            <div class="mc-kc-brand">
                <img src="<?php echo base_url('pic/keepcoding.png'); ?>" alt="KeepCoding">
                <span>Powered by <strong style="color:#f8fafc;">KeepCoding</strong> • ERP | Software | AI</span>
            </div>
            <div class="mc-kc-contact">
                <a href="tel:+919799958768">📞 +91 97999 58768</a>
                <a href="mailto:keepcoding2323@gmail.com">✉️ keepcoding2323@gmail.com</a>
                <a href="https://keepcoding.in" target="_blank" rel="noopener">🌐 keepcoding.in</a>
            </div>
        </div>
    </div>

    <!-- RIGHT: LOGIN AUTH PANEL -->
    <div class="mc-auth-side">
        <div class="mc-auth-card">
            <?php if ($comp_logo !== ''): ?>
            <div class="mc-logo-wrap">
                <img src="<?php echo htmlspecialchars($comp_logo); ?>" alt="<?php echo htmlspecialchars($comp_name); ?>">
            </div>
            <?php endif; ?>

            <h2 class="mc-auth-title">Welcome Back</h2>
            <p class="mc-auth-sub">Sign in to <strong><?php echo htmlspecialchars($comp_name); ?></strong> ERP</p>

            <?php if (!empty($msg)): ?>
                <div class="mc-alert-err">
                    <span>⚠️</span>
                    <span><?php echo htmlspecialchars($msg); ?></span>
                </div>
            <?php endif; ?>

            <form action="<?php echo base_url('index.php/Welcome/login'); ?>" method="post" autocomplete="on">
                <div class="mc-field">
                    <label for="mc_user">Username</label>
                    <div class="mc-inp-wrap">
                        <span class="mc-inp-ico">👤</span>
                        <input type="text" id="mc_user" name="username" class="mc-inp" placeholder="Enter your username" required autofocus>
                    </div>
                </div>

                <div class="mc-field">
                    <label for="mc_pass">Password</label>
                    <div class="mc-inp-wrap">
                        <span class="mc-inp-ico">🔒</span>
                        <input type="password" id="mc_pass" name="password" class="mc-inp" placeholder="Enter your password" required>
                        <button type="button" class="mc-eye-btn" id="mcEyeBtn" onclick="mcTogglePass()" title="Show / Hide Password">👁</button>
                    </div>
                </div>

                <button type="submit" class="mc-submit">Sign In →</button>
            </form>

            <div class="mc-trust">
                <span>🛡 Secure Session</span>
                <span>•</span>
                <span>Role-Based Access</span>
                <span>•</span>
                <span>ISO Ready</span>
            </div>
        </div>
    </div>

</div>

<script>
function mcTogglePass() {
    var inp = document.getElementById('mc_pass');
    var btn = document.getElementById('mcEyeBtn');
    if (!inp) return;
    if (inp.type === 'password') {
        inp.type = 'text';
        if (btn) btn.textContent = '🙈';
    } else {
        inp.type = 'password';
        if (btn) btn.textContent = '👁';
    }
}
</script>
