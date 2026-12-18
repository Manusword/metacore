<?php //print_r($com);?>
<!-- ============ Body content start ============= -->
<div class="main-content">
    <div class="breadcrumb">
        <h1>Settings</h1>
    </div>

    <div class="separator-breadcrumb border-top"></div>
    <div class="row">
      <div class="col-md-2"></div>
      <div class="col-md-8">

        <!-- TABS -->
        <ul class="nav nav-tabs mb-3">
            <li class="nav-item"><a class="nav-link active" data-toggle="tab" href="#tab-company">Company</a></li>
            <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab-other">Attendance</a></li>
            <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab-print">Print</a></li>
            <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab-design">Design</a></li>
            <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab-email">Email</a></li>
            <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab-security">Security</a></li>
            <li class="nav-item"><a class="nav-link text-warning" data-toggle="tab" href="#tab-period-lock"><i class="i-Lock-2"></i> Period Lock</a></li>
        </ul>

        <div class="tab-content">

            <!-- ================= COMPANY ================= -->
            <div class="tab-pane fade show active" id="tab-company">
                <div class="card">
                    <div class="card-body">
                        <h4>Company Settings</h4>
                        <div class="row">

                            <div class="col-md-12">
                                <label>Company Name</label>
                                <input type="text" id="company_name" class="form-control"  value="<?php if(!empty($com[0])) echo $com[0]['full_name'];?>">
                            </div>

                           
                            <div class="col-md-4">
                                <label>City</label>
                                <input type="text" id="company_city" class="form-control" value="<?php if(!empty($com[0])) echo $com[0]['city'];?>">
                            </div>

                            <div class="col-md-4">
                                <label>State</label>
                                <input type="text" id="company_state" class="form-control" value="<?php if(!empty($com[0])) echo $com[0]['state'];?>">
                            </div>

                            <div class="col-md-4">
                                <label>State Code</label>
                                <input type="text" id="state_code" class="form-control" value="<?php if(!empty($com[0])) echo $com[0]['state_code'];?>">
                            </div>

                            <div class="col-md-12">
                                <label>GST No</label>
                                <input type="text" id="company_gst" class="form-control" value="<?php if(!empty($com[0])) echo $com[0]['gstno'];?>">
                            </div>

                            <div class="col-md-12">
                                <label>Full Address (Print)</label>
                                <textarea id="company_address" class="form-control"><?php if(!empty($com[0])) echo $com[0]['full_address'];?></textarea>
                            </div>
                        </div>

                        <div class="text-center mt-4">
                            <button class="btn btn-success" onclick="saveCompany()">Save Company Page</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ================= PRINT ================= -->
            <div class="tab-pane fade" id="tab-print">
                <div class="card">
                    <div class="card-body">
                        <h4>Print Settings</h4>

                        <div class="row">
                            <div class="col-md-6">
                                <label>Print Email</label>
                                <input type="text" id="print_email" class="form-control" value="<?php if(!empty($com[0])) echo $com[0]['email'];?>">
                            </div>

                            <div class="col-md-6">
                                <label>Print Mobile</label>
                                <input type="text" id="print_mobile" class="form-control" value="<?php if(!empty($com[0])) echo $com[0]['mob1'];?>">
                            </div>

                             <div class="col-md-12">
                                <label>Asset List</label>
                                <input type="text" id="asset_list" class="form-control" value="<?php if(!empty($com[00])) echo $com[0]['assetList'];?>">
                            </div>
                        </div>

                        <div class="text-center mt-4">
                            <button class="btn btn-success" onclick="savePrint()">Save Print Page</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ================= EMAIL ================= -->
            <?php
                $com_row = !empty($com[0]) ? $com[0] : array();
                $mail_enabled = isset($com_row['mail_enabled']) && $com_row['mail_enabled'] !== '' ? $com_row['mail_enabled'] : 'Yes';
                $mail_encryption = !empty($com_row['mail_encryption']) ? $com_row['mail_encryption'] : 'ssl';
                $mail_from_name = !empty($com_row['mail_from_name']) ? $com_row['mail_from_name'] : (!empty($com_row['full_name']) ? $com_row['full_name'] : 'MetalCore Industries');
                $mail_reply_to = isset($com_row['mail_reply_to']) ? $com_row['mail_reply_to'] : '';
                $mail_imap_server = !empty($com_row['mail_imap_server']) ? $com_row['mail_imap_server'] : (!empty($com_row['mail_server']) ? $com_row['mail_server'] : '');
                $mail_imap_port = !empty($com_row['mail_imap_port']) ? $com_row['mail_imap_port'] : '993';
                $mail_pop3_port = !empty($com_row['mail_pop3_port']) ? $com_row['mail_pop3_port'] : '995';
                $saved_modules = array();
                if (!empty($com_row['mail_modules_json'])) {
                    $dec = json_decode($com_row['mail_modules_json'], true);
                    if (is_array($dec)) $saved_modules = $dec;
                }
                $email_module_catalog = array(
                    'send_indent'            => array('label' => 'Send Purchase Indent',       'desc' => 'Purchase Indent approval / supplier enquiry mail', 'group' => 'Procurement'),
                    'send_po'                => array('label' => 'Send Purchase Order (PO)',   'desc' => 'Send approved PO PDF / details to Supplier',       'group' => 'Procurement'),
                    'send_jobwork'           => array('label' => 'Send Job Work Challan',      'desc' => 'Job Work / 57F4 issue & return notifications',     'group' => 'Store & Gate'),
                    'send_rgp'               => array('label' => 'RGP (Returnable Gate Pass)', 'desc' => 'Returnable Gate Pass (RGP / NGP) dispatch mail',   'group' => 'Store & Gate'),
                    'send_nrgp'              => array('label' => 'NRGP (Non-Returnable Pass)', 'desc' => 'Non-Returnable Gate Pass notification mail',       'group' => 'Store & Gate'),
                    'send_dispatch_invoice'  => array('label' => 'Dispatch Sale Invoice',      'desc' => 'Send Tax Invoice & dispatch details to Customer',  'group' => 'Sales & Dispatch'),
                    'send_schedule_vs_supply'=> array('label' => 'Sale Schedule vs Supply',    'desc' => 'Customer order schedule vs supply status summary', 'group' => 'Sales & Dispatch'),
                    'send_bobbin_details'    => array('label' => 'Sale Bobbin / Spool Details','desc' => 'Spool / coil packing & weight details with bill',  'group' => 'Sales & Dispatch'),
                    'send_tc'                => array('label' => 'Test Certificate (TC / MTC)','desc' => 'FG Quality Test Certificate to Customer',          'group' => 'Quality (QC)'),
                );
            ?>
            <style>
                .mail-sec-title {
                    font-size: 0.8rem;
                    font-weight: 700;
                    text-transform: uppercase;
                    letter-spacing: 0.5px;
                    color: #e37209;
                    margin: 18px 0 10px;
                    padding-bottom: 5px;
                    border-bottom: 1px solid var(--erp-border-strong);
                }
                .mail-mod-grid {
                    display: grid;
                    grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
                    gap: 10px;
                }
                .mail-mod-card {
                    display: flex;
                    align-items: flex-start;
                    gap: 10px;
                    padding: 10px 12px;
                    border-radius: 8px;
                    border: 1px solid var(--erp-border-strong);
                    background-color: var(--erp-surface);
                    cursor: pointer;
                    margin: 0;
                    transition: border-color 0.15s ease, background-color 0.15s ease;
                }
                .mail-mod-card:hover {
                    border-color: #e37209;
                }
                .mail-mod-card input[type="checkbox"] {
                    width: 17px;
                    height: 17px;
                    margin-top: 2px;
                    accent-color: #e37209;
                    cursor: pointer;
                    flex-shrink: 0;
                }
                .mail-mod-title {
                    font-weight: 700;
                    font-size: 0.86rem;
                    color: var(--erp-text-strong);
                    line-height: 1.25;
                }
                .mail-mod-desc {
                    font-size: 0.74rem;
                    color: var(--erp-text-muted);
                    margin-top: 2px;
                    line-height: 1.3;
                }
                .mail-mod-tag {
                    display: inline-block;
                    font-size: 0.65rem;
                    font-weight: 700;
                    padding: 1px 6px;
                    border-radius: 4px;
                    background-color: var(--erp-surface-2);
                    color: #e37209;
                    border: 1px solid var(--erp-border);
                    margin-top: 4px;
                }
            </style>
            <div class="tab-pane fade" id="tab-email">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap:8px;">
                            <h4 class="mb-0">Email / SMTP &amp; Module Controls</h4>
                            <span class="badge <?php echo ($mail_enabled === 'Yes') ? 'badge-success' : 'badge-secondary'; ?>" style="padding:5px 10px; font-size:0.78rem;">
                                <?php echo ($mail_enabled === 'Yes') ? '● Email Active' : '○ Email Disabled'; ?>
                            </span>
                        </div>

                        <!-- Outgoing SMTP -->
                        <div class="mail-sec-title">1. Outgoing Mail Server (SMTP)</div>
                        <div class="row">
                            <div class="col-md-3 form-group">
                                <label>Enable Email (Master)</label>
                                <select id="smtp_enabled" class="form-control">
                                    <option value="Yes" <?php if($mail_enabled === 'Yes') echo 'selected'; ?>>Yes (Enabled)</option>
                                    <option value="No" <?php if($mail_enabled !== 'Yes') echo 'selected'; ?>>No (Disabled)</option>
                                </select>
                            </div>

                            <div class="col-md-4 form-group">
                                <label>Outgoing Server (SMTP Host)</label>
                                <input type="text" id="smtp_server" class="form-control" placeholder="mail.metalcoreind.com" value="<?php echo htmlspecialchars((string)($com_row['mail_server'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                            </div>

                            <div class="col-md-2 form-group">
                                <label>SMTP Port</label>
                                <input type="number" id="smtp_port" class="form-control" placeholder="465" value="<?php echo htmlspecialchars((string)($com_row['mail_port'] ?? '465'), ENT_QUOTES, 'UTF-8'); ?>">
                            </div>

                            <div class="col-md-3 form-group">
                                <label>Encryption</label>
                                <select id="smtp_encryption" class="form-control">
                                    <option value="ssl" <?php if($mail_encryption === 'ssl') echo 'selected'; ?>>SSL (Port 465)</option>
                                    <option value="tls" <?php if($mail_encryption === 'tls') echo 'selected'; ?>>TLS / STARTTLS (Port 587)</option>
                                    <option value="none" <?php if($mail_encryption === 'none') echo 'selected'; ?>>None</option>
                                </select>
                            </div>

                            <div class="col-md-4 form-group">
                                <label>Email Username</label>
                                <input type="text" id="smtp_email" class="form-control" placeholder="info@metalcoreind.com" value="<?php echo htmlspecialchars((string)($com_row['mail_username'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                            </div>

                            <div class="col-md-4 form-group">
                                <label>Password</label>
                                <div class="input-group">
                                    <input type="password" id="smtp_password" class="form-control" value="<?php echo htmlspecialchars((string)($com_row['mail_pass'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-outline-secondary" onclick="toggleSmtpPass(this)" title="Show / Hide Password">👁</button>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-4 form-group">
                                <label>Sender / From Name</label>
                                <input type="text" id="smtp_from_name" class="form-control" placeholder="MetalCore Industries" value="<?php echo htmlspecialchars((string)$mail_from_name, ENT_QUOTES, 'UTF-8'); ?>">
                            </div>

                            <div class="col-md-4 form-group">
                                <label>Reply-To Email (Optional)</label>
                                <input type="email" id="smtp_reply_to" class="form-control" placeholder="info@metalcoreind.com" value="<?php echo htmlspecialchars((string)$mail_reply_to, ENT_QUOTES, 'UTF-8'); ?>">
                            </div>
                        </div>

                        <!-- Incoming Mail Server (IMAP / POP3) -->
                        <div class="mail-sec-title">2. Incoming Mail Server (IMAP / POP3)</div>
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label>Incoming Server</label>
                                <input type="text" id="mail_imap_server" class="form-control" placeholder="mail.metalcoreind.com" value="<?php echo htmlspecialchars((string)$mail_imap_server, ENT_QUOTES, 'UTF-8'); ?>">
                            </div>
                            <div class="col-md-3 form-group">
                                <label>IMAP Port (SSL)</label>
                                <input type="number" id="mail_imap_port" class="form-control" placeholder="993" value="<?php echo htmlspecialchars((string)$mail_imap_port, ENT_QUOTES, 'UTF-8'); ?>">
                            </div>
                            <div class="col-md-3 form-group">
                                <label>POP3 Port (SSL)</label>
                                <input type="number" id="mail_pop3_port" class="form-control" placeholder="995" value="<?php echo htmlspecialchars((string)$mail_pop3_port, ENT_QUOTES, 'UTF-8'); ?>">
                            </div>
                        </div>

                        <!-- Module Enable Checkboxes -->
                        <div class="d-flex justify-content-between align-items-center mail-sec-title">
                            <span>3. Enable Email By Module (Where Email Should Be Active)</span>
                            <div style="display:flex; gap:6px; text-transform:none; letter-spacing:0;">
                                <button type="button" class="btn btn-xs btn-outline-success py-0 px-2" style="font-size:0.74rem; font-weight:600;" onclick="toggleAllMailModules(true)">Select All</button>
                                <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2" style="font-size:0.74rem; font-weight:600;" onclick="toggleAllMailModules(false)">Unselect All</button>
                            </div>
                        </div>

                        <div class="mail-mod-grid" id="emailModulesGrid">
                            <?php foreach ($email_module_catalog as $mkey => $minfo):
                                $is_checked = !empty($saved_modules[$mkey]);
                            ?>
                            <label class="mail-mod-card" for="mail_mod_<?php echo $mkey; ?>">
                                <input type="checkbox" class="mail-module-chk" id="mail_mod_<?php echo $mkey; ?>" data-key="<?php echo $mkey; ?>" <?php echo $is_checked ? 'checked' : ''; ?>>
                                <div>
                                    <div class="mail-mod-title"><?php echo htmlspecialchars($minfo['label'], ENT_QUOTES, 'UTF-8'); ?></div>
                                    <div class="mail-mod-desc"><?php echo htmlspecialchars($minfo['desc'], ENT_QUOTES, 'UTF-8'); ?></div>
                                    <span class="mail-mod-tag"><?php echo htmlspecialchars($minfo['group'], ENT_QUOTES, 'UTF-8'); ?></span>
                                </div>
                            </label>
                            <?php endforeach; ?>
                        </div>

                        <div class="text-center mt-4">
                            <button type="button" class="btn btn-success px-4 font-weight-bold" onclick="saveEmail()">💾 Save Email Settings</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ================= SECURITY ================= -->
            <div class="tab-pane fade" id="tab-security">
                <div class="card">
                    <div class="card-body">
                        <h4>Security</h4>

                        <div class="row">
                            <div class="col-md-6">
                                <label>Allowed Login IPs</label>
                                <input type="text" id="login_ips" class="form-control" placeholder="Comma separated" value="<?php if(!empty($com[0])) echo $com[0]['login_ip_from'];?>">
                            </div>
                        </div>

                        <div class="text-center mt-4">
                            <button class="btn btn-success" onclick="saveSecurity()">Save Security Page</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ================= DESIGN ================= -->
            <div class="tab-pane fade" id="tab-design">
                <div class="card">
                    <div class="card-body">
                        <h4>Design</h4>

                        <div class="row">
                            <div class="col-md-4">
                                <label>Header Background</label>
                                <input type="text" id="header_bg_color" class="form-control" value="<?php if(!empty($com[0])) echo $com[0]['design1_bg_color'];?>">
                            </div>

                            <div class="col-md-4">
                                <label>Header Text Color</label>
                                <input type="text" id="header_text_color" class="form-control" value="<?php if(!empty($com[0])) echo $com[0]['design1_ft_color'];?>">
                            </div>

                            <div class="col-md-4">
                                <label>Menu Type</label>
                                <select id="menu_type_design" class="form-control">
                                    <!-- NOT in USE -->
                                    <option value="Type1">Type 1</option>
                                    <option value="Type2">Type 2</option>
                                </select>
                            </div>
                        </div>

                        <div class="text-center mt-4">
                            <button class="btn btn-success" onclick="saveDesign()">Save Design Page</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ================= Attendance ================= -->
            <div class="tab-pane fade" id="tab-other">
                <div class="card">
                    <div class="card-body">
                        <h4>Attendance</h4>

                        <div class="col-md-12">
                            <input 
                                    type="text"
                                    id="back_date_absent"
                                    class="form-control"
                                    placeholder="YYYY-MM-DD HH:MM:SS"
                                    value="<?php if(!empty($com[0]) && $com[0]['attendance_date'] !='0000-00-00 00:00:00') echo $com[0]['attendance_date'];?>"
                                >
                                <small class="text-danger d-none" id="backDateError">
                                    Format must be YYYY-MM-DD HH:MM:SS
                                </small>
                                <!-- <br>
                                <p>
                                    Click here to put absent where attendance is blank or null
                                    <br>
                                    <a target="_blank" href="<?= base_url('index.php/Welcome/put_missing_absent') ?>">Run from <?php if(!empty($com[0]) && $com[0]['attendance_date'] !='0000-00-00 00:00:00') echo $com[0]['attendance_date'];?> </a>
                                </p> -->
                        </div>

                       


                        <div class="text-center mt-4">
                            <button class="btn btn-success" onclick="saveOther()">Save Attendance Page</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ================= PERIOD LOCK (Accounting) ================= -->
            <div class="tab-pane fade" id="tab-period-lock">
                <div class="card">
                    <div class="card-body">
                        <h4><i class="i-Lock-2"></i> Accounting Period Lock</h4>
                        <div class="alert alert-warning py-2" style="font-size: 13px;">
                            <strong>Warning:</strong> All vouchers with dates on or before the lock date will be read-only.
                            No new entries can be saved, edited, or deleted for locked periods.
                            Leave blank to disable the lock.
                        </div>
                        <div class="row">
                            <div class="col-md-4">
                                <label>Lock Date (Accounts Locked Up To)</label>
                                <input type="date" id="accounts_lock_date" class="form-control"
                                    value="<?php echo (!empty($com[0]) && !empty($com[0]['accounts_lock_date'])) ? $com[0]['accounts_lock_date'] : ''; ?>">
                                <small class="text-muted">Vouchers on or before this date cannot be created/edited/deleted.</small>
                            </div>
                        </div>
                        <div class="text-center mt-4">
                            <button class="btn btn-warning" onclick="savePeriodLock()"><i class="i-Lock-2"></i> Save Period Lock</button>
                            <button class="btn btn-outline-secondary ml-2" onclick="clearPeriodLock()">Clear Lock (Unlock All)</button>
                        </div>
                    </div>
                </div>
            </div>

      </div>
    </div>
    </div>
