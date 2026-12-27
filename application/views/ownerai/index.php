<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$h_score = intval($health_score ?? 0);
$h_tone  = (string)($health_tone ?? 'amber');
$h_label = (string)($health_label ?? 'Dhyan Dein');
$comp_name = (string)($company['full_name'] ?? 'Metalcore Industries');
$comp_loc  = trim(((string)($company['city'] ?? '')) . (!empty($company['state']) ? ', ' . (string)$company['state'] : ''));
$ai_cfg_ok = !empty($ai_status['configured']);
$ai_prov   = strtoupper((string)($ai_status['provider'] ?? 'GEMINI'));
$ai_mod    = (string)($ai_status['model'] ?? 'gemini-3.1-flash-lite');
$today_key = (string)($today ?? date('Y-m-d'));

$tone_color = ($h_tone === 'green') ? 'var(--erp-green)' : (($h_tone === 'red') ? 'var(--erp-red)' : 'var(--erp-amber)');
$tone_soft  = ($h_tone === 'green') ? 'var(--erp-green-soft)' : (($h_tone === 'red') ? 'var(--erp-red-soft)' : 'var(--erp-amber-soft)');
$ring_hex   = ($h_tone === 'green') ? '#10b981' : (($h_tone === 'red') ? '#ef4444' : '#f59e0b');
$ring_circ  = 2 * M_PI * 42;
$ring_off   = round($ring_circ * (1 - ($h_score / 100)), 2);

$crit_cnt = 0;
$high_cnt = 0;
foreach ($priority_actions as $pa) {
    if (($pa['priority'] ?? '') === 'critical') $crit_cnt++;
    elseif (($pa['priority'] ?? '') === 'high') $high_cnt++;
}
?>
<style>
.oai-wrap { color: var(--erp-text); padding-bottom: 32px; max-width: 1460px; margin: 0 auto; }

/* Hero / Health Banner */
.oai-hero {
    background: var(--erp-surface);
    border: 1px solid var(--erp-border);
    border-top: 4px solid #e37209;
    border-radius: 14px;
    padding: 18px 20px;
    margin-bottom: 16px;
    box-shadow: var(--erp-shadow);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 18px;
    flex-wrap: wrap;
}
.oai-hero-left { display: flex; align-items: center; gap: 18px; flex: 1; min-width: 280px; }
.oai-gauge { position: relative; width: 100px; height: 100px; flex-shrink: 0; }
.oai-gauge svg { width: 100px; height: 100px; transform: rotate(-90deg); }
.oai-gauge-track { fill: none; stroke: var(--erp-border); stroke-width: 9; }
.oai-gauge-fill  { fill: none; stroke-width: 9; stroke-linecap: round; transition: stroke-dashoffset .6s ease; }
.oai-gauge-center {
    position: absolute; inset: 0;
    display: flex; flex-direction: column; align-items: center; justify-content: center;
    line-height: 1.05;
}
.oai-gauge-num { font-size: 24px; font-weight: 900; color: var(--erp-text-strong); }
.oai-gauge-sub { font-size: 9.5px; font-weight: 700; text-transform: uppercase; color: var(--erp-text-muted); letter-spacing: .5px; }

