<?php
$cfg       = isset($ai_cfg) ? $ai_cfg : array();
$tools     = isset($ai_tools) ? $ai_tools : array();
$logs      = isset($ai_logs) ? $ai_logs : array();
$tg_groups = isset($tg_groups) ? $tg_groups : array();
$tg_inbox  = isset($tg_inbox) ? $tg_inbox : array();
$tg_base   = rtrim(base_url(), '/') . '/index.php/Ai_telegram';
$tg_bot_un = $cfg['telegram_bot_username'] ?? '';
$has_tg    = !empty($cfg['telegram_bot_token']);
$api_base  = rtrim(base_url(), '/') . '/index.php/Ai_api';
$v1_base   = rtrim(base_url(), '/') . '/index.php/api/v1';
$in_key    = $cfg['inbound_api_key'] ?? '';
$has_llm   = !empty($cfg['llm_api_key']);
$llm_mask  = $has_llm ? ('****' . substr($cfg['llm_api_key'], -4)) : '';
$pre_hint  = htmlspecialchars(trim((string)$this->input->get('hint')));
?>
<style>
    .aih-wrap { color: var(--erp-text); padding-bottom: 30px; }
    .aih-hero {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-radius: 14px;
        padding: 15px 18px; margin-bottom: 14px; display: flex; flex-wrap: wrap; align-items: center;
        justify-content: space-between; gap: 12px; box-shadow: var(--erp-shadow);
    }
    .aih-hero h4 { margin: 0; font-size: 18px; font-weight: 800; color: var(--erp-text-strong); display: flex; align-items: center; gap: 9px; flex-wrap: wrap; }
    .aih-hero p  { margin: 3px 0 0; font-size: 12px; color: var(--erp-text-muted); }
    .aih-pill { display: inline-flex; align-items: center; gap: 5px; padding: 3px 9px; border-radius: 999px; font-size: 10.5px; font-weight: 800; }
    .aih-pill.ok   { background: var(--erp-green-soft); color: var(--erp-green); }
    .aih-pill.info { background: var(--erp-cyan-soft); color: var(--erp-cyan); }
    .aih-pill.warn { background: var(--erp-amber-soft); color: var(--erp-amber); }
    .aih-pill.bad  { background: var(--erp-red-soft); color: var(--erp-red); }

    .aih-tabs { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 14px; }
    .aih-tab {
        padding: 8px 15px; border-radius: 10px; font-size: 12.5px; font-weight: 800; cursor: pointer;
        border: 1px solid var(--erp-border-strong); background: var(--erp-surface); color: var(--erp-text-strong);
        box-shadow: var(--erp-shadow); transition: all .15s;
    }
    .aih-tab:hover { border-color: #e37209; color: var(--erp-accent-text); }
    .aih-tab.active { background: #e37209; border-color: #e37209; color: #fff; }

    .aih-card {
        background: var(--erp-surface); border: 1px solid var(--erp-border);
        border-radius: 14px; padding: 16px 18px; margin-bottom: 16px; box-shadow: var(--erp-shadow);
    }
    .aih-sec {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px;
        font-size: 12px; font-weight: 800; text-transform: uppercase; letter-spacing: .5px;
        color: var(--erp-text-strong); margin-bottom: 12px; padding-bottom: 8px; border-bottom: 1px solid var(--erp-border);
    }
    .aih-lbl { display: block; font-size: 11px; font-weight: 700; color: var(--erp-text-muted); margin-bottom: 4px; text-transform: uppercase; }
    .aih-input, .aih-select, .aih-textarea {
        width: 100%; background: var(--erp-surface-2); border: 1px solid var(--erp-border-strong);
        color: var(--erp-text-strong); border-radius: 9px; padding: 8px 11px; font-size: 12.5px;
    }
    .aih-textarea { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 12px; }
    .aih-btn {
        display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; border-radius: 9px;
        font-size: 12.5px; font-weight: 700; text-decoration: none !important; cursor: pointer;
        border: 1px solid var(--erp-border-strong); background: var(--erp-surface-2); color: var(--erp-text-strong) !important;
    }
    .aih-btn:hover { border-color: #e37209; color: var(--erp-accent-text) !important; }
    .aih-btn.primary { background: #e37209 !important; border-color: #e37209 !important; color: #fff !important; }
    .aih-btn.success { background: #10b981 !important; border-color: #059669 !important; color: #fff !important; }
    .aih-btn.info    { background: #0284c7 !important; border-color: #0369a1 !important; color: #fff !important; }

    .aih-drop {
        border: 2px dashed var(--erp-border-strong); border-radius: 12px; padding: 18px;
        text-align: center; background: var(--erp-surface-2); cursor: pointer; transition: border-color .15s;
    }
    .aih-drop:hover { border-color: #e37209; }
    .aih-qchip {
        display: inline-block; padding: 4px 10px; border-radius: 999px; font-size: 11px; font-weight: 700;
        background: var(--erp-surface-2); border: 1px solid var(--erp-border-strong); color: var(--erp-text);
        cursor: pointer; margin: 3px 4px 3px 0;
    }
    .aih-qchip:hover { border-color: #e37209; color: var(--erp-accent-text); }

    .aih-code {
        background: var(--erp-surface-2); border: 1px solid var(--erp-border-strong); border-radius: 10px;
        padding: 11px 13px; font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
        font-size: 11.5px; color: var(--erp-text-strong); overflow-x: auto; white-space: pre-wrap; word-break: break-all;
    }
    .aih-tbl { width: 100%; border-collapse: collapse; font-size: 12px; }
    .aih-tbl th {
        background: var(--erp-thead-bg); color: var(--erp-text-strong); font-size: 10.5px;
        text-transform: uppercase; font-weight: 800; padding: 8px 9px; border-bottom: 1px solid var(--erp-border);
    }
    .aih-tbl td { padding: 7px 9px; border-bottom: 1px solid var(--erp-border); color: var(--erp-text); vertical-align: middle; }
</style>

<div class="main-content aih-wrap">
    <!-- Hero Header -->
    <div class="aih-hero">
        <div>
            <h4>
                <i class="i-Sparkles text-warning"></i> Metalcore AI Copilot, Photo Scanner &amp; Universal API Hub
                <span class="aih-pill ok">19 ERP Write Actions</span>
                <span class="aih-pill info">23 Live Reports</span>
                <span class="aih-pill <?php echo $has_llm ? 'ok' : 'warn'; ?>"><?php echo $has_llm ? ('Vision AI: ' . strtoupper($cfg['llm_provider'] ?? 'GEMINI')) : 'Add Vision Key in Tab 3'; ?></span>
            </h4>
            <p>Upload photo/PDF of Supplier Bill, Production Register, Spool QC Sheet, Mill TC, Electricity Meter or Attendance Sheet — OR type Hinglish/English commands — OR connect ChatGPT / Gemini / Claude / n8n / WhatsApp directly via OpenAPI!</p>
        </div>
        <div style="display:flex; gap:7px; flex-wrap:wrap;">
            <a class="aih-btn" target="_blank" href="<?php echo $v1_base; ?>/docs">Mobile &amp; IoT v1 Docs ↗</a>
            <a class="aih-btn" target="_blank" href="<?php echo $api_base; ?>/openapi">OpenAPI 3.1 JSON ↗</a>
            <a class="aih-btn" target="_blank" href="<?php echo $api_base; ?>/context">Live Master Context ↗</a>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <div class="aih-tabs">
        <button type="button" class="aih-tab active" onclick="aihSwitchTab(this,'scanner')">📸 Photo Scanner &amp; AI Chat</button>
        <button type="button" class="aih-tab" onclick="aihSwitchTab(this,'telegram')">✈️ Telegram Group Bot <?php echo $has_tg ? '✓' : ''; ?></button>
        <button type="button" class="aih-tab" onclick="aihSwitchTab(this,'v1api')">📱📡 Mobile &amp; IoT API v1</button>
        <button type="button" class="aih-tab" onclick="aihSwitchTab(this,'tester')">🧪 Direct ERP Tool Tester (No Key Needed)</button>
        <button type="button" class="aih-tab" onclick="aihSwitchTab(this,'connect')">🔌 Connect External AI &amp; API Settings</button>
        <button type="button" class="aih-tab" onclick="aihSwitchTab(this,'logs')">📜 AI Audit Log (<?php echo count($logs); ?>)</button>
    </div>

    <!-- ===================== TAB 1: PHOTO SCANNER & AI CHAT ===================== -->
    <div id="aih_pane_scanner" class="aih-pane">
        <div class="row">
            <div class="col-lg-5 mb-3">
                <div class="aih-card h-100 mb-0">
                    <div class="aih-sec">
                        <span>1. Upload Photo / Bill / Register OR Give Command</span>
                        <span style="font-size:11px; color:var(--erp-text-muted); text-transform:none;">Gemini / OpenAI / Claude Vision</span>
                    </div>

                    <div class="mb-3">
                        <label class="aih-lbl">Document / Module Type</label>
                        <select id="aih_module_hint" class="aih-select">
                            <option value="auto" <?php echo ($pre_hint === '' ? 'selected' : ''); ?>>✨ Auto-Detect (Recommended)</option>
                            <option value="create_purchase_invoice" <?php echo ($pre_hint === 'create_purchase_invoice' ? 'selected' : ''); ?>>📥 Purchase Invoice / Supplier Bill Photo → GRN</option>
                            <option value="create_production_entry" <?php echo ($pre_hint === 'create_production_entry' ? 'selected' : ''); ?>>⚙ Production Register Photo → Production Entry</option>
                            <option value="create_qc_fg_test" <?php echo ($pre_hint === 'create_qc_fg_test' ? 'selected' : ''); ?>>🔬 Spool / Bobbin QC Sheet Photo → FG QC Entry</option>
                            <option value="create_qc_rm_test" <?php echo ($pre_hint === 'create_qc_rm_test' ? 'selected' : ''); ?>>🧪 Supplier Mill TC / RM Test Photo → Incoming RM QC</option>
                            <option value="create_dispatch_invoice" <?php echo ($pre_hint === 'create_dispatch_invoice' ? 'selected' : ''); ?>>🚚 Sales Dispatch Invoice Command</option>
                            <option value="create_customer_order" <?php echo ($pre_hint === 'create_customer_order' ? 'selected' : ''); ?>>📝 Customer PO / Order Schedule</option>
                            <option value="create_energy_reading" <?php echo ($pre_hint === 'create_energy_reading' ? 'selected' : ''); ?>>⚡ Gate Electricity Meter Photo → Energy Reading</option>
                            <option value="create_hr_attendance" <?php echo ($pre_hint === 'create_hr_attendance' ? 'selected' : ''); ?>>👥 Attendance Register Photo → Daily Attendance</option>
                            <option value="create_gate_pass" <?php echo ($pre_hint === 'create_gate_pass' ? 'selected' : ''); ?>>🚧 Gate Pass (RGP / NRGP)</option>
                            <option value="create_breakdown" <?php echo ($pre_hint === 'create_breakdown' ? 'selected' : ''); ?>>🔧 Machine Breakdown Entry</option>
                            <option value="create_account_voucher" <?php echo ($pre_hint === 'create_account_voucher' ? 'selected' : ''); ?>>💰 Accounts Payment / Receipt Voucher</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="aih-lbl">Photo / Scanned Register / PDF (Optional)</label>
                        <div class="aih-drop" onclick="document.getElementById('aih_file').click();">
                            <input type="file" id="aih_file" accept="image/*,application/pdf" style="display:none;" onchange="aihPreviewFile(this)">
                            <div id="aih_drop_lbl" style="font-size:12.5px; font-weight:700; color:var(--erp-text-strong);">
                                📷 Click to upload Photo / Bill / Handwritten Register / PDF
                            </div>
                            <div style="font-size:11px; color:var(--erp-text-muted); margin-top:3px;">Supports JPG, PNG, WebP, PDF (mobile camera photo supported)</div>
                            <img id="aih_img_prev" style="display:none; max-height:170px; max-width:100%; border-radius:8px; margin-top:10px; border:1px solid var(--erp-border-strong);" />
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="aih-lbl">Hinglish / English Instruction (Optional if photo uploaded)</label>
                        <textarea id="aih_prompt" class="aih-input" rows="3" placeholder="Example: Abc customer ke liye 1.50 mm Strand (1x19) GI grade 62A ka 300 kg ka sale invoice bana do rate 165 par..."></textarea>
                    </div>

                    <div class="mb-3">
                        <div class="aih-lbl">Quick Example Commands</div>
                        <span class="aih-qchip" onclick="aihSetPrompt('Abc customer ke liye 1.50 mm Strand (1x19) GI grade 62A ka 250 kg ka sale invoice bana do rate 165 par, vehicle HR-55-AB-1234')">🚚 Make Sale Invoice</span>
                        <span class="aih-qchip" onclick="aihSetPrompt('165/6 Tubular-01 machine par aaj shift A me 1.50 mm Strand (1x19) GI ka 220 kg, 20000 meter, 4 spools FG production entry kar do')">⚙ Log Production</span>
                        <span class="aih-qchip" onclick="aihSetPrompt('Is purchase invoice photo ko read karke supplier bill / GRN entry bana do')">📥 Scan Purchase Bill</span>
                        <span class="aih-qchip" onclick="aihSetPrompt('Is QC register photo se sabhi spools ka dia, weight, length, UTS aur pass/fail entry bana do')">🔬 Scan Spool QC</span>
                        <span class="aih-qchip" onclick="aihSetPrompt('Aaj aur is mahine ka production report dikhao')">📊 Ask Production Report</span>
                    </div>

                    <button type="button" id="aih_btn_scan" class="aih-btn primary" style="width:100%; justify-content:center; padding:10px;" onclick="aihRunVision()">
                        ✨ Analyze with AI &amp; Generate Safe Preview
                    </button>
                </div>
            </div>

            <div class="col-lg-7 mb-3">
                <div class="aih-card h-100 mb-0">
                    <div class="aih-sec">
                        <span>2. AI Extracted Preview &amp; 1-Click Save to ERP</span>
                        <span id="aih_res_badge" class="aih-pill info">Waiting for input</span>
                    </div>

                    <div id="aih_result_empty" style="text-align:center; padding:65px 20px; color:var(--erp-text-muted); font-size:13px;">
                        Upload any bill/register photo or type a command on the left.<br>
                        AI will match your live Metalcore Products, Customers, Suppliers, Machines &amp; Grades and show a <b>safe editable preview</b> before saving!
                    </div>

                    <div id="aih_result_box" style="display:none;">
                        <div id="aih_explanation" style="background:var(--erp-surface-2); border-left:4px solid #e37209; border-radius:8px; padding:10px 13px; margin-bottom:12px; font-size:12.5px; color:var(--erp-text-strong);"></div>

                        <div id="aih_action_area" style="display:none;">
                            <div class="row mb-2">
                                <div class="col-md-6">
                                    <label class="aih-lbl">Detected ERP Action</label>
                                    <input type="text" id="aih_det_action" class="aih-input" readonly>
                                </div>
                                <div class="col-md-6">
                                    <label class="aih-lbl">Live ERP Preview Summary</label>
                                    <div id="aih_prev_summary" style="font-size:12px; font-weight:700; color:var(--erp-green); padding:8px 0;"></div>
                                </div>
                            </div>
                            <label class="aih-lbl">Extracted Data Payload (You can edit any number/field before saving)</label>
                            <textarea id="aih_det_payload" class="aih-textarea" rows="10"></textarea>
                            <div style="display:flex; flex-wrap:wrap; gap:8px; margin-top:11px;">
                                <button type="button" class="aih-btn info" onclick="aihExecDetected('preview')">🔍 Re-Validate Preview</button>
                                <button type="button" class="aih-btn success" onclick="aihExecDetected('commit')">✅ Confirm &amp; Save to ERP</button>
                            </div>
                            <div id="aih_commit_out" style="margin-top:12px;"></div>
                        </div>

                        <div id="aih_query_area" style="display:none;">
                            <div id="aih_query_ans" style="background:var(--erp-green-soft); color:var(--erp-text-strong); border-left:4px solid #10b981; border-radius:9px; padding:12px 14px; margin-bottom:10px; font-size:13px; font-weight:700; white-space:pre-line; line-height:1.6;"></div>
                            <label class="aih-lbl">Raw ERP Report Data (JSON)</label>
                            <pre id="aih_query_pre" class="aih-code" style="max-height:280px;"></pre>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ===================== TAB 1B: TELEGRAM GROUP BOT ===================== -->
    <div id="aih_pane_telegram" class="aih-pane" style="display:none;">
        <!-- 6 DEDICATED TELEGRAM BOTS MANAGER -->
        <div class="aih-card mb-3">
            <div class="aih-sec">
                <span>🤖 6 Dedicated Telegram Bots (Chat + Purchase + Production + QC + Dispatch + AI To-Do)</span>
                <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                    <button type="button" id="mb_master_toggle_btn" class="aih-btn success" onclick="mbToggleMaster()" style="font-weight:800;">🟢 Bot: ON</button>
                    <button type="button" class="aih-btn info" onclick="mbLoadBots()">↻ Refresh Bots</button>
                </div>
            </div>
            <div style="font-size:11.5px; color:var(--erp-text-muted); margin-bottom:10px;">
                Har department ke liye alag bot banayein (<b>@BotFather → /newbot</b>), token paste karein aur <b>Save</b> dabayein. Sabhi 6 bots aapke <b>Strict Whitelist Lock</b> se protected hain!
            </div>
            <div class="table-responsive">
                <table class="aih-tbl">
                    <thead>
                        <tr>
                            <th>Bot Role &amp; Purpose</th>
                            <th style="min-width:210px;">Bot Token (from @BotFather)</th>
                            <th>Status / Username</th>
                            <th>Save Mode</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="mb_bots_tbody">
                        <tr><td colspan="5" class="text-center" style="padding:14px;color:var(--erp-text-muted);">Loading 5 bot slots...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
        <script>
        var mbMasterEnabled = true;
        function mbRenderMasterBtn(on) {
            mbMasterEnabled = !!on;
            var $btn = $('#mb_master_toggle_btn');
            if (!$btn.length) return;
            if (mbMasterEnabled) {
                $btn.removeClass('danger').addClass('success').html('🟢 Telegram: ON &nbsp;(Click to OFF)');
                $btn.css({ background: '#16a34a', borderColor: '#15803d', color: '#fff' });
            } else {
                $btn.removeClass('success').addClass('danger').html('🔴 Telegram: OFF &nbsp;(Click to ON)');
                $btn.css({ background: '#dc2626', borderColor: '#b91c1c', color: '#fff' });
            }
        }
        function mbToggleMaster() {
            var nextState = mbMasterEnabled ? 0 : 1;
            var msg = nextState === 0
                ? 'Is server par saare Telegram Bots (Webhook + Cron + Poll) band karne hain?'
                : 'Is server par Telegram Bots wapas ON karne hain?';
            if (!confirm(msg)) return;
            var $btn = $('#mb_master_toggle_btn');
            $btn.prop('disabled', true).text('Updating...');
            $.ajax({
                url: '<?php echo base_url("index.php/Ai_telegram/toggle_master"); ?>',
                type: 'POST', contentType: 'application/json', dataType: 'json',
                data: JSON.stringify({ enabled: nextState }),
                success: function(r) {
                    $btn.prop('disabled', false);
                    if (r && r.ok) {
                        mbRenderMasterBtn(r.master_enabled);
                        alert((r.master_enabled ? '🟢 ' : '🔴 ') + r.message);
                        mbLoadBots();
                    } else {
                        mbRenderMasterBtn(mbMasterEnabled);
                        alert('⚠️ ' + (r ? r.error : 'Failed'));
                    }
                },
                error: function() {
                    $btn.prop('disabled', false);
                    mbRenderMasterBtn(mbMasterEnabled);
                    alert('⚠️ Network error while toggling Telegram Bots.');
                }
            });
        }
        function mbLoadBots() {
            $.getJSON('<?php echo base_url("index.php/Ai_telegram/bots_list"); ?>', function(res) {
                if (res && typeof res.master_enabled !== 'undefined') mbRenderMasterBtn(res.master_enabled);
                var bots = (res && res.bots) ? res.bots : [];
                if (!bots.length) return;
                var icons = { chat: '💬', purchase: '📥', production: '⚙️', qc: '🔬', dispatch: '🚚', todo: '📝' };
                var html = '';
                for (var i = 0; i < bots.length; i++) {
                    var b = bots[i];
                    var whUrl = 'https://metalcoreind.com/erp/index.php/Ai_telegram/webhook/' + b.bot_role;
                    var badge = b.has_token
                        ? ('<span class="aih-pill ok">@' + $('<div>').text(b.bot_username || 'Connected').html() + ' ✓</span>')
                        : '<span class="aih-pill warn">Not Linked</span>';
                    html += '<tr>'
                        + '<td><b>' + (icons[b.bot_role] || '🤖') + ' ' + $('<div>').text(b.bot_label).html() + '</b><br><small style="color:var(--erp-text-muted);">' + $('<div>').text(b.bot_desc).html() + '</small></td>'
                        + '<td><input type="password" id="mb_tok_' + b.bot_role + '" class="aih-input" style="font-size:11.5px;" placeholder="' + (b.has_token ? ('Saved (' + b.token_masked + ') — paste to change') : 'Paste BotFather token here') + '"></td>'
                        + '<td>' + badge + (b.webhook_url ? '<div style="font-size:10px;color:var(--erp-green);margin-top:2px;">Webhook Live</div>' : '<div style="font-size:10px;color:var(--erp-text-muted);margin-top:2px;">Cron/Poll Mode</div>') + '</td>'
                        + '<td><select id="mb_mode_' + b.bot_role + '" class="aih-input" style="font-size:11.5px;width:115px;">'
                        + '<option value="confirm"' + (b.save_mode !== 'auto' ? ' selected' : '') + '>Confirm Button</option>'
                        + '<option value="auto"' + (b.save_mode === 'auto' ? ' selected' : '') + '>Auto-Save</option>'
                        + '</select></td>'
                        + '<td style="white-space:nowrap;">'
                        + '<button type="button" class="aih-btn primary" style="padding:4px 9px;font-size:11px;" onclick="mbSaveBot(\'' + b.bot_role + '\')">Save</button> '
                        + (b.has_token ? '<button type="button" class="aih-btn success" style="padding:4px 9px;font-size:11px;" onclick="mbSetWebhook(\'' + b.bot_role + '\',\'' + whUrl + '\')" title="Enable 24x7 Live HTTPS Webhook">Live Hook</button>' : '')
                        + '</td></tr>';
                }
                $('#mb_bots_tbody').html(html);
            });
        }
        function mbSaveBot(role) {
            var tok = ($('#mb_tok_' + role).val() || '').trim();
            var mode = $('#mb_mode_' + role).val();
            $.ajax({
                url: '<?php echo base_url("index.php/Ai_telegram/bot_save"); ?>',
                type: 'POST', contentType: 'application/json', dataType: 'json',
                data: JSON.stringify({ bot_role: role, bot_token: tok, save_mode: mode, is_active: 1 }),
                success: function(r) {
                    if (r && r.ok) { alert('✅ ' + role.toUpperCase() + ' Bot Saved: @' + (r.bot_username || 'Connected')); mbLoadBots(); }
                    else alert('⚠️ ' + (r ? r.error : 'Failed'));
                },
                error: function(xhr) { alert('⚠️ ' + (xhr.responseJSON ? xhr.responseJSON.error : 'Error saving bot')); }
            });
        }
        function mbSetWebhook(role, url) {
            $.ajax({
                url: '<?php echo base_url("index.php/Ai_telegram/bot_set_webhook"); ?>',
                type: 'POST', contentType: 'application/json', dataType: 'json',
                data: JSON.stringify({ bot_role: role, webhook_url: url }),
                success: function(r) {
                    if (r && r.ok) { alert('🌐 Live Webhook activated for ' + role.toUpperCase() + ' bot!'); mbLoadBots(); }
                    else alert('⚠️ ' + (r ? (r.description || r.error) : 'Failed'));
                }
            });
        }
        $(function(){ setTimeout(mbLoadBots, 500); });
        </script>
        <div class="row">
            <div class="col-lg-5 mb-3">
                <div class="aih-card h-100 mb-0">
                    <div class="aih-sec">
                        <span>1. Connect Your Telegram Bot</span>
                        <span id="tg_status_pill" class="aih-pill <?php echo $has_tg ? 'ok' : 'warn'; ?>">
                            <?php echo $has_tg ? ('@' . htmlspecialchars($tg_bot_un ?: 'Bot') . ' Connected ✓') : 'Not Connected'; ?>
                        </span>
                    </div>

                    <div style="background:var(--erp-surface-2); border-left:4px solid #0284c7; border-radius:8px; padding:10px 12px; font-size:11.5px; margin-bottom:12px; line-height:1.55;">
                        <b>3-Step Setup (2 Minutes):</b><br>
                        1. Telegram me <b>@BotFather</b> par <code>/newbot</code> karke Bot Token lo.<br>
                        2. <b>@BotFather</b> par <code>/setprivacy</code> &rarr; Apna bot select karo &rarr; <b>Disable</b> karo (taaki Group ke photos read kar sake!).<br>
                        3. Bot ko apne <b>Purchase / Production / QC / Dispatch Group</b> me add karo aur <code>/start</code> ya koi bill photo bhejo — Group niche auto-detect ho jayega!
                    </div>

                    <div class="mb-2">
                        <label class="aih-lbl">Telegram Bot Token (from @BotFather)</label>
                        <div style="display:flex; gap:6px;">
                            <input type="password" id="tg_bot_token" class="aih-input" placeholder="<?php echo $has_tg ? 'Token Saved (paste new to change)' : 'e.g. 789123456:AAHxxxxxxxxxxxxxxxx'; ?>">
                            <button type="button" class="aih-btn primary" onclick="tgSaveBot()">Save &amp; Verify</button>
                        </div>
                        <div id="tg_save_msg" style="font-size:11.5px; margin-top:4px; font-weight:700;"></div>
                    </div>

                    <hr style="border-color:var(--erp-border);">

                    <div class="mb-2" style="background:var(--erp-surface-2); border:1px solid var(--erp-border-strong); border-left:4px solid #10b981; border-radius:9px; padding:10px 12px;">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                            <label class="aih-lbl" style="margin:0; color:var(--erp-text-strong);">🔒 Strict Whitelist Security Lock</label>
                            <span id="tg_lock_badge" class="aih-pill <?php echo (!empty($cfg['telegram_strict_whitelist']) && !empty($cfg['telegram_allowed_user_ids'])) ? 'ok' : 'warn'; ?>">
                                <?php echo (!empty($cfg['telegram_strict_whitelist']) && !empty($cfg['telegram_allowed_user_ids'])) ? 'LOCKED ✓' : 'Unlocked'; ?>
                            </span>
                        </div>
                        <label style="font-size:11.5px; font-weight:700; display:block; margin-bottom:6px; cursor:pointer;">
                            <input type="checkbox" id="tg_strict_chk" <?php echo !empty($cfg['telegram_strict_whitelist']) ? 'checked' : ''; ?>>
                            Only allow Whitelisted Telegram User IDs (block all strangers!)
                        </label>
                        <div style="display:flex; gap:6px;">
                            <input type="text" id="tg_allowed_ids" class="aih-input" style="font-family:monospace; font-size:12px;" value="<?php echo htmlspecialchars($cfg['telegram_allowed_user_ids'] ?? ''); ?>" placeholder="e.g. 9079531521 (comma separated for multiple users)">
                            <button type="button" class="aih-btn success" onclick="tgSaveSecurity()">Save Lock</button>
                        </div>
                        <div id="tg_sec_msg" style="font-size:11px; margin-top:4px; color:var(--erp-text-muted);">Sirf upar likhe Telegram User IDs hi bot se chat, photo scan ya Confirm kar sakte hain.</div>
                    </div>

                    <hr style="border-color:var(--erp-border);">

                    <div class="mb-2">
                        <label class="aih-lbl">Live Listening (Works on Localhost XAMPP — No Hosting Needed!)</label>
                        <div style="display:flex; gap:7px; flex-wrap:wrap;">
                            <button type="button" id="tg_poll_toggle" class="aih-btn success" onclick="tgToggleAutoPoll()">▶ Start Live Listening (Every 5s)</button>
                            <button type="button" class="aih-btn info" onclick="tgPollNow()">🔄 Check New Photos Now</button>
                        </div>
                        <div id="tg_poll_status" style="font-size:11.5px; color:var(--erp-text-muted); margin-top:6px;">
                            Tip: Browser band hone par bhi 24x7 chalane ke liye folder me <code>start_telegram_bot.bat</code> par double-click kar sakte hain!
                        </div>
                    </div>

                    <hr style="border-color:var(--erp-border);">

                    <div>
                        <label class="aih-lbl">🌐 Live 24x7 HTTPS Webhook (For https://metalcoreind.com/erp/ — Works Even When PC Is OFF!)</label>
                        <div style="display:flex; gap:6px;">
                            <input type="text" id="tg_webhook_url" class="aih-input" value="<?php echo htmlspecialchars(!empty($cfg['telegram_webhook_url']) ? $cfg['telegram_webhook_url'] : 'https://metalcoreind.com/erp/index.php/Ai_telegram/webhook'); ?>" placeholder="https://metalcoreind.com/erp/index.php/Ai_telegram/webhook">
                            <button type="button" class="aih-btn primary" onclick="tgSetWebhook()">Activate Live</button>
                            <button type="button" class="aih-btn" onclick="tgClearWebhook()">Local Poll</button>
                        </div>
                        <div style="font-size:11px; color:var(--erp-text-muted); margin-top:4px;">Live server par upload karne ke baad sirf <b>Activate Live</b> click karein — 24x7 Telegram instant chalega (no .bat/.vbs needed!).</div>
                    </div>
                </div>
            </div>

            <div class="col-lg-7 mb-3">
                <div class="aih-card h-100 mb-0">
                    <div class="aih-sec">
                        <span>2. Telegram Group &rarr; ERP Module Mapping (<?php echo count($tg_groups); ?> Groups)</span>
                        <span style="font-size:11px; color:var(--erp-text-muted); text-transform:none;">Purchase Group &rarr; Purchase Invoice, QC Group &rarr; Spool QC, etc.</span>
                    </div>

                    <div class="table-responsive" style="max-height:310px; overflow-y:auto;">
                        <table class="aih-tbl" id="tg_groups_tbl">
                            <thead>
                                <tr>
                                    <th>Telegram Group</th>
                                    <th>Mapped ERP Action</th>
                                    <th>Save Mode</th>
                                    <th>Active</th>
                                    <th class="text-center">Save</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $tg_actions = array(
                                    'auto'                    => '✨ Auto-Detect',
                                    'create_purchase_invoice' => '📥 Purchase Invoice / GRN',
                                    'create_po'               => '🛒 Purchase Order (PO)',
                                    'create_store_issue'      => '📦 Store Material Issue',
                                    'create_production_entry' => '⚙ Production Entry',
                                    'create_scrap_entry'      => '♻ Scrap Entry',
                                    'create_qc_fg_test'       => '🔬 FG Spool QC Test',
                                    'create_qc_rm_test'       => '🧪 Incoming RM QC / Mill TC',
                                    'create_dispatch_invoice' => '🚚 Sales Dispatch Invoice',
                                    'create_customer_order'   => '📝 Customer Order Schedule',
                                    'create_gate_pass'        => '🚧 Gate Pass (RGP/NRGP)',
                                    'create_breakdown'        => '🔧 Machine Breakdown',
                                    'create_energy_reading'   => '⚡ Gate Energy Meter',
                                    'create_hr_attendance'    => '👥 HR Daily Attendance',
                                    'create_account_voucher'  => '💰 Account Voucher',
                                );
                                if (!empty($tg_groups)): foreach ($tg_groups as $g): ?>
                                <tr data-chat="<?php echo htmlspecialchars($g['chat_id']); ?>">
                                    <td>
                                        <div style="font-weight:800; color:var(--erp-text-strong);"><?php echo htmlspecialchars($g['chat_title']); ?></div>
                                        <div style="font-size:10.5px; color:var(--erp-text-muted);">ID: <code><?php echo htmlspecialchars($g['chat_id']); ?></code></div>
                                    </td>
                                    <td>
                                        <select class="aih-select tg-act-sel" style="padding:4px 7px; font-size:11.5px;">
                                            <?php foreach ($tg_actions as $ak => $al): ?>
                                            <option value="<?php echo $ak; ?>" <?php echo ($g['module_action'] === $ak) ? 'selected' : ''; ?>><?php echo $al; ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td>
                                        <select class="aih-select tg-mode-sel" style="padding:4px 7px; font-size:11.5px;">
                                            <option value="0" <?php echo empty($g['auto_commit']) ? 'selected' : ''; ?>>🛡 Confirm Button</option>
                                            <option value="1" <?php echo !empty($g['auto_commit']) ? 'selected' : ''; ?>>⚡ Auto-Save Direct</option>
                                        </select>
                                    </td>
                                    <td class="text-center">
                                        <input type="checkbox" class="tg-en-chk" <?php echo !empty($g['is_active']) ? 'checked' : ''; ?>>
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="aih-btn primary" style="padding:4px 9px; font-size:11px;" onclick="tgSaveGroupRow(this)">Save</button>
                                    </td>
                                </tr>
                                <?php endforeach; else: ?>
                                <tr><td colspan="5" class="text-center" style="padding:22px; color:var(--erp-text-muted);">No Telegram groups discovered yet. Add your bot to your Purchase/Production/QC group, send <code>/start</code> or a photo, then click <b>🔄 Check New Photos Now</b>!</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Telegram Photo & Message Inbox -->
        <div class="aih-card">
            <div class="aih-sec">
                <span>3. Live Telegram Photo &amp; Entry Inbox (Recent <?php echo count($tg_inbox); ?>)</span>
                <span style="font-size:11px; color:var(--erp-text-muted); text-transform:none;">Confirm directly in Telegram OR Approve/Cancel from here</span>
            </div>
            <div class="table-responsive" style="max-height:360px; overflow-y:auto;">
                <table class="aih-tbl" id="tg_inbox_tbl">
                    <thead>
                        <tr><th>Time &amp; Group</th><th>Photo / Msg</th><th>Detected Action &amp; Preview</th><th>Status</th><th class="text-center">Action</th></tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($tg_inbox)): foreach ($tg_inbox as $ib):
                            $st = $ib['status'] ?? 'Pending';
                            $cls = ($st === 'Committed') ? 'ok' : (($st === 'Pending') ? 'warn' : (($st === 'Info') ? 'info' : 'bad'));
                        ?>
                        <tr>
                            <td style="font-size:11px;">
                                <div style="font-weight:800; color:var(--erp-text-strong);"><?php echo htmlspecialchars($ib['chat_title']); ?></div>
                                <div style="color:var(--erp-text-muted);"><?php echo htmlspecialchars($ib['sender_name']); ?> &bull; <?php echo htmlspecialchars($ib['created_at']); ?></div>
                            </td>
                            <td>
                                <?php if (!empty($ib['local_file'])): ?>
                                <a target="_blank" href="<?php echo base_url($ib['local_file']); ?>" class="aih-btn" style="padding:3px 8px; font-size:11px;">📎 View <?php echo strtoupper($ib['msg_type']); ?></a>
                                <?php else: ?>
                                <span style="font-size:11.5px;"><?php echo htmlspecialchars(mb_strimwidth((string)$ib['caption_text'], 0, 55, '...')); ?></span>
                                <?php endif; ?>
                            </td>
                            <td style="font-size:11.5px;">
                                <div><code><?php echo htmlspecialchars($ib['detected_action'] ?: '-'); ?></code> <?php if (!empty($ib['record_ref'])): ?><b style="color:var(--erp-green);">[<?php echo htmlspecialchars($ib['record_ref']); ?>]</b><?php endif; ?></div>
                                <div style="color:var(--erp-text-strong); margin-top:2px;"><?php echo htmlspecialchars($ib['preview_summary'] ?: ($ib['error_text'] ?: $ib['explanation'])); ?></div>
                            </td>
                            <td><span class="aih-pill <?php echo $cls; ?>"><?php echo htmlspecialchars($st); ?></span></td>
                            <td class="text-center" style="white-space:nowrap;">
                                <?php if ($st === 'Pending' || $st === 'Failed'): ?>
                                <button type="button" class="aih-btn success" style="padding:3px 9px; font-size:11px;" onclick="tgInboxAct(<?php echo intval($ib['id']); ?>,'commit')">✅ Save</button>
                                <button type="button" class="aih-btn" style="padding:3px 8px; font-size:11px;" onclick="tgInboxAct(<?php echo intval($ib['id']); ?>,'cancel')">✖</button>
                                <?php else: ?>
                                <span style="font-size:11px; color:var(--erp-text-muted);">Done</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; else: ?>
                        <tr><td colspan="5" class="text-center" style="padding:20px; color:var(--erp-text-muted);">No Telegram photos/messages processed yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ===================== TAB 1C: MOBILE APP & FACTORY IoT REST API v1 ===================== -->
    <div id="aih_pane_v1api" class="aih-pane" style="display:none;">
        <!-- Base URL & X-API-Key Header Strip -->
        <div class="aih-card mb-3">
            <div class="aih-sec">
                <span>📱📡 Unified Mobile App &amp; Factory IoT Hardware REST API v1</span>
                <div style="display:flex; gap:6px; flex-wrap:wrap;">
                    <span class="aih-pill ok">Stateless Auth + Session-Lock Free</span>
                    <span class="aih-pill info">True Hardware Idempotency</span>
                    <a class="aih-btn" style="padding:4px 10px; font-size:11.5px;" target="_blank" href="<?php echo $v1_base; ?>/health">Health Check ↗</a>
                    <a class="aih-btn" style="padding:4px 10px; font-size:11.5px;" target="_blank" href="<?php echo $v1_base; ?>/docs">OpenAPI v1 Spec ↗</a>
                </div>
            </div>
            <div class="row">
                <div class="col-md-6 mb-2">
                    <label class="aih-lbl">REST API v1 Base URL (Android / iOS / ESP32 / PLC / Modbus Gateway)</label>
                    <div style="display:flex; gap:6px;">
                        <input type="text" id="v1_base_url_inp" class="aih-input" value="<?php echo htmlspecialchars($v1_base); ?>" readonly style="font-family:monospace; font-weight:700;">
                        <button type="button" class="aih-btn info" onclick="aihCopy('v1_base_url_inp')">Copy URL</button>
                    </div>
                </div>
                <div class="col-md-6 mb-2">
                    <label class="aih-lbl">Header <code>X-API-Key</code> (or <code>Authorization: Bearer &lt;key&gt;</code>)</label>
                    <div style="display:flex; gap:6px;">
                        <input type="text" id="v1_api_key_inp" class="aih-input" value="<?php echo htmlspecialchars($in_key); ?>" readonly style="font-family:monospace; font-weight:700;">
                        <button type="button" class="aih-btn primary" onclick="aihCopy('v1_api_key_inp')">Copy X-API-Key</button>
                    </div>
                </div>
            </div>
            <div style="font-size:11.5px; color:var(--erp-text-muted); margin-top:2px;">
                Pass <code>X-Idempotency-Key</code> (or <code>X-Event-UID</code> / JSON <code>"event_uid"</code>) on every hardware or mobile <code>POST</code> — network retries automatically replay the cached <code>200 OK</code> response with <code>"idempotent_replay": true</code> instead of duplicating scale, PLC, meter, QC, or PO records!
            </div>
        </div>

        <div class="row">
            <!-- Left: Interactive Live Tester -->
            <div class="col-lg-6 mb-3">
                <div class="aih-card h-100 mb-0">
                    <div class="aih-sec">
                        <span>1. Live Mobile &amp; IoT Hardware Endpoint Tester</span>
                        <span class="aih-pill ok">Live DB Connected</span>
                    </div>

                    <div class="mb-2">
                        <label class="aih-lbl">Select Mobile App or Factory IoT Hardware Preset</label>
                        <select id="v1_preset_sel" class="aih-select" onchange="v1LoadPreset()">
                            <optgroup label="📡 Factory IoT Hardware Endpoints">
                                <option value="iot_scale_push">⚖️ Digital Weighing Scale — Push Spool Weight (POST /iot/scale/weight)</option>
                                <option value="iot_scale_latest">⚖️ Digital Weighing Scale — Read Latest Weight (GET /iot/scale/latest)</option>
                                <option value="iot_plc_pulse">⚙️ Tubular Strander / Closer PLC — Counter Pulse (POST /iot/plc/pulse)</option>
                                <option value="iot_energy_meter">⚡ Smart Energy Meter (Modbus) — Push kWh/kVAh/PF (POST /iot/energy/meter)</option>
                                <option value="iot_scanner_scan">🔫 2D QR / Barcode Gun — Scan Spool + Traceability (POST /iot/scanner/scan)</option>
                                <option value="iot_events">📡 IoT Live Hardware Telemetry Audit Stream (GET /iot/events)</option>
                                <option value="trace_lookup">🔗 Finish-to-RM 8-Stage Lot Traceability (GET /trace)</option>
                            </optgroup>
                            <optgroup label="📱 Owner &amp; Shop-Floor Mobile App Endpoints">
                                <option value="mob_dashboard">📱 Owner &amp; Plant Manager Dashboard (GET /mobile/dashboard)</option>
                                <option value="mob_dwm_get">✅ Today's DWM Shop-Floor &amp; ISO Checklist (GET /mobile/dwm)</option>
                                <option value="mob_dwm_toggle">☑️ Toggle DWM Checklist Task Done (POST /mobile/dwm/toggle)</option>
                                <option value="mob_approvals_get">🛡 Pending PO, Indent &amp; RM QC Approvals (GET /mobile/approvals)</option>
                                <option value="mob_approvals_act">👍 Approve / Reject PO (Stage→4 / Stage→3) (POST /mobile/approvals/action)</option>
                                <option value="mob_stock">📦 Live Store RM, WIP &amp; FG Wire Rope Stock (GET /mobile/stock)</option>
                                <option value="mob_production">⚙ Today's Wire Rope Production &amp; Active Plans (GET /mobile/production)</option>
                                <option value="mob_qc_spool">🔬 FG Spool QC Register &amp; Pending Runs (GET /mobile/qc/spool)</option>
                                <option value="mob_dispatch_scan">🚚 Loading-Bay Dispatch Spool QR Scan (POST /mobile/dispatch/scan)</option>
                                <option value="mob_attendance">👥 Daily HR Attendance Summary (GET /mobile/attendance)</option>
                            </optgroup>
                        </select>
                    </div>

                    <div class="row mb-2">
                        <div class="col-4">
                            <label class="aih-lbl">HTTP Method</label>
                            <select id="v1_method" class="aih-select" onchange="v1UpdateCurl()">
                                <option value="POST">POST</option>
                                <option value="GET">GET</option>
                            </select>
                        </div>
                        <div class="col-8">
                            <label class="aih-lbl">Endpoint Path (relative to <code>/api/v1</code>)</label>
                            <input type="text" id="v1_path" class="aih-input" value="/iot/scale/weight" style="font-family:monospace;" oninput="v1UpdateCurl()">
                        </div>
                    </div>

                    <div class="row mb-2">
                        <div class="col-md-5 mb-2 mb-md-0">
                            <label class="aih-lbl">Header <code>X-Device-ID</code></label>
                            <input type="text" id="v1_device_id" class="aih-input" value="SCALE-QC-01" style="font-family:monospace;" oninput="v1UpdateCurl()">
                        </div>
                        <div class="col-md-7">
                            <label class="aih-lbl">Header <code>X-Idempotency-Key</code> (Event UID)</label>
                            <div style="display:flex; gap:5px;">
                                <input type="text" id="v1_idem_key" class="aih-input" value="" style="font-family:monospace; font-size:11.5px;" oninput="v1UpdateCurl()">
                                <button type="button" class="aih-btn" style="padding:6px 10px; white-space:nowrap;" onclick="v1GenUid(true)" title="Generate new unique Event UID">↻ UID</button>
                            </div>
                        </div>
                    </div>

                    <div id="v1_body_wrap" class="mb-2">
                        <label class="aih-lbl">JSON Request Body (Editable)</label>
                        <textarea id="v1_body" class="aih-textarea" rows="8" oninput="v1UpdateCurl()"></textarea>
                    </div>

                    <div style="display:flex; gap:8px; flex-wrap:wrap; margin-top:10px;">
                        <button type="button" id="v1_btn_run" class="aih-btn primary" onclick="v1RunTest(false)">
                            ▶ Run Live API Test
                        </button>
                        <button type="button" id="v1_btn_replay" class="aih-btn success" onclick="v1RunTest(true)" title="Re-send the exact same X-Idempotency-Key to verify cached 200 OK idempotent replay">
                            ♻️ Test Idempotent Replay
                        </button>
                    </div>

                    <div class="mt-3">
                        <label class="aih-lbl">Copy-Ready Firmware / Mobile cURL Snippet</label>
                        <pre id="v1_curl_box" class="aih-code" style="font-size:11px; max-height:150px; margin:0;"></pre>
                    </div>
                </div>
            </div>

            <!-- Right: Live Response Viewer & Reference Table -->
            <div class="col-lg-6 mb-3">
                <div class="aih-card h-100 mb-0">
                    <div class="aih-sec">
                        <span>2. Live JSON v1 Envelope Response</span>
                        <div style="display:flex; gap:6px; align-items:center;">
                            <span id="v1_replay_badge" class="aih-pill ok" style="display:none;">♻️ IDEMPOTENT REPLAY ✓</span>
                            <span id="v1_status_badge" class="aih-pill info">Ready</span>
                        </div>
                    </div>

                    <pre id="v1_resp_out" class="aih-code" style="min-height:250px; max-height:360px;">Click "▶ Run Live API Test" on the left to execute a real REST API v1 request against Metalcore ERP.
Then click "♻️ Test Idempotent Replay" to re-send the exact same Event UID and verify zero-duplicate hardware retry protection!</pre>

                    <div class="aih-sec mt-3" style="margin-bottom:8px;">
                        <span>v1 Endpoint Quick Catalog (19 Routes)</span>
                        <span style="font-size:10.5px; color:var(--erp-text-muted); text-transform:none;">Click any row to load in tester</span>
                    </div>
                    <div class="table-responsive" style="max-height:235px; overflow-y:auto;">
                        <table class="aih-tbl">
                            <thead>
                                <tr><th>Method</th><th>Endpoint</th><th>Purpose</th></tr>
                            </thead>
                            <tbody>
                                <tr style="cursor:pointer;" onclick="$('#v1_preset_sel').val('iot_scale_push').trigger('change')"><td><span class="aih-pill warn">POST</span></td><td><code>/iot/scale/weight</code></td><td>Digital scale push + auto-sync undispatched FG spool weight</td></tr>
                                <tr style="cursor:pointer;" onclick="$('#v1_preset_sel').val('iot_scale_latest').trigger('change')"><td><span class="aih-pill info">GET</span></td><td><code>/iot/scale/latest</code></td><td>Read live scale weight &amp; freshness age</td></tr>
                                <tr style="cursor:pointer;" onclick="$('#v1_preset_sel').val('iot_plc_pulse').trigger('change')"><td><span class="aih-pill warn">POST</span></td><td><code>/iot/plc/pulse</code></td><td>Strander/Closer PLC length, Kg, RPM &amp; optional shift commit</td></tr>
                                <tr style="cursor:pointer;" onclick="$('#v1_preset_sel').val('iot_energy_meter').trigger('change')"><td><span class="aih-pill warn">POST</span></td><td><code>/iot/energy/meter</code></td><td>Modbus smart meter kWh/kVAh/PF &rarr; <code>energy_gate_reading</code></td></tr>
                                <tr style="cursor:pointer;" onclick="$('#v1_preset_sel').val('iot_scanner_scan').trigger('change')"><td><span class="aih-pill warn">POST</span></td><td><code>/iot/scanner/scan</code></td><td>2D QR/barcode gun spool lookup + traceability</td></tr>
                                <tr style="cursor:pointer;" onclick="$('#v1_preset_sel').val('iot_events').trigger('change')"><td><span class="aih-pill info">GET</span></td><td><code>/iot/events</code></td><td>Hardware telemetry stream, live scales &amp; PLC counters</td></tr>
                                <tr style="cursor:pointer;" onclick="$('#v1_preset_sel').val('trace_lookup').trigger('change')"><td><span class="aih-pill info">GET</span></td><td><code>/trace</code></td><td>8-stage Finish-to-RM Wire Rope &amp; Strand traceability</td></tr>
                                <tr style="cursor:pointer;" onclick="$('#v1_preset_sel').val('mob_dashboard').trigger('change')"><td><span class="aih-pill info">GET</span></td><td><code>/mobile/dashboard</code></td><td>Owner mobile KPIs, DWM, approvals &amp; IoT feed</td></tr>
                                <tr style="cursor:pointer;" onclick="$('#v1_preset_sel').val('mob_dwm_get').trigger('change')"><td><span class="aih-pill info">GET</span></td><td><code>/mobile/dwm</code></td><td>Daily / Weekly / Monthly checklist</td></tr>
                                <tr style="cursor:pointer;" onclick="$('#v1_preset_sel').val('mob_dwm_toggle').trigger('change')"><td><span class="aih-pill warn">POST</span></td><td><code>/mobile/dwm/toggle</code></td><td>Toggle DWM checklist item Done / Pending</td></tr>
                                <tr style="cursor:pointer;" onclick="$('#v1_preset_sel').val('mob_approvals_get').trigger('change')"><td><span class="aih-pill info">GET</span></td><td><code>/mobile/approvals</code></td><td>Pending POs, Indents &amp; Incoming RM QC hold</td></tr>
                                <tr style="cursor:pointer;" onclick="$('#v1_preset_sel').val('mob_approvals_act').trigger('change')"><td><span class="aih-pill warn">POST</span></td><td><code>/mobile/approvals/action</code></td><td>Approve PO (&rarr; Stage 4) or Reject PO (&rarr; Stage 3)</td></tr>
                                <tr style="cursor:pointer;" onclick="$('#v1_preset_sel').val('mob_stock').trigger('change')"><td><span class="aih-pill info">GET</span></td><td><code>/mobile/stock</code></td><td>Store RM/Consumables, Floor WIP/FG &amp; ready spools</td></tr>
                                <tr style="cursor:pointer;" onclick="$('#v1_preset_sel').val('mob_production').trigger('change')"><td><span class="aih-pill info">GET/POST</span></td><td><code>/mobile/production</code></td><td>Shop-floor Wire Rope production runs &amp; plans</td></tr>
                                <tr style="cursor:pointer;" onclick="$('#v1_preset_sel').val('mob_qc_spool').trigger('change')"><td><span class="aih-pill info">GET/POST</span></td><td><code>/mobile/qc/spool</code></td><td>Bobbin / Spool FG QC lookup &amp; inspection entry</td></tr>
                                <tr style="cursor:pointer;" onclick="$('#v1_preset_sel').val('mob_dispatch_scan').trigger('change')"><td><span class="aih-pill warn">POST</span></td><td><code>/mobile/dispatch/scan</code></td><td>Loading-bay spool QR eligibility &amp; invoice binding</td></tr>
                                <tr style="cursor:pointer;" onclick="$('#v1_preset_sel').val('mob_attendance').trigger('change')"><td><span class="aih-pill info">GET/POST</span></td><td><code>/mobile/attendance</code></td><td>Daily HR attendance punches &amp; summary</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ===================== TAB 2: DIRECT ERP TOOL TESTER (NO KEY NEEDED!) ===================== -->
    <div id="aih_pane_tester" class="aih-pane" style="display:none;">
        <div class="row">
            <div class="col-lg-7 mb-3">
                <div class="aih-card h-100 mb-0">
                    <div class="aih-sec">
                        <span>Test Any of the 19 ERP Write Actions Directly</span>
                        <span class="aih-pill ok">Works Offline / Zero API Key Needed</span>
                    </div>
                    <div class="mb-2">
                        <label class="aih-lbl">Choose ERP Action</label>
                        <select id="aih_test_action" class="aih-select" onchange="aihLoadSamplePayload()">
                            <?php foreach ($tools as $t): if ($t['name'] === 'query_erp_report') continue; ?>
                            <option value="<?php echo htmlspecialchars($t['name']); ?>">[<?php echo htmlspecialchars($t['module']); ?>] <?php echo htmlspecialchars($t['name']); ?> — <?php echo htmlspecialchars(mb_strimwidth($t['description'], 0, 68, '...')); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="aih-lbl">JSON Payload (Editable)</label>
                        <textarea id="aih_test_payload" class="aih-textarea" rows="11"></textarea>
                    </div>
                    <div style="display:flex; gap:8px; flex-wrap:wrap;">
                        <button type="button" class="aih-btn info" onclick="aihRunTester('preview')">🔍 Preview (Dry Run)</button>
                        <button type="button" class="aih-btn success" onclick="aihRunTester('commit')">✅ Commit &amp; Save Entry</button>
                    </div>
                    <pre id="aih_test_out" class="aih-code" style="margin-top:12px; max-height:260px; display:none;"></pre>
                </div>
            </div>

            <div class="col-lg-5 mb-3">
                <div class="aih-card h-100 mb-0">
                    <div class="aih-sec">
                        <span>Test Any of the 23 Live ERP Reports</span>
                        <span class="aih-pill info">GET/POST /Ai_api/query</span>
                    </div>
                    <div class="mb-2">
                        <label class="aih-lbl">Choose Report</label>
                        <select id="aih_test_report" class="aih-select">
                            <option value="production_report">production_report (Wire Rope &amp; Strand Output)</option>
                            <option value="pending_orders">pending_orders (FIFO Customer Demand)</option>
                            <option value="stock_store">stock_store (RM / Consumable / Other Stock)</option>
                            <option value="stock_wip_fg">stock_wip_fg (WIP Floor &amp; FG Ready Stock)</option>
                            <option value="dispatch_report">dispatch_report (Sales Dispatches &amp; Top Buyers)</option>
                            <option value="qc_fg_report">qc_fg_report (FG Spool QC Batches)</option>
                            <option value="qc_rm_report">qc_rm_report (Incoming RM QC)</option>
                            <option value="po_list">po_list (Purchase Orders)</option>
                            <option value="purchase_invoices">purchase_invoices (GRN / Supplier Bills)</option>
                            <option value="breakdowns">breakdowns (Machine Health &amp; Open BDs)</option>
                            <option value="gate_passes">gate_passes (RGP &amp; NRGP)</option>
                            <option value="energy_report">energy_report (Daily Gate kWh vs Production)</option>
                            <option value="hr_attendance">hr_attendance (Daily Punches)</option>
                            <option value="accounts_summary">accounts_summary (Cash, P&amp;L, Receivables, Payables)</option>
                            <option value="timeline">timeline (Live Multi-Dept Activity Feed)</option>
                            <option value="products">products</option>
                            <option value="customers">customers</option>
                            <option value="suppliers">suppliers</option>
                            <option value="machines">machines</option>
                        </select>
                    </div>
                    <button type="button" class="aih-btn primary" style="width:100%; justify-content:center;" onclick="aihRunQueryTest()">📊 Fetch Live JSON Report</button>
                    <pre id="aih_qtest_out" class="aih-code" style="margin-top:12px; max-height:360px; display:none;"></pre>
                </div>
            </div>
        </div>
    </div>

    <!-- ===================== TAB 3: EXTERNAL AI CONNECTOR & SETTINGS ===================== -->
    <div id="aih_pane_connect" class="aih-pane" style="display:none;">
        <div class="row">
            <div class="col-lg-6 mb-3">
                <div class="aih-card h-100 mb-0">
                    <div class="aih-sec">
                        <span>Built-In AI Vision &amp; Chat Provider Settings</span>
                        <span class="aih-pill <?php echo $has_llm ? 'ok' : 'warn'; ?>"><?php echo $has_llm ? 'Configured' : 'Not Set'; ?></span>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-2">
                            <label class="aih-lbl">AI Provider</label>
                            <select id="cfg_provider" class="aih-select" onchange="aihProviderChanged()">
                                <option value="gemini" <?php echo (($cfg['llm_provider'] ?? 'gemini') === 'gemini') ? 'selected' : ''; ?>>Google Gemini (Best for Photos + PDFs)</option>
                                <option value="openai" <?php echo (($cfg['llm_provider'] ?? '') === 'openai') ? 'selected' : ''; ?>>OpenAI (GPT-4o / GPT-4o-mini)</option>
                                <option value="claude" <?php echo (($cfg['llm_provider'] ?? '') === 'claude') ? 'selected' : ''; ?>>Anthropic Claude (Sonnet Vision)</option>
                                <option value="openai_compatible" <?php echo (($cfg['llm_provider'] ?? '') === 'openai_compatible') ? 'selected' : ''; ?>>OpenAI-Compatible (Ollama / OpenRouter / Groq)</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="aih-lbl">Model Name</label>
                            <input type="text" id="cfg_model" class="aih-input" value="<?php echo htmlspecialchars($cfg['llm_model'] ?? 'gemini-3.1-flash-lite'); ?>">
                        </div>
                        <div class="col-md-12 mb-2">
                            <label class="aih-lbl">Provider API Key <?php echo $has_llm ? "(Saved: {$llm_mask} — leave blank to keep)" : ''; ?></label>
                            <input type="password" id="cfg_llm_key" class="aih-input" placeholder="Paste Gemini / OpenAI / Claude API Key...">
                        </div>
                        <div class="col-md-12 mb-2">
                            <label class="aih-lbl">Custom Base URL (Optional — only for OpenRouter / Ollama)</label>
                            <input type="text" id="cfg_base_url" class="aih-input" value="<?php echo htmlspecialchars($cfg['llm_base_url'] ?? ''); ?>" placeholder="https://openrouter.ai/api/v1">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label style="font-size:12px; font-weight:700; cursor:pointer;">
                                <input type="checkbox" id="cfg_inbound_en" <?php echo !empty($cfg['inbound_enabled']) ? 'checked' : ''; ?>> Enable External AI REST API
                            </label>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label style="font-size:12px; font-weight:700; cursor:pointer;">
                                <input type="checkbox" id="cfg_autocommit" <?php echo !empty($cfg['allow_auto_commit']) ? 'checked' : ''; ?>> Allow External AI Commit (Save)
                            </label>
                        </div>
                    </div>
                    <button type="button" class="aih-btn primary" onclick="aihSaveSettings()">💾 Save AI Settings</button>
                    <span id="cfg_save_msg" style="margin-left:10px; font-size:12px; font-weight:700;"></span>
                </div>
            </div>

            <div class="col-lg-6 mb-3">
                <div class="aih-card h-100 mb-0">
                    <div class="aih-sec">
                        <span>Connect ChatGPT, Gemini, Claude, n8n or WhatsApp Bot</span>
                        <span class="aih-pill ok">REST + OpenAPI 3.1</span>
                    </div>
                    <div class="mb-2">
                        <label class="aih-lbl">Metalcore Inbound API Key (Header: <code>X-API-Key</code>)</label>
                        <div style="display:flex; gap:6px;">
                            <input type="text" id="cfg_in_key" class="aih-input" value="<?php echo htmlspecialchars($in_key); ?>" readonly style="font-family:monospace; font-weight:700;">
                            <button type="button" class="aih-btn info" onclick="aihCopy('cfg_in_key')">Copy</button>
                            <button type="button" class="aih-btn" onclick="aihRegenKey()">Regenerate</button>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="aih-lbl">Key API Endpoints (Paste OpenAPI URL directly into ChatGPT Custom GPT / n8n)</label>
                        <div class="aih-code">OpenAPI Spec : <?php echo $api_base; ?>/openapi
Master Context: <?php echo $api_base; ?>/context
Tool Catalog : <?php echo $api_base; ?>/tools
Query Report : POST <?php echo $api_base; ?>/query
Save Entry   : POST <?php echo $api_base; ?>/execute
Photo Vision : POST <?php echo $api_base; ?>/vision_extract</div>
                    </div>
                    <div>
                        <label class="aih-lbl">Quick cURL / n8n Example (Create Sales Invoice via AI)</label>
                        <div class="aih-code">curl -X POST "<?php echo $api_base; ?>/execute" \
  -H "Content-Type: application/json" \
  -H "X-API-Key: <?php echo htmlspecialchars($in_key); ?>" \
  -d '{"action":"create_dispatch_invoice","mode":"commit","payload":{"customer_name":"Abc","items":[{"product_name":"1.50 mm Strand (1x19) GI","grade":"62A","qty":200,"rate":165}]}}'</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ===================== TAB 4: AI AUDIT LOG ===================== -->
    <div id="aih_pane_logs" class="aih-pane" style="display:none;">
        <div class="aih-card">
            <div class="aih-sec">
                <span>AI Action Audit Log (Last 40 Operations)</span>
                <button type="button" class="aih-btn" onclick="aihRefreshLogs()">↻ Refresh Log</button>
            </div>
            <div class="table-responsive" style="max-height:420px; overflow-y:auto;">
                <table class="aih-tbl" id="aih_logs_tbl">
                    <thead>
                        <tr><th>Time</th><th>Source</th><th>Module / Action</th><th>Mode</th><th>Status</th><th>Ref</th><th>Summary</th></tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($logs)): foreach ($logs as $lg):
                            $st = $lg['status'] ?? '';
                            $cls = ($st === 'Committed') ? 'ok' : (($st === 'Preview') ? 'info' : 'bad');
                        ?>
                        <tr>
                            <td style="white-space:nowrap; font-size:11px;"><?php echo htmlspecialchars($lg['created_at']); ?></td>
                            <td><span class="aih-pill info"><?php echo htmlspecialchars($lg['source']); ?></span></td>
                            <td><b><?php echo htmlspecialchars($lg['module_name']); ?></b><div style="font-size:11px; color:var(--erp-text-muted);"><?php echo htmlspecialchars($lg['action_name']); ?></div></td>
                            <td><?php echo htmlspecialchars($lg['mode']); ?></td>
                            <td><span class="aih-pill <?php echo $cls; ?>"><?php echo htmlspecialchars($st); ?></span></td>
                            <td style="font-weight:700;"><?php echo htmlspecialchars($lg['record_ref'] ?: '—'); ?></td>
                            <td style="font-size:11.5px;"><?php echo htmlspecialchars($lg['summary']); ?></td>
                        </tr>
                        <?php endforeach; else: ?>
                        <tr><td colspan="7" class="text-center" style="padding:20px; color:var(--erp-text-muted);">No AI actions logged yet. Run a Preview in Tab 2 to test!</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
var AIH_API = '<?php echo $api_base; ?>';
var V1_API  = '<?php echo $v1_base; ?>';
var TG_API  = '<?php echo $tg_base; ?>';
var TG_POLL_TIMER = null;
var AIH_LAST_FILE_HASH = '';
var AIH_TOOLS = <?php echo json_encode($tools); ?>;

function tgSaveBot() {
    var tok = $.trim($('#tg_bot_token').val() || '');
    if (!tok) { $('#tg_save_msg').css('color', 'var(--erp-red)').text('Paste Bot Token first.'); return; }
    $('#tg_save_msg').css('color', 'var(--erp-amber)').text('Verifying with Telegram...');
    $.ajax({
        url: TG_API + '/save_bot', type: 'POST', contentType: 'application/json', dataType: 'json',
        data: JSON.stringify({ telegram_bot_token: tok })
    }).done(function(res) {
        if (res && res.ok) {
            $('#tg_status_pill').attr('class', 'aih-pill ok').text('@' + (res.bot_username || 'Bot') + ' Connected ✓');
            $('#tg_save_msg').css('color', 'var(--erp-green)').text('✓ Connected to @' + (res.bot_username || 'Bot') + '!');
            $('#tg_bot_token').val('');
        } else {
            $('#tg_save_msg').css('color', 'var(--erp-red)').text(res.error || 'Failed');
        }
    }).fail(function(xhr) {
        var msg = 'Failed';
        try { msg = JSON.parse(xhr.responseText).error || msg; } catch(e) {}
        $('#tg_save_msg').css('color', 'var(--erp-red)').text(msg);
    });
}

function tgPollNow() {
    $('#tg_poll_status').text('⏳ Checking Telegram for new group photos / commands...');
    $.getJSON(TG_API + '/poll_now', function(res) {
        if (!res || !res.ok) {
            $('#tg_poll_status').css('color', 'var(--erp-red)').text('⚠️ ' + (res ? res.error : 'Poll failed'));
            return;
        }
        var note = (res.notes && res.notes.length) ? (' — ' + res.notes.join(' | ')) : '';
        $('#tg_poll_status').css('color', 'var(--erp-green)').text('✓ Checked at ' + new Date().toLocaleTimeString() + ' • New Updates: ' + (res.fetched || 0) + ' • Handled: ' + (res.processed || 0) + note);
        if ((res.processed || 0) > 0 || (res.fetched || 0) > 0) {
            // Reload view smoothly to show newly discovered groups & inbox items
            if (typeof showPage === 'function' && !TG_POLL_TIMER) {
                showPage('Welcome/ai_hub');
            }
        }
    }).fail(function() {
        $('#tg_poll_status').css('color', 'var(--erp-red)').text('⚠️ Poll request failed.');
    });
}

function tgToggleAutoPoll() {
    if (TG_POLL_TIMER) {
        clearInterval(TG_POLL_TIMER);
        TG_POLL_TIMER = null;
        $('#tg_poll_toggle').attr('class', 'aih-btn success').text('▶ Start Live Listening (Every 5s)');
        $('#tg_poll_status').css('color', 'var(--erp-text-muted)').text('Paused live listening.');
    } else {
        tgPollNow();
        TG_POLL_TIMER = setInterval(tgPollNow, 5000);
        $('#tg_poll_toggle').attr('class', 'aih-btn primary').text('⏸ Stop Live Listening (Running...)');
    }
}

function tgSaveGroupRow(btn) {
    var $tr = $(btn).closest('tr');
    var payload = {
        chat_id: String($tr.data('chat')),
        module_action: $tr.find('.tg-act-sel').val(),
        auto_commit: parseInt($tr.find('.tg-mode-sel').val(), 10) || 0,
        is_active: $tr.find('.tg-en-chk').is(':checked') ? 1 : 0
    };
    $.ajax({
        url: TG_API + '/save_group', type: 'POST', contentType: 'application/json', dataType: 'json',
        data: JSON.stringify(payload)
    }).done(function(res) {
        if (res && res.ok) {
            $(btn).text('Saved ✓');
            setTimeout(function(){ $(btn).text('Save'); }, 1500);
        }
    });
}

function tgInboxAct(id, op) {
    if (op === 'commit' && !confirm('Confirm and save this Telegram scanned entry into Metalcore ERP?')) return;
    $.ajax({
        url: TG_API + '/inbox_action', type: 'POST', contentType: 'application/json', dataType: 'json',
        data: JSON.stringify({ id: id, op: op })
    }).done(function(res) {
        alert(res && res.ok ? ('✅ ' + (res.summary || 'Done!')) : ('❌ ' + (res.error || 'Failed')));
        if (typeof showPage === 'function') showPage('Welcome/ai_hub');
    }).fail(function(xhr) {
        alert('Error: ' + xhr.responseText);
    });
}

function tgSetWebhook() {
    var u = $.trim($('#tg_webhook_url').val() || '');
    if (!u) { alert('Enter HTTPS webhook URL.'); return; }
    $.ajax({ url: TG_API + '/set_webhook', type: 'POST', contentType: 'application/json', dataType: 'json', data: JSON.stringify({ webhook_url: u }) })
     .done(function(r){ alert(r.ok ? '✅ Webhook set!' : ('❌ ' + (r.description || r.error))); });
}

function tgClearWebhook() {
    $.ajax({ url: TG_API + '/set_webhook', type: 'POST', contentType: 'application/json', dataType: 'json', data: JSON.stringify({ webhook_url: '' }) })
     .done(function(r){ $('#tg_webhook_url').val(''); alert(r.message || 'Switched to Localhost Polling!'); });
}

function tgSaveSecurity() {
    var strict = $('#tg_strict_chk').is(':checked') ? 1 : 0;
    var ids    = $.trim($('#tg_allowed_ids').val() || '');
    $.ajax({
        url: TG_API + '/save_security', type: 'POST', contentType: 'application/json', dataType: 'json',
        data: JSON.stringify({ strict: strict, allowed_user_ids: ids })
    }).done(function(res) {
        if (res && res.ok) {
            $('#tg_allowed_ids').val(res.allowed_user_ids || '');
            var locked = (res.strict && res.allowed_user_ids);
            $('#tg_lock_badge').attr('class', 'aih-pill ' + (locked ? 'ok' : 'warn')).text(locked ? 'LOCKED ✓' : 'Unlocked');
            $('#tg_sec_msg').css('color', 'var(--erp-green)').text(locked ? ('✓ Bot locked to User ID(s): ' + res.allowed_user_ids) : 'Whitelist disabled.');
        }
    });
}

function aihSwitchTab(btn, key) {
    $('.aih-tab').removeClass('active'); $(btn).addClass('active');
    $('.aih-pane').hide(); $('#aih_pane_' + key).show();
    if (key === 'tester' && !$('#aih_test_payload').val()) aihLoadSamplePayload();
    if (key === 'v1api' && !$('#v1_idem_key').val()) v1LoadPreset();
}

function aihSetPrompt(txt) { $('#aih_prompt').val(txt); }

function aihPreviewFile(inp) {
    var f = inp.files && inp.files[0];
    if (!f) return;
    $('#aih_drop_lbl').text('📎 Selected: ' + f.name + ' (' + Math.round(f.size / 1024) + ' KB)');
    if (f.type && f.type.indexOf('image/') === 0) {
        var r = new FileReader();
        r.onload = function(e) { $('#aih_img_prev').attr('src', e.target.result).show(); };
        r.readAsDataURL(f);
    } else {
        $('#aih_img_prev').hide();
    }
}

function aihRunVision() {
    var fd = new FormData();
    var f = document.getElementById('aih_file').files[0];
    if (f) fd.append('file', f);
    fd.append('prompt', $('#aih_prompt').val() || '');
    fd.append('module_hint', $('#aih_module_hint').val() || 'auto');

    $('#aih_btn_scan').prop('disabled', true).text('⏳ Scanning & Analyzing with AI...');
    $('#aih_res_badge').attr('class', 'aih-pill warn').text('Processing...');
    $('#aih_commit_out').html('');

    $.ajax({
        url: AIH_API + '/vision_extract',
        type: 'POST', data: fd, processData: false, contentType: false, dataType: 'json'
    }).done(function(res) {
        $('#aih_result_empty').hide();
        $('#aih_result_box').show();
        if (!res || !res.ok) {
            $('#aih_res_badge').attr('class', 'aih-pill bad').text('Error');
            $('#aih_explanation').html('<b>Error:</b> ' + (res && res.error ? res.error : 'Failed'));
            $('#aih_action_area, #aih_query_area').hide();
            return;
        }
        $('#aih_explanation').html('<b>AI Summary:</b> ' + (res.explanation || 'Data extracted successfully.'));
        if (res.intent === 'query') {
            var qres = res.query_result || {};
            $('#aih_res_badge').attr('class', 'aih-pill info').text('Report: ' + (qres.report || res.report));
            $('#aih_action_area').hide();
            $('#aih_query_area').show();
            $('#aih_query_ans').text(qres.answer_text || res.explanation || 'Report loaded.');
            $('#aih_query_pre').text(JSON.stringify(qres, null, 2));
        } else {
            $('#aih_query_area').hide();
            $('#aih_action_area').show();
            AIH_LAST_FILE_HASH = res.file_hash || '';
            $('#aih_det_action').val(res.action || '');
            $('#aih_det_payload').val(JSON.stringify(res.payload || {}, null, 2));
            var pv = res.preview || {};
            if (pv.ok) {
                $('#aih_res_badge').attr('class', 'aih-pill ok').text('Preview Ready ✓');
                $('#aih_prev_summary').css('color', 'var(--erp-green)').text(pv.summary || 'Valid');
                $('#aih_commit_out').html('');
            } else {
                $('#aih_res_badge').attr('class', 'aih-pill bad').text('Validation Blocked');
                $('#aih_prev_summary').css('color', 'var(--erp-red)').text(pv.error || 'Check required fields');
                if (pv.validation_errors && pv.validation_errors.length) {
                    var html = '<div style="padding:10px 13px; border-radius:9px; background:var(--erp-red-soft); color:var(--erp-red); font-size:12px; font-weight:700;">🚫 Entry Blocked — Fix missing fields in JSON above:<ul style="margin:5px 0 0 18px;">';
                    pv.validation_errors.forEach(function(er){ html += '<li>' + er + '</li>'; });
                    html += '</ul></div>';
                    $('#aih_commit_out').html(html);
                }
            }
        }
    }).fail(function(xhr) {
        var msg = 'Request failed';
        try { msg = JSON.parse(xhr.responseText).error || msg; } catch(e) {}
        $('#aih_result_empty').hide(); $('#aih_result_box').show();
        $('#aih_action_area, #aih_query_area').hide();
        $('#aih_res_badge').attr('class', 'aih-pill bad').text('Error');
        $('#aih_explanation').html('<b>Note:</b> ' + msg);
    }).always(function() {
        $('#aih_btn_scan').prop('disabled', false).text('✨ Analyze with AI & Generate Safe Preview');
    });
}

function aihExecDetected(mode) {
    var act = $('#aih_det_action').val();
    var payload;
    try { payload = JSON.parse($('#aih_det_payload').val()); }
    catch(e) { alert('Invalid JSON payload: ' + e.message); return; }

    $.ajax({
        url: AIH_API + '/execute', type: 'POST', contentType: 'application/json', dataType: 'json',
        data: JSON.stringify({ action: act, mode: mode, payload: payload, file_hash: AIH_LAST_FILE_HASH })
    }).done(function(res) {
        if (res.ok) {
            if (mode === 'preview') {
                $('#aih_res_badge').attr('class', 'aih-pill ok').text('Preview Valid ✓');
                $('#aih_prev_summary').css('color', 'var(--erp-green)').text(res.summary || 'Valid');
            } else {
                $('#aih_res_badge').attr('class', 'aih-pill ok').text('Saved to ERP ✓');
                var links = '';
                if (res.full_view_url)  links += ' <a class="aih-btn info" style="padding:4px 10px; font-size:11.5px;" href="' + res.full_view_url + '">Open Record &rarr;</a>';
                if (res.full_print_url) links += ' <a class="aih-btn primary" target="_blank" style="padding:4px 10px; font-size:11.5px;" href="' + res.full_print_url + '">🖨 Print</a>';
                $('#aih_commit_out').html('<div style="padding:11px 14px; border-radius:10px; background:var(--erp-green-soft); color:var(--erp-green); font-weight:700;">✅ ' + res.summary + '<div style="margin-top:8px;">' + links + '</div></div>');
            }
        } else {
            $('#aih_prev_summary').css('color', 'var(--erp-red)').text(res.error || 'Validation failed');
        }
    }).fail(function(xhr) {
        var msg = 'Execution failed';
        try { msg = JSON.parse(xhr.responseText).error || msg; } catch(e) {}
        $('#aih_commit_out').html('<div style="padding:10px; border-radius:8px; background:var(--erp-red-soft); color:var(--erp-red); font-weight:700;">❌ ' + msg + '</div>');
    });
}

function aihLoadSamplePayload() {
    var name = $('#aih_test_action').val();
    var found = AIH_TOOLS.find(function(t){ return t.name === name; });
    $('#aih_test_payload').val(JSON.stringify(found ? found.sample_payload : {}, null, 2));
}

function aihRunTester(mode) {
    var act = $('#aih_test_action').val();
    var payload;
    try { payload = JSON.parse($('#aih_test_payload').val()); }
    catch(e) { alert('Invalid JSON: ' + e.message); return; }

    $('#aih_test_out').show().text('Running ' + mode + '...');
    $.ajax({
        url: AIH_API + '/execute', type: 'POST', contentType: 'application/json', dataType: 'json',
        data: JSON.stringify({ action: act, mode: mode, payload: payload, file_hash: AIH_LAST_FILE_HASH })
    }).done(function(res) {
        $('#aih_test_out').text(JSON.stringify(res, null, 2));
    }).fail(function(xhr) {
        $('#aih_test_out').text(xhr.responseText || 'Request failed');
    });
}

function aihRunQueryTest() {
    var rep = $('#aih_test_report').val();
    $('#aih_qtest_out').show().text('Fetching ' + rep + '...');
    $.ajax({
        url: AIH_API + '/query', type: 'POST', contentType: 'application/json', dataType: 'json',
        data: JSON.stringify({ report: rep, limit: 25 })
    }).done(function(res) {
        $('#aih_qtest_out').text(JSON.stringify(res, null, 2));
    }).fail(function(xhr) {
        $('#aih_qtest_out').text(xhr.responseText || 'Failed');
    });
}

function aihProviderChanged() {
    var p = $('#cfg_provider').val();
    var defaults = { gemini: 'gemini-3.1-flash-lite', openai: 'gpt-4o-mini', claude: 'claude-3-5-sonnet-20241022', openai_compatible: 'google/gemini-3.1-flash-lite' };
    $('#cfg_model').val(defaults[p] || '');
}

function aihSaveSettings() {
    var body = {
        llm_provider: $('#cfg_provider').val(),
        llm_model: $('#cfg_model').val(),
        llm_api_key: $('#cfg_llm_key').val(),
        llm_base_url: $('#cfg_base_url').val(),
        inbound_enabled: $('#cfg_inbound_en').is(':checked') ? 1 : 0,
        allow_auto_commit: $('#cfg_autocommit').is(':checked') ? 1 : 0
    };
    $.ajax({
        url: AIH_API + '/save_settings', type: 'POST', contentType: 'application/json', dataType: 'json',
        data: JSON.stringify(body)
    }).done(function(res) {
        $('#cfg_save_msg').css('color', 'var(--erp-green)').text('✓ Saved successfully!');
        $('#cfg_llm_key').val('');
    }).fail(function() {
        $('#cfg_save_msg').css('color', 'var(--erp-red)').text('Failed to save.');
    });
}

function aihCopy(id) {
    var el = document.getElementById(id);
    if (!el) return;
    el.select(); document.execCommand('copy');
    if (typeof toastr !== 'undefined') toastr.success('Copied to clipboard!');
}

function aihRegenKey() {
    if (!confirm('Regenerate Inbound API Key? Old external connections will need the new key.')) return;
    $.post(AIH_API + '/regenerate_key', {}, function(res) {
        if (res && res.ok) {
            $('#cfg_in_key').val(res.inbound_api_key);
            $('#v1_api_key_inp').val(res.inbound_api_key);
            v1UpdateCurl();
        }
    }, 'json');
}

var V1_LAST_SENT_UID = '';
var V1_PRESETS = {
    iot_scale_push: {
        method: 'POST', path: '/iot/scale/weight', device: 'SCALE-QC-01',
        body: { scale_id: 'SCALE-QC-01', location_dept: 'QC / Packing', gross_wt_kg: 64.50, tare_wt_kg: 2.50, net_wt_kg: 62.00, unit: 'Kg', is_stable: true, ref_type: 'spool', ref_code: 'SP-101' }
    },
    iot_scale_latest: {
        method: 'GET', path: '/iot/scale/latest?scale_id=SCALE-QC-01', device: 'SCALE-QC-01', body: null
    },
    iot_plc_pulse: {
        method: 'POST', path: '/iot/plc/pulse', device: 'PLC-TS-01',
        body: { device_id: 'PLC-TS-01', machine_name: '165/6 TS-01', shift: 'A', machine_state: 'RUNNING', rpm: 1420, line_speed_mpm: 38.5, length_mtr: 5400, weight_kg: 61.5, spools_done: 1, wire_breaks: 0, run_minutes: 145, commit_shift: false }
    },
    iot_energy_meter: {
        method: 'POST', path: '/iot/energy/meter', device: 'METER-GATE-01',
        body: { device_id: 'METER-GATE-01', meter_name: 'Main Gate Meter (Grid)', reading_date: '<?php echo date("Y-m-d"); ?>', curr_kwh: 251450, curr_kvah: 255280, power_factor: 0.985, max_demand_kva: 142.5 }
    },
    iot_scanner_scan: {
        method: 'POST', path: '/iot/scanner/scan', device: 'QR-GUN-01',
        body: { code: 'SP-101', station: 'PACKING', include_trace: true }
    },
    iot_events: {
        method: 'GET', path: '/iot/events?limit=25', device: 'IOT-MONITOR', body: null
    },
    trace_lookup: {
        method: 'GET', path: '/trace?q=SP-101', device: 'MOBILE-APP', body: null
    },
    mob_dashboard: {
        method: 'GET', path: '/mobile/dashboard', device: 'OWNER-MOBILE-01', body: null
    },
    mob_dwm_get: {
        method: 'GET', path: '/mobile/dwm', device: 'OWNER-MOBILE-01', body: null
    },
    mob_dwm_toggle: {
        method: 'POST', path: '/mobile/dwm/toggle', device: 'OWNER-MOBILE-01',
        body: { task_id: 1, checked: 1 }
    },
    mob_approvals_get: {
        method: 'GET', path: '/mobile/approvals', device: 'OWNER-MOBILE-01', body: null
    },
    mob_approvals_act: {
        method: 'POST', path: '/mobile/approvals/action', device: 'OWNER-MOBILE-01',
        body: { type: 'po', po_id: 1, decision: 'approve', remarks: 'Approved via Owner Mobile App (Direct Stage 4)' }
    },
    mob_stock: {
        method: 'GET', path: '/mobile/stock?category=ALL', device: 'OWNER-MOBILE-01', body: null
    },
    mob_production: {
        method: 'GET', path: '/mobile/production', device: 'FLOOR-TAB-01', body: null
    },
    mob_qc_spool: {
        method: 'GET', path: '/mobile/qc/spool', device: 'QC-TAB-01', body: null
    },
    mob_dispatch_scan: {
        method: 'POST', path: '/mobile/dispatch/scan', device: 'DISP-GUN-01',
        body: { code: 'SP-101', bind_to_dispatch: false }
    },
    mob_attendance: {
        method: 'GET', path: '/mobile/attendance', device: 'HR-GATE-01', body: null
    }
};

function v1GenUid(updateCurl) {
    var uid = 'evt_' + Date.now() + '_' + Math.random().toString(36).substr(2, 6);
    $('#v1_idem_key').val(uid);
    if (updateCurl) v1UpdateCurl();
    return uid;
}

function v1LoadPreset() {
    var k = $('#v1_preset_sel').val();
    var p = V1_PRESETS[k] || V1_PRESETS.iot_scale_push;
    $('#v1_method').val(p.method);
    $('#v1_path').val(p.path);
    $('#v1_device_id').val(p.device || 'DEVICE-01');
    V1_LAST_SENT_UID = '';
    v1GenUid(false);
    if (p.method === 'GET' || !p.body) {
        $('#v1_body').val('');
        $('#v1_body_wrap').hide();
    } else {
        $('#v1_body_wrap').show();
        $('#v1_body').val(JSON.stringify(p.body, null, 2));
    }
    v1UpdateCurl();
}

function v1UpdateCurl() {
    var method = $('#v1_method').val() || 'GET';
    var path   = $.trim($('#v1_path').val() || '/health');
    if (path.charAt(0) !== '/') path = '/' + path;
    var key    = $.trim($('#v1_api_key_inp').val() || '<YOUR_X_API_KEY>');
    var dev    = $.trim($('#v1_device_id').val() || '');
    var uid    = $.trim($('#v1_idem_key').val() || '');
    if (method === 'GET') $('#v1_body_wrap').hide(); else $('#v1_body_wrap').show();

    var cmd = 'curl -X ' + method + ' "' + V1_API + path + '" \\\n'
            + '  -H "X-API-Key: ' + key + '"';
    if (dev) cmd += ' \\\n  -H "X-Device-ID: ' + dev + '"';
    if (method === 'POST') {
        if (uid) cmd += ' \\\n  -H "X-Idempotency-Key: ' + uid + '"';
        var rawBody = $.trim($('#v1_body').val() || '{}');
        var compact = rawBody;
        try { compact = JSON.stringify(JSON.parse(rawBody)); } catch (e) {}
        cmd += ' \\\n  -H "Content-Type: application/json" \\\n  -d \'' + compact.replace(/'/g, "'\\''") + '\'';
    }
    $('#v1_curl_box').text(cmd);
}

function v1RunTest(isReplay) {
    var method = $('#v1_method').val() || 'GET';
    var path   = $.trim($('#v1_path').val() || '/health');
    if (path.charAt(0) !== '/') path = '/' + path;

    if (isReplay && method === 'GET') {
        alert('Idempotency replay applies to POST write endpoints (e.g. Scale, PLC, Energy Meter, DWM Toggle, PO Approval). Select a POST preset first!');
        return;
    }

    var uid = $.trim($('#v1_idem_key').val() || '');
    if (method === 'POST') {
        if (isReplay) {
            if (!V1_LAST_SENT_UID && !uid) {
                alert('Run "▶ Run Live API Test" once first so an Event UID is stored in erp_api_idempotency, then click "♻️ Test Idempotent Replay"!');
                return;
            }
            uid = V1_LAST_SENT_UID || uid;
            $('#v1_idem_key').val(uid);
        } else {
            // If current UID was already sent once, generate a fresh UID for a clean new write test
            if (!uid || uid === V1_LAST_SENT_UID) {
                uid = v1GenUid(false);
            }
        }
    }

    var bodyStr = '';
    if (method === 'POST') {
        var raw = $.trim($('#v1_body').val() || '{}');
        try {
            var parsed = JSON.parse(raw);
            bodyStr = JSON.stringify(parsed);
        } catch (e) {
            alert('Invalid JSON Request Body: ' + e.message);
            return;
        }
    }
    v1UpdateCurl();

    var headers = {};
    var apiKey = $.trim($('#v1_api_key_inp').val() || '');
    var devId  = $.trim($('#v1_device_id').val() || '');
    if (apiKey) headers['X-API-Key'] = apiKey;
    if (devId)  headers['X-Device-ID'] = devId;
    if (method === 'POST' && uid) headers['X-Idempotency-Key'] = uid;

    var t0 = performance.now();
    $('#v1_replay_badge').hide();
    $('#v1_status_badge').attr('class', 'aih-pill warn').text('⏳ Calling ' + method + ' ' + path + '...');
    $('#v1_btn_run, #v1_btn_replay').prop('disabled', true);

    $.ajax({
        url: V1_API + path,
        type: method,
        headers: headers,
        contentType: method === 'POST' ? 'application/json; charset=utf-8' : undefined,
        data: method === 'POST' ? bodyStr : undefined,
        dataType: 'json'
    }).done(function(res, _ts, xhr) {
        var ms = Math.round(performance.now() - t0);
        if (method === 'POST' && res && res.ok) {
            V1_LAST_SENT_UID = uid;
        }
        $('#v1_status_badge').attr('class', 'aih-pill ok').text('HTTP ' + (xhr.status || 200) + ' OK • ' + ms + ' ms');
        if (res && res.idempotent_replay) {
            $('#v1_replay_badge').show();
        }
        $('#v1_resp_out').text(JSON.stringify(res, null, 2));
    }).fail(function(xhr) {
        var ms = Math.round(performance.now() - t0);
        $('#v1_status_badge').attr('class', 'aih-pill bad').text('HTTP ' + (xhr.status || 400) + ' • ' + ms + ' ms');
        var out = xhr.responseText || 'Request failed';
        try { out = JSON.stringify(JSON.parse(out), null, 2); } catch (e) {}
        $('#v1_resp_out').text(out);
    }).always(function() {
        $('#v1_btn_run, #v1_btn_replay').prop('disabled', false);
    });
}

function aihRefreshLogs() {
    $.getJSON(AIH_API + '/logs', function(res) {
        if (!res || !res.ok) return;
        var html = '';
        (res.logs || []).forEach(function(lg) {
            var cls = (lg.status === 'Committed') ? 'ok' : ((lg.status === 'Preview') ? 'info' : 'bad');
            html += '<tr><td style="font-size:11px; white-space:nowrap;">' + lg.created_at + '</td>' +
                    '<td><span class="aih-pill info">' + lg.source + '</span></td>' +
                    '<td><b>' + lg.module_name + '</b><div style="font-size:11px; color:var(--erp-text-muted);">' + lg.action_name + '</div></td>' +
                    '<td>' + lg.mode + '</td>' +
                    '<td><span class="aih-pill ' + cls + '">' + lg.status + '</span></td>' +
                    '<td><b>' + (lg.record_ref || '—') + '</b></td>' +
                    '<td style="font-size:11.5px;">' + (lg.summary || '') + '</td></tr>';
        });
        $('#aih_logs_tbl tbody').html(html || '<tr><td colspan="7" class="text-center" style="padding:20px;">No logs yet.</td></tr>');
    });
}

$(document).ready(function() { aihLoadSamplePayload(); v1LoadPreset(); });
</script>