</div>

<script>


function postSettings(group, data) {
    data.group = group;
    $.post("<?= base_url('index.php/Page/save_settings') ?>", data, function (res) {
        if (res === 'OK') {
            alert(group + ' settings saved');
        } else {
            alert(res);
        }
    });
}

function saveCompany() {
    postSettings('company', {
        company_name: $('#company_name').val(),
        city: $('#company_city').val(),
        state: $('#company_state').val(),
        state_code: $('#state_code').val(),
        gst: $('#company_gst').val(),
        address: $('#company_address').val()
    });
}

function savePrint() {
    postSettings('print', {
        print_email: $('#print_email').val(),
        print_mobile: $('#print_mobile').val(),
        asset_list:$('#asset_list').val()
    });
}

function toggleSmtpPass(btn) {
    var inp = document.getElementById('smtp_password');
    if (!inp) return;
    if (inp.type === 'password') {
        inp.type = 'text';
        btn.textContent = '🙈';
    } else {
        inp.type = 'password';
        btn.textContent = '👁';
    }
}

function toggleAllMailModules(state) {
    $('#emailModulesGrid .mail-module-chk').prop('checked', !!state);
}

function saveEmail() {
    var modules = {};
    $('#emailModulesGrid .mail-module-chk').each(function () {
        modules[$(this).attr('data-key')] = $(this).is(':checked') ? 1 : 0;
    });
    postSettings('email', {
        enabled: $('#smtp_enabled').val(),
        server: $('#smtp_server').val(),
        port: $('#smtp_port').val(),
        encryption: $('#smtp_encryption').val(),
        email: $('#smtp_email').val(),
        password: $('#smtp_password').val(),
        from_name: $('#smtp_from_name').val(),
        reply_to: $('#smtp_reply_to').val(),
        imap_server: $('#mail_imap_server').val(),
        imap_port: $('#mail_imap_port').val(),
        pop3_port: $('#mail_pop3_port').val(),
        modules: modules
    });
}