.oai-hero-title { margin: 0; font-size: 20px; font-weight: 800; color: var(--erp-text-strong); display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
.oai-hero-sub { margin: 4px 0 8px; font-size: 12.5px; color: var(--erp-text-muted); }
.oai-pill {
    display: inline-flex; align-items: center; gap: 5px;
    padding: 3px 10px; border-radius: 999px;
    font-size: 11px; font-weight: 800; letter-spacing: .2px;
}
.oai-pill.green { background: var(--erp-green-soft); color: var(--erp-green); }
.oai-pill.amber { background: var(--erp-amber-soft); color: var(--erp-amber); }
.oai-pill.red   { background: var(--erp-red-soft); color: var(--erp-red); }
.oai-pill.info  { background: var(--erp-cyan-soft); color: var(--erp-cyan); }
.oai-pill.muted { background: var(--erp-surface-2); color: var(--erp-text-muted); border: 1px solid var(--erp-border); }

.oai-hero-actions { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
.oai-btn {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 7px 13px; border-radius: 9px; font-size: 12px; font-weight: 700;
    border: 1px solid var(--erp-border-strong);
    background: var(--erp-surface-2); color: var(--erp-text-strong) !important;
    text-decoration: none !important; cursor: pointer; transition: all .15s ease;
}
.oai-btn:hover { border-color: #e37209; color: var(--erp-accent-text) !important; transform: translateY(-1px); }
.oai-btn.primary { background: #e37209; border-color: #e37209; color: #ffffff !important; }
.oai-btn.primary:hover { background: #c96206; border-color: #c96206; color: #ffffff !important; }

/* Section Cards */
.oai-card {
    background: var(--erp-surface);
    border: 1px solid var(--erp-border);
    border-radius: 14px;
    padding: 16px 18px;
    margin-bottom: 16px;
    box-shadow: var(--erp-shadow);
}
.oai-sec-head {
    display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap;
    margin-bottom: 13px; padding-bottom: 9px; border-bottom: 1px solid var(--erp-border);
}
.oai-sec-title { margin: 0; font-size: 15px; font-weight: 800; color: var(--erp-text-strong); display: flex; align-items: center; gap: 7px; }
.oai-sec-hint  { font-size: 11.5px; color: var(--erp-text-muted); }

/* 6 Traffic-Light Pillar Grid */
.oai-pillars {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 13px;
    margin-bottom: 16px;
}
@media (max-width: 1100px) { .oai-pillars { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 680px)  { .oai-pillars { grid-template-columns: 1fr; } }

.oai-pillar {
    background: var(--erp-surface);
    border: 1px solid var(--erp-border);
    border-left: 4px solid var(--erp-border-strong);
    border-radius: 12px;
    padding: 14px 15px;
    box-shadow: var(--erp-shadow);
    display: flex; flex-direction: column; justify-content: space-between;
    transition: transform .15s ease, border-color .15s ease;
}
.oai-pillar:hover { transform: translateY(-2px); }
.oai-pillar.tone-green { border-left-color: #10b981; }
.oai-pillar.tone-amber { border-left-color: #f59e0b; }
.oai-pillar.tone-red   { border-left-color: #ef4444; }

.oai-p-top { display: flex; align-items: flex-start; justify-content: space-between; gap: 8px; margin-bottom: 8px; }
.oai-p-name { font-size: 13.5px; font-weight: 800; color: var(--erp-text-strong); display: flex; align-items: center; gap: 6px; }
.oai-p-sub  { font-size: 11px; color: var(--erp-text-muted); margin-top: 1px; }
.oai-p-val  { font-size: 18px; font-weight: 900; color: var(--erp-text-strong); margin: 4px 0 7px; }
.oai-p-list { list-style: none; padding: 0; margin: 0 0 9px; font-size: 11.5px; color: var(--erp-text); }
.oai-p-list li { padding: 2px 0; display: flex; align-items: center; gap: 5px; }
.oai-p-list li::before { content: "•"; color: #e37209; font-weight: 900; }
.oai-p-plain {
    font-size: 11.5px; line-height: 1.45; color: var(--erp-text-muted);
    background: var(--erp-surface-2); border-radius: 8px; padding: 7px 9px; margin-bottom: 10px;
}
.oai-p-foot { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
.oai-p-bar-wrap { flex: 1; height: 6px; background: var(--erp-surface-2); border-radius: 999px; overflow: hidden; }
.oai-p-bar { height: 100%; border-radius: 999px; }

/* Priority Actions Grid */
.oai-actions-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 11px;
}
@media (max-width: 860px) { .oai-actions-grid { grid-template-columns: 1fr; } }

.oai-act-item {
    background: var(--erp-surface-2);
    border: 1px solid var(--erp-border);
    border-left: 4px solid #e37209;
    border-radius: 11px;
    padding: 12px 14px;
    display: flex; align-items: flex-start; justify-content: space-between; gap: 12px;
}
.oai-act-item.p-critical { border-left-color: #ef4444; }
.oai-act-item.p-high     { border-left-color: #f59e0b; }
.oai-act-item.p-medium   { border-left-color: #0ea5e9; }

.oai-act-title { font-size: 13px; font-weight: 800; color: var(--erp-text-strong); margin: 3px 0 4px; }
.oai-act-desc  { font-size: 12px; color: var(--erp-text-muted); line-height: 1.45; margin-bottom: 6px; }
.oai-act-impact {
    display: inline-block; font-size: 11px; font-weight: 800;
    color: var(--erp-text-strong); background: var(--erp-surface);
    border: 1px solid var(--erp-border); border-radius: 6px; padding: 2px 8px;
}

/* On-Demand AI Decision Advisor */
.oai-preset-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 9px;
    margin-bottom: 12px;
}
@media (max-width: 960px) { .oai-preset-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 600px) { .oai-preset-grid { grid-template-columns: 1fr; } }

.oai-qbtn {
    text-align: left;
    background: var(--erp-surface-2);
    border: 1px solid var(--erp-border-strong);
    color: var(--erp-text-strong);
    border-radius: 10px;
    padding: 10px 12px;
    font-size: 12.5px;
    font-weight: 700;
    cursor: pointer;
    transition: all .15s ease;
    display: flex; align-items: center; justify-content: space-between; gap: 8px;
}
.oai-qbtn:hover { border-color: #e37209; color: var(--erp-accent-text); background: var(--erp-surface); }
.oai-qbtn.active { border-color: #e37209; background: var(--erp-surface); box-shadow: 0 0 0 2px rgba(227, 114, 9, 0.18); }
.oai-qbtn:disabled { opacity: .6; cursor: wait; }

.oai-ask-row { display: flex; gap: 8px; margin-bottom: 14px; flex-wrap: wrap; }
.oai-input {
    flex: 1; min-width: 220px;
    background: var(--erp-surface-2);
    border: 1px solid var(--erp-border-strong);
    color: var(--erp-text-strong);
    border-radius: 10px;
    padding: 9px 13px;
    font-size: 13px;
}
.oai-input:focus { outline: none; border-color: #e37209; }

.oai-ai-output {
    background: var(--erp-surface-2);
    border: 1px solid var(--erp-border);
    border-radius: 12px;
    padding: 15px 17px;
    min-height: 120px;
}
.oai-ai-meta {
    display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap;
    margin-bottom: 10px; padding-bottom: 8px; border-bottom: 1px solid var(--erp-border);
}
.oai-md { font-size: 13px; line-height: 1.65; color: var(--erp-text); }
.oai-md h3, .oai-md h4 {
    font-size: 14px; font-weight: 800; color: var(--erp-text-strong);
    margin: 12px 0 6px; padding-bottom: 3px; border-bottom: 1px dashed var(--erp-border);
}
.oai-md h3:first-child, .oai-md h4:first-child { margin-top: 0; }
.oai-md ul, .oai-md ol { margin: 5px 0 10px; padding-left: 20px; }
.oai-md li { margin-bottom: 4px; }
.oai-md strong { color: var(--erp-text-strong); font-weight: 800; }
.oai-md blockquote {
    margin: 8px 0; padding: 8px 12px; border-left: 3px solid #e37209;
    background: var(--erp-surface); border-radius: 6px; color: var(--erp-text-strong);
}

/* Daily Routine 3-Column Checklist */
.oai-routine-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 13px;
}
@media (max-width: 980px) { .oai-routine-grid { grid-template-columns: 1fr; } }

.oai-slot {
    background: var(--erp-surface-2);
    border: 1px solid var(--erp-border);
    border-radius: 12px;
    padding: 13px 14px;
}
.oai-slot-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 6px; }
.oai-slot-time { font-size: 11px; font-weight: 800; text-transform: uppercase; color: #e37209; letter-spacing: .4px; }
.oai-slot-title { font-size: 14px; font-weight: 800; color: var(--erp-text-strong); margin-bottom: 4px; }
.oai-slot-goal { font-size: 11.5px; color: var(--erp-text-muted); margin-bottom: 10px; line-height: 1.4; }
.oai-step {
    background: var(--erp-surface);
    border: 1px solid var(--erp-border);
    border-radius: 9px;
    padding: 9px 10px;
    margin-bottom: 8px;
    display: flex; align-items: flex-start; gap: 9px;
}
.oai-step.done { opacity: .72; }
.oai-step.done .oai-step-t { text-decoration: line-through; }
.oai-step input[type="checkbox"] { width: 16px; height: 16px; margin-top: 2px; accent-color: #e37209; cursor: pointer; flex-shrink: 0; }
.oai-step-body { flex: 1; min-width: 0; }
.oai-step-t { font-size: 12px; font-weight: 700; color: var(--erp-text-strong); line-height: 1.35; }
.oai-step-h { font-size: 11px; color: var(--erp-text-muted); margin-top: 2px; }
.oai-step-link {
    display: inline-block; margin-top: 5px; font-size: 11px; font-weight: 800;
    color: #e37209; text-decoration: none !important; cursor: pointer;
}
.oai-step-link:hover { text-decoration: underline !important; }
</style>

<div class="oai-wrap">

    <!-- 1. HERO: FACTORY HEALTH SCORE & QUICK NAVIGATION -->
    <div class="oai-hero">
        <div class="oai-hero-left">
            <div class="oai-gauge" title="Composite Wire Rope & Strand Factory Health Score">
                <svg viewBox="0 0 100 100">
                    <circle class="oai-gauge-track" cx="50" cy="50" r="42"></circle>
                    <circle class="oai-gauge-fill" cx="50" cy="50" r="42"
                            stroke="<?php echo $ring_hex; ?>"
                            stroke-dasharray="<?php echo round($ring_circ, 2); ?>"
                            stroke-dashoffset="<?php echo $ring_off; ?>"></circle>
                </svg>
                <div class="oai-gauge-center">
                    <span class="oai-gauge-num"><?php echo $h_score; ?></span>
                    <span class="oai-gauge-sub">/ 100</span>
                </div>
            </div>
            <div>
                <h4 class="oai-hero-title">
                    🧭 Owner Command &amp; Decision Center
                    <span class="oai-pill <?php echo htmlspecialchars($h_tone, ENT_QUOTES, 'UTF-8'); ?>">
                        ● <?php echo htmlspecialchars($h_label, ENT_QUOTES, 'UTF-8'); ?>
                    </span>
                </h4>
                <p class="oai-hero-sub">
                    <strong><?php echo htmlspecialchars($comp_name, ENT_QUOTES, 'UTF-8'); ?></strong><?php echo $comp_loc !== '' ? ' (' . htmlspecialchars($comp_loc, ENT_QUOTES, 'UTF-8') . ')' : ''; ?>
                    &nbsp;•&nbsp; Wire Rope &amp; Strand AI Co-Pilot &nbsp;•&nbsp; Live as of <?php echo htmlspecialchars((string)($as_of ?? ''), ENT_QUOTES, 'UTF-8'); ?>
                </p>
                <div style="display:flex; gap:7px; flex-wrap:wrap;">
                    <span class="oai-pill <?php echo $crit_cnt > 0 ? 'red' : 'green'; ?>">
                        <?php echo $crit_cnt > 0 ? ('🚨 ' . ind_num($crit_cnt) . ' Turant Action') : '✅ 0 Critical Blockers'; ?>
                    </span>
                    <?php if ($high_cnt > 0): ?>
                        <span class="oai-pill amber">⚠️ <?php echo ind_num($high_cnt); ?> Aaj Karein</span>
                    <?php endif; ?>
                    <span class="oai-pill <?php echo $ai_cfg_ok ? 'info' : 'muted'; ?>">
                        <?php echo $ai_cfg_ok ? ('🤖 AI Ready: ' . htmlspecialchars($ai_prov . ' / ' . $ai_mod, ENT_QUOTES, 'UTF-8')) : '⚡ AI Offline Mode (Smart Live Brief Ready)'; ?>
                    </span>
                </div>
            </div>
        </div>
        <div class="oai-hero-actions">
            <a href="javascript:void(0)" class="oai-btn" onclick="showPage('Traceability/index')">🔗 Traceability</a>
            <a href="javascript:void(0)" class="oai-btn" onclick="showPage('Datahealth/index')">🩺 Data Health</a>
            <a href="javascript:void(0)" class="oai-btn" onclick="showPage('Welcome/factory_dashboard')">📊 Factory KPIs</a>
            <button type="button" class="oai-btn primary" onclick="showPage('Ownerai/index')">↻ Refresh Live</button>
        </div>
    </div>

    <!-- 2. SIX TRAFFIC-LIGHT PILLAR CARDS -->
    <div class="oai-pillars">
        <?php foreach ($pillars as $p):
            $ptone = (string)($p['tone'] ?? 'amber');
            $pbar  = ($ptone === 'green') ? '#10b981' : (($ptone === 'red') ? '#ef4444' : '#f59e0b');
        ?>
            <div class="oai-pillar tone-<?php echo htmlspecialchars($ptone, ENT_QUOTES, 'UTF-8'); ?>">
                <div>
                    <div class="oai-p-top">
                        <div>
                            <div class="oai-p-name"><?php echo $p['icon']; ?> <?php echo htmlspecialchars((string)$p['title'], ENT_QUOTES, 'UTF-8'); ?></div>
                            <div class="oai-p-sub"><?php echo htmlspecialchars((string)$p['subtitle'], ENT_QUOTES, 'UTF-8'); ?></div>
                        </div>
                        <span class="oai-pill <?php echo htmlspecialchars($ptone, ENT_QUOTES, 'UTF-8'); ?>">
                            <?php echo htmlspecialchars((string)$p['status_label'], ENT_QUOTES, 'UTF-8'); ?> • <?php echo intval($p['score']); ?>
                        </span>
                    </div>
                    <div class="oai-p-val"><?php echo htmlspecialchars((string)$p['headline'], ENT_QUOTES, 'UTF-8'); ?></div>
                    <ul class="oai-p-list">
                        <?php foreach ($p['sub_metrics'] as $sm): ?>
                            <li><?php echo htmlspecialchars((string)$sm, ENT_QUOTES, 'UTF-8'); ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <div class="oai-p-plain"><?php echo htmlspecialchars((string)$p['plain_summary'], ENT_QUOTES, 'UTF-8'); ?></div>
                </div>
                <div class="oai-p-foot">
                    <div class="oai-p-bar-wrap">
                        <div class="oai-p-bar" style="width:<?php echo max(6, intval($p['score'])); ?>%; background:<?php echo $pbar; ?>;"></div>
                    </div>
                    <a href="javascript:void(0)" class="oai-btn" style="padding:4px 10px; font-size:11px;" onclick="showPage('<?php echo htmlspecialchars((string)$p['route'], ENT_QUOTES, 'UTF-8'); ?>')">
                        <?php echo htmlspecialchars((string)$p['cta_label'], ENT_QUOTES, 'UTF-8'); ?> →
                    </a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- 3. "AAJ SABSE PEHLE KYA KAREIN?" TOP PRIORITY ACTIONS -->
    <div class="oai-card">
        <div class="oai-sec-head">
            <h5 class="oai-sec-title">🎯 Aaj Sabse Pehle Kya Karein? <span class="oai-pill muted"><?php echo ind_num(count($priority_actions)); ?> Live Actions</span></h5>
            <span class="oai-sec-hint">Auto-ranked from live ERP data (RM QC, Breakdowns, Urgent Orders, PO Approvals, Scrap &amp; Low RM Stock)</span>
        </div>

        <?php if (empty($priority_actions)): ?>
            <div style="background:var(--erp-green-soft); color:var(--erp-green); border-radius:10px; padding:16px; text-align:center; font-weight:800; font-size:13.5px;">
                🎉 Aaj Koi Critical Blocker Nahi Hai! Sab Departments Smooth Chal Rahe Hain.
            </div>
        <?php else: ?>
            <div class="oai-actions-grid">
                <?php foreach ($priority_actions as $act):
                    $pr = (string)($act['priority'] ?? 'medium');
                    $pill_cls = ($pr === 'critical') ? 'red' : (($pr === 'high') ? 'amber' : 'info');
                ?>
                    <div class="oai-act-item p-<?php echo htmlspecialchars($pr, ENT_QUOTES, 'UTF-8'); ?>">
                        <div style="flex:1; min-width:0;">
                            <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
                                <span style="font-size:16px;"><?php echo $act['icon']; ?></span>
                                <span class="oai-pill <?php echo $pill_cls; ?>"><?php echo htmlspecialchars((string)$act['badge'], ENT_QUOTES, 'UTF-8'); ?></span>
                                <span class="oai-act-impact"><?php echo htmlspecialchars((string)$act['impact_label'], ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                            <div class="oai-act-title"><?php echo htmlspecialchars((string)$act['title'], ENT_QUOTES, 'UTF-8'); ?></div>
                            <div class="oai-act-desc"><?php echo htmlspecialchars((string)$act['detail'], ENT_QUOTES, 'UTF-8'); ?></div>
                        </div>
                        <div style="flex-shrink:0; align-self:center;">
                            <a href="javascript:void(0)" class="oai-btn primary" style="white-space:nowrap;"
                               onclick="showPage('<?php echo htmlspecialchars((string)$act['route'], ENT_QUOTES, 'UTF-8'); ?>')">
                                <?php echo htmlspecialchars((string)$act['btn_text'], ENT_QUOTES, 'UTF-8'); ?>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- 4. ON-DEMAND AI DECISION ADVISOR (STRICTLY BUTTON-TRIGGERED AJAX) -->
    <div class="oai-card">
        <div class="oai-sec-head">
            <div>
                <h5 class="oai-sec-title">🤖 Owner AI Decision Advisor <span class="oai-pill info">On-Demand • Hinglish / English</span></h5>
                <div class="oai-sec-hint">Kisi bhi button par click karein ya apna sawaal poochein — live factory database (orders, plans, RM stock, QC, scrap, cashflow) padh kar simple Hinglish advice milegi.</div>
            </div>
            <a href="javascript:void(0)" class="oai-btn" style="font-size:11px; padding:5px 10px;" onclick="showPage('Welcome/ai_hub')">
                ⚙️ AI Key Settings
            </a>
        </div>

        <div class="oai-preset-grid">
            <?php foreach ($presets as $pk => $pv): ?>
                <button type="button" class="oai-qbtn" data-preset="<?php echo htmlspecialchars((string)$pk, ENT_QUOTES, 'UTF-8'); ?>"
                        onclick="oaiAskPreset('<?php echo htmlspecialchars((string)$pk, ENT_QUOTES, 'UTF-8'); ?>', this)">
                    <span><?php echo htmlspecialchars((string)$pv['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                    <span style="color:#e37209; font-weight:900;">→</span>
                </button>
            <?php endforeach; ?>
        </div>

        <form class="oai-ask-row" onsubmit="return oaiAskCustom(event)">
            <input type="text" id="oai_custom_q" class="oai-input" maxlength="500"
                   placeholder="Apna koi bhi factory sawaal poochein... (e.g. '3.00mm GI rope ka kitna RM bacha hai?' ya 'Aaj kaunsi shift slow thi?')" />
            <button type="submit" id="oai_ask_btn" class="oai-btn primary">✨ Ask Owner AI</button>
        </form>

        <div class="oai-ai-output" id="oai_ai_box">
            <div id="oai_ai_placeholder" style="text-align:center; padding:22px 12px; color:var(--erp-text-muted); font-size:12.5px;">
                👆 Upar diye gaye <strong>6 one-tap buttons</strong> me se kisi par click karein ya apna sawaal likhein.<br>
                <span style="font-size:11.5px;">(Page fast load ke liye AI sirf aapke click par hi call hota hai — bina API key ke bhi live-data brief milta hai!)</span>
            </div>
            <div id="oai_ai_loading" style="display:none; text-align:center; padding:26px 12px;">
                <div style="font-size:14px; font-weight:800; color:var(--erp-text-strong); margin-bottom:5px;">⏳ Aapki live factory data analyze ho rahi hai...</div>
                <div style="font-size:12px; color:var(--erp-text-muted);">Orders, Production Plans, RM Wire Stock, QC, Scrap &amp; Cashflow check kiya ja raha hai.</div>
            </div>
            <div id="oai_ai_result" style="display:none;">
                <div class="oai-ai-meta">
                    <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                        <strong id="oai_res_q" style="font-size:13px; color:var(--erp-text-strong);"></strong>
                        <span id="oai_res_badge" class="oai-pill info"></span>
                    </div>
                    <button type="button" class="oai-btn" style="padding:4px 10px; font-size:11px;" onclick="oaiCopyAnswer()">📋 Copy Advice</button>
                </div>
                <div id="oai_fallback_banner" style="display:none; background:var(--erp-amber-soft); color:var(--erp-amber); border-radius:8px; padding:8px 11px; font-size:11.5px; font-weight:700; margin-bottom:10px;"></div>
                <div id="oai_res_md" class="oai-md"></div>
            </div>
        </div>
    </div>

    <!-- 5. NEW OWNER DAILY ROUTINE CHECKLIST (9 AM / 2 PM / 7 PM) -->
    <div class="oai-card">
        <div class="oai-sec-head">
            <div>
                <h5 class="oai-sec-title">🗓️ New Owner Daily Routine Checklist (9 AM • 2 PM • 7 PM)</h5>
                <div class="oai-sec-hint">Roz bas yeh 3 simple checks karein — factory discipline apne aap set ho jayegi (daily tick browser me save hota hai).</div>
            </div>
            <div style="display:flex; align-items:center; gap:8px;">
                <span id="oai_chk_progress" class="oai-pill green">0 / 9 Done Today</span>
                <button type="button" class="oai-btn" style="padding:4px 9px; font-size:11px;" onclick="oaiResetChecks()">Reset</button>
            </div>
        </div>

        <div class="oai-routine-grid">
            <?php foreach ($routine as $slot): ?>
                <div class="oai-slot">
                    <div class="oai-slot-head">
                        <span class="oai-slot-time"><?php echo $slot['icon']; ?> <?php echo htmlspecialchars((string)$slot['time'], ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                    <div class="oai-slot-title"><?php echo htmlspecialchars((string)$slot['title'], ENT_QUOTES, 'UTF-8'); ?></div>
                    <div class="oai-slot-goal"><?php echo htmlspecialchars((string)$slot['goal'], ENT_QUOTES, 'UTF-8'); ?></div>
                    <?php foreach ($slot['steps'] as $st): ?>
                        <div class="oai-step" id="oai_step_<?php echo htmlspecialchars((string)$st['id'], ENT_QUOTES, 'UTF-8'); ?>">
                            <input type="checkbox" class="oai-routine-cb"
                                   data-step="<?php echo htmlspecialchars((string)$st['id'], ENT_QUOTES, 'UTF-8'); ?>"
                                   onchange="oaiToggleStep('<?php echo htmlspecialchars((string)$st['id'], ENT_QUOTES, 'UTF-8'); ?>', this.checked)" />
                            <div class="oai-step-body">
                                <div class="oai-step-t"><?php echo htmlspecialchars((string)$st['title'], ENT_QUOTES, 'UTF-8'); ?></div>
                                <div class="oai-step-h"><?php echo htmlspecialchars((string)$st['hint'], ENT_QUOTES, 'UTF-8'); ?></div>
                                <a href="javascript:void(0)" class="oai-step-link"
                                   onclick="showPage('<?php echo htmlspecialchars((string)$st['route'], ENT_QUOTES, 'UTF-8'); ?>')">
                                    Open <?php echo htmlspecialchars((string)$st['label'], ENT_QUOTES, 'UTF-8'); ?> →
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

</div>

<script>
(function() {
    var OAI_ASK_URL   = '<?php echo base_url("index.php/Ownerai/ask_ai"); ?>';
    var OAI_STORE_KEY = 'mc_owner_routine_<?php echo htmlspecialchars($today_key, ENT_QUOTES, "UTF-8"); ?>';
    var oaiLastRawMd  = '';

    function escHtml(s) {
        return String(s || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function inlineFmt(line) {
        var s = escHtml(line);
        s = s.replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>');
        s = s.replace(/`([^`]+)`/g, '<code style="background:var(--erp-surface);padding:1px 5px;border-radius:4px;font-size:11.5px;">$1</code>');
        return s;
    }

    function renderMarkdown(md) {
        var lines = String(md || '').replace(/\r\n/g, '\n').split('\n');
        var html = [];
        var inUl = false, inOl = false;

        function closeLists() {
            if (inUl) { html.push('</ul>'); inUl = false; }
            if (inOl) { html.push('</ol>'); inOl = false; }
        }

        for (var i = 0; i < lines.length; i++) {
            var raw = lines[i];
            var t = raw.trim();
            if (t === '') {
                closeLists();
                continue;
            }
            if (/^#{1,4}\s+/.test(t)) {
                closeLists();
                var hText = t.replace(/^#{1,4}\s+/, '');
                html.push('<h3>' + inlineFmt(hText) + '</h3>');
            } else if (/^>\s?/.test(t)) {
                closeLists();
                html.push('<blockquote>' + inlineFmt(t.replace(/^>\s?/, '')) + '</blockquote>');
            } else if (/^[-*•]\s+/.test(t)) {
                if (inOl) { html.push('</ol>'); inOl = false; }
                if (!inUl) { html.push('<ul>'); inUl = true; }
                html.push('<li>' + inlineFmt(t.replace(/^[-*•]\s+/, '')) + '</li>');
            } else if (/^\d+\.\s+/.test(t)) {
                if (inUl) { html.push('</ul>'); inUl = false; }
                if (!inOl) { html.push('<ol>'); inOl = true; }
                html.push('<li>' + inlineFmt(t.replace(/^\d+\.\s+/, '')) + '</li>');
            } else {
                closeLists();
                html.push('<p style="margin:0 0 7px;">' + inlineFmt(t) + '</p>');
            }
        }
        closeLists();
        return html.join('');
    }

    function setLoading(isLoading) {
        jQuery('.oai-qbtn').prop('disabled', isLoading);
        jQuery('#oai_ask_btn').prop('disabled', isLoading);
        if (isLoading) {
            jQuery('#oai_ai_placeholder').hide();
            jQuery('#oai_ai_result').hide();
            jQuery('#oai_ai_loading').show();
        } else {
            jQuery('#oai_ai_loading').hide();
        }
    }

    function runAdvisor(payload) {
        setLoading(true);
        jQuery.ajax({
            url: OAI_ASK_URL,
            type: 'POST',
            dataType: 'json',
            data: payload,
            timeout: 70000,
            success: function(res) {
                setLoading(false);
                if (!res || !res.ok) {
                    jQuery('#oai_ai_result').show();
                    jQuery('#oai_res_q').text('Error');
                    jQuery('#oai_res_badge').attr('class', 'oai-pill red').text('Failed');
                    jQuery('#oai_fallback_banner').hide();
                    jQuery('#oai_res_md').html('<p style="color:var(--erp-red);font-weight:700;">' + escHtml(res && res.error ? res.error : 'AI request failed.') + '</p>');
                    return;
                }
                oaiLastRawMd = res.markdown || '';
                jQuery('#oai_res_q').text(res.question || 'Owner AI Brief');
                jQuery('#oai_res_badge')
                    .attr('class', 'oai-pill ' + (res.mode === 'live_llm' ? 'green' : 'amber'))
                    .text(res.mode_badge || 'AI Brief');

                if (res.fallback_note) {
                    jQuery('#oai_fallback_banner').text('ℹ️ ' + res.fallback_note).show();
                } else {
                    jQuery('#oai_fallback_banner').hide();
                }
                jQuery('#oai_res_md').html(renderMarkdown(oaiLastRawMd));
                jQuery('#oai_ai_result').show();
            },
            error: function() {
                setLoading(false);
                jQuery('#oai_ai_result').show();
                jQuery('#oai_res_q').text('Connection Error');
                jQuery('#oai_res_badge').attr('class', 'oai-pill red').text('Network Error');
                jQuery('#oai_fallback_banner').hide();
                jQuery('#oai_res_md').html('<p style="color:var(--erp-red);font-weight:700;">Server se connect nahi ho paya. Kripya dubara try karein.</p>');
            }
        });
    }

    window.oaiAskPreset = function(presetKey, btnEl) {
        jQuery('.oai-qbtn').removeClass('active');
        if (btnEl) jQuery(btnEl).addClass('active');
        runAdvisor({ preset_key: presetKey, question: '' });
    };

    window.oaiAskCustom = function(e) {
        if (e) e.preventDefault();
        var q = jQuery.trim(jQuery('#oai_custom_q').val() || '');
        if (!q) {
            jQuery('#oai_custom_q').focus();
            return false;
        }
        jQuery('.oai-qbtn').removeClass('active');
        runAdvisor({ preset_key: 'custom', question: q });
        return false;
    };

    window.oaiCopyAnswer = function() {
        if (!oaiLastRawMd) return;
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(oaiLastRawMd).then(function() {
                alert('Advice clipboard me copy ho gayi!');
            });
        }
    };

    /* Daily Routine Checklist Persistence (per day in localStorage) */
    function loadChecks() {
        try {
            var raw = localStorage.getItem(OAI_STORE_KEY);
            return raw ? (JSON.parse(raw) || {}) : {};
        } catch (e) {
            return {};
        }
    }
    function saveChecks(map) {
        try { localStorage.setItem(OAI_STORE_KEY, JSON.stringify(map)); } catch (e) {}
    }
    function syncChecklistUI() {
        var map = loadChecks();
        var total = 0, done = 0;
        jQuery('.oai-routine-cb').each(function() {
            total++;
            var id = jQuery(this).data('step');
            var checked = !!map[id];
            jQuery(this).prop('checked', checked);
            jQuery('#oai_step_' + id).toggleClass('done', checked);
            if (checked) done++;
        });
        jQuery('#oai_chk_progress').text(done + ' / ' + total + ' Done Today');
    }
    window.oaiToggleStep = function(id, checked) {
        var map = loadChecks();
        map[id] = !!checked;
        saveChecks(map);
        syncChecklistUI();
    };
    window.oaiResetChecks = function() {
        saveChecks({});
        syncChecklistUI();
    };

    syncChecklistUI();
})();
</script>