function saveSecurity() {
    postSettings('security', {
        login_ips: $('#login_ips').val()
    });
}

function saveDesign() {
    postSettings('design', {
        header_bg: $('#header_bg_color').val(),
        header_text: $('#header_text_color').val(),
        menu_type: $('#menu_type_design').val()
    });
}

function saveOther() {

    let val = $('#back_date_absent').val().trim();

    // strict regex
    const regex = /^\d{4}-(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01]) ([01]\d|2[0-3]):[0-5]\d:[0-5]\d$/;

    if (!regex.test(val)) {
        $('#backDateError').removeClass('d-none');
        $('#back_date_absent').addClass('is-invalid');
        return;
    }

    $('#backDateError').addClass('d-none');
    $('#back_date_absent').removeClass('is-invalid');

    postSettings('other', {
        back_date_absent: val,
    });
}

function savePeriodLock() {
    var lockDate = $('#accounts_lock_date').val();
    if (lockDate && !confirm('Lock all accounting entries on or before ' + lockDate + '?\nThis will PREVENT editing of vouchers in this period.')) return;
    postSettings('period_lock', { accounts_lock_date: lockDate });
}

function clearPeriodLock() {
    if (!confirm('Remove period lock? All periods will become editable again.')) return;
    $('#accounts_lock_date').val('');
    postSettings('period_lock', { accounts_lock_date: '' });
}

</script>
