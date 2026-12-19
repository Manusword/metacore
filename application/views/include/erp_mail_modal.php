<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<style>
.em-backdrop {
    display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.65);
    z-index: 1080; align-items: center; justify-content: center; padding: 14px;
}
.em-backdrop.open { display: flex; }
.em-box {
    width: 100%; max-width: 720px; max-height: 92vh; overflow-y: auto;
    background: var(--erp-surface-raised); border: 1px solid var(--erp-border-strong);
    border-radius: 12px; box-shadow: 0 24px 60px rgba(0,0,0,0.48); color: var(--erp-text);
}
.em-hdr {
    display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap;
    padding: 12px 18px; border-bottom: 1px solid var(--erp-border);
    background: var(--erp-surface-2); border-radius: 12px 12px 0 0;
}
.em-hdr h5 { margin: 0; font-size: 15px; font-weight: 800; color: var(--erp-text-strong); }
.em-hdr-acts { display: flex; align-items: center; gap: 8px; }
.em-btn {
    display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px;
    border-radius: 7px; font-size: 12.5px; font-weight: 700; cursor: pointer;
    border: 1px solid var(--erp-border-strong); background: var(--erp-surface-card);
    color: var(--erp-text-strong) !important;
}
.em-btn.primary { background: #e37209 !important; border-color: #e37209 !important; color: #ffffff !important; }
.em-btn.primary:hover { background: #c96205 !important; border-color: #c96205 !important; }
.em-body { padding: 16px 18px; }
.em-body label { font-size: 11.5px; font-weight: 700; color: var(--erp-text-label); margin-bottom: 4px; display: block; }
.em-chip {
    background: var(--erp-surface-2); border: 1px solid var(--erp-border);
    border-radius: 8px; padding: 9px 12px; margin-bottom: 12px; font-size: 12px;
    display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;
}
.em-att-pill {
    display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px;
    border-radius: 999px; font-size: 11.5px; font-weight: 700;
    background: rgba(227,114,9,0.14); color: var(--erp-accent-text); border: 1px solid rgba(227,114,9,0.35);
}
.em-status {
    margin-top: 8px; padding: 8px 12px; border-radius: 7px; font-size: 12px; font-weight: 600; display: none;
}
.em-status.ok { background: rgba(34,197,94,0.16); color: var(--erp-green); border: 1px solid rgba(34,197,94,0.4); }
.em-status.err { background: rgba(239,68,68,0.16); color: var(--erp-red); border: 1px solid rgba(239,68,68,0.4); }
.em-status.info { background: rgba(56,189,248,0.14); color: var(--erp-cyan); border: 1px solid rgba(56,189,248,0.35); }
</style>

<div id="erpMailModal" class="em-backdrop" onclick="if(event.target===this) closeErpMailModal();">
    <div class="em-box">
        <div class="em-hdr">
            <h5 id="em_title">&#9993; Send Email</h5>
            <div class="em-hdr-acts">
                <button type="button" id="em_send_btn" class="em-btn primary" onclick="submitErpMailModal()">&#128232; Send Mail Now</button>
                <button type="button" class="em-btn" onclick="closeErpMailModal()">&times; Close</button>
            </div>
        </div>
        <div class="em-body">
            <div class="em-chip" id="em_party_chip" style="display:none;"></div>
            <div class="form-row">
                <div class="col-md-7 mb-2">
                    <label>To Email(s) <span style="color:#ef4444;">*</span> <small style="font-weight:500;color:var(--erp-text-muted);">(comma-separated for multiple)</small></label>
                    <input type="text" class="form-control" id="em_to" placeholder="party@company.com" />
                </div>
                <div class="col-md-5 mb-2">
                    <label>CC Email(s) <small style="font-weight:500;color:var(--erp-text-muted);">(optional)</small></label>
                    <input type="text" class="form-control" id="em_cc" placeholder="accounts@company.com" />
                </div>
                <div class="col-md-12 mb-2" id="em_quick_emails_wrap" style="display:none;">
                    <label>Quick Add Supplier / Party Emails</label>
                    <div id="em_quick_emails" style="display:flex; flex-wrap:wrap; gap:6px;"></div>
                </div>
                <div class="col-md-12 mb-2">
                    <label>Subject <span style="color:#ef4444;">*</span></label>
                    <input type="text" class="form-control" id="em_subject" />
                </div>
                <div class="col-md-12 mb-2">
                    <label>Email Body Message</label>
                    <textarea class="form-control" id="em_body" rows="8" style="height:auto !important; min-height:165px; font-family:inherit; line-height:1.45;"></textarea>
                </div>
                <div class="col-md-12 mb-1" id="em_att_row" style="display:none;">
                    <label style="display:inline-flex; align-items:center; gap:8px; cursor:pointer;">
                        <input type="checkbox" id="em_attach_pdf" checked style="width:16px; height:16px;" />
                        <span class="em-att-pill">&#128206; Attach PDF: <span id="em_pdf_name">Document.pdf</span></span>
                        <a id="em_pdf_preview_link" href="#" target="_blank" style="font-size:11.5px; font-weight:700;">Preview Print &#8599;</a>
                    </label>
                </div>
            </div>
            <div id="em_status" class="em-status"></div>
        </div>
    </div>
</div>

<script>
if (!window._erpMailModalInit) {
    window._erpMailModalInit = true;
    window._emState = { sendUrl: '', pdfUrl: '', pdfFilename: '', extraPost: {}, onSuccess: null };

    window.closeErpMailModal = function() {
        $('#erpMailModal').removeClass('open');
    };

    window.emAddRecipient = function(email) {
        if (!email) return;
        var cur = ($('#em_to').val() || '').trim();
        var list = cur ? cur.split(/[,;]+/).map(function(x){ return x.trim(); }).filter(Boolean) : [];
        if (list.indexOf(email) === -1) list.push(email);
        $('#em_to').val(list.join(', '));
    };

    window.openErpMailModal = function(cfg) {
        window._emState = {
            sendUrl: cfg.sendUrl || '',
            pdfUrl: cfg.pdfUrl || '',
            pdfFilename: cfg.pdfFilename || '',
            extraPost: cfg.extraPost || {},
            onSuccess: cfg.onSuccess || null
        };
        $('#em_title').html(cfg.title || '&#9993; Send Email');
        $('#em_to').val('');
        $('#em_cc').val('');
        $('#em_subject').val('Loading...');
        $('#em_body').val('');
        $('#em_party_chip').hide().html('');
        $('#em_quick_emails_wrap').hide();
        $('#em_quick_emails').html('');
        $('#em_att_row').hide();
        $('#em_status').hide().removeClass('ok err info').text('');
        $('#em_send_btn').prop('disabled', true).html('&#9203; Loading...');
        $('#erpMailModal').addClass('open');

        $.getJSON(cfg.previewUrl, function(res) {
            if (!res || res.status !== 'success') {
                $('#em_status').addClass('err').text((res && res.message) ? res.message : 'Unable to load email preview.').show();
                $('#em_send_btn').prop('disabled', true).html('&#128232; Send Mail Now');
                return;
            }
            if (res.title) $('#em_title').html(res.title);
            $('#em_to').val(res.to_email || '');
            $('#em_cc').val(res.cc_email || '');
            $('#em_subject').val(res.subject || '');
            $('#em_body').val(res.body || '');
            if (res.party_html) $('#em_party_chip').html(res.party_html).show();
            if (res.extra_post && typeof res.extra_post === 'object') {
                window._emState.extraPost = $.extend({}, window._emState.extraPost, res.extra_post);
            }
            if (res.quick_emails && res.quick_emails.length) {
                var qh = '';
                for (var i = 0; i < res.quick_emails.length; i++) {
                    var q = res.quick_emails[i];
                    qh += '<button type="button" class="em-btn" style="padding:3px 9px;font-size:11px;" onclick="emAddRecipient(\'' + String(q.email).replace(/'/g, '') + '\')">+ ' + $('<div>').text(q.name + ' (' + q.email + ')').html() + '</button>';
                }
                $('#em_quick_emails').html(qh);
                $('#em_quick_emails_wrap').show();
            }
            if (res.pdf_url) {
                window._emState.pdfUrl = res.pdf_url;
                window._emState.pdfFilename = res.pdf_filename || 'Document.pdf';
                $('#em_pdf_name').text(window._emState.pdfFilename);
                $('#em_pdf_preview_link').attr('href', res.pdf_url);
                $('#em_attach_pdf').prop('checked', true);
                $('#em_att_row').show();
            }
            $('#em_send_btn').prop('disabled', false).html('&#128232; Send Mail Now');
        }).fail(function() {
            $('#em_status').addClass('err').text('Network error loading email details.').show();
            $('#em_send_btn').prop('disabled', true).html('&#128232; Send Mail Now');
        });
    };

    window.generateIframePdfBase64 = function(url, filename) {
        return new Promise(function(resolve, reject) {
            var iframe = document.createElement('iframe');
            iframe.style.position = 'fixed';
            iframe.style.left = '-9999px';
            iframe.style.top = '0';
            iframe.style.width = '900px';
            iframe.style.height = '1200px';
            iframe.style.border = '0';
            document.body.appendChild(iframe);

            var cleanup = function() { try { document.body.removeChild(iframe); } catch(e) {} };
            var timer = setTimeout(function() { cleanup(); reject('PDF render timed out'); }, 25000);

            iframe.onload = function() {
                try {
                    var doc = iframe.contentDocument || iframe.contentWindow.document;
                    // Hide print buttons inside iframe
                    var noPrints = doc.querySelectorAll('.no-print, .print-bar, button');
                    for (var i = 0; i < noPrints.length; i++) {
                        if (noPrints[i].classList.contains('no-print') || noPrints[i].classList.contains('print-bar')) {
                            noPrints[i].style.display = 'none';
                        }
                    }
                    var sc = doc.createElement('script');
                    sc.src = '<?php echo base_url("assets/js/html2pdf.bundle.min.js"); ?>';
                    sc.onload = function() {
                        setTimeout(function() {
                            try {
                                var h2p = iframe.contentWindow.html2pdf;
                                var target = doc.querySelector('.sheet, .page, .invoice-box, .wrap, .container') || doc.body;
                                h2p().set({
                                    margin: [6, 6, 6, 6],
                                    filename: filename || 'Document.pdf',
                                    image: { type: 'jpeg', quality: 0.96 },
                                    html2canvas: { scale: 2, useCORS: true, logging: false },
                                    jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
                                }).from(target).outputPdf('datauristring').then(function(dataUri) {
                                    clearTimeout(timer);
                                    var b64 = (dataUri && dataUri.indexOf(',') !== -1) ? dataUri.split(',')[1] : '';
                                    cleanup();
                                    resolve(b64);
                                }).catch(function(err) {
                                    clearTimeout(timer); cleanup(); reject(err);
                                });
                            } catch (e2) { clearTimeout(timer); cleanup(); reject(e2); }
                        }, 300);
                    };
                    sc.onerror = function() { clearTimeout(timer); cleanup(); reject('Could not load html2pdf'); };
                    doc.head.appendChild(sc);
                } catch (e1) { clearTimeout(timer); cleanup(); reject(e1); }
            };
            iframe.src = url + (url.indexOf('?') === -1 ? '?pdf_mode=1' : '&pdf_mode=1');
        });
    };

    window.submitErpMailModal = function() {
        var to = ($('#em_to').val() || '').trim();
        var cc = ($('#em_cc').val() || '').trim();
        var subject = ($('#em_subject').val() || '').trim();
        var body = ($('#em_body').val() || '').trim();

        if (!to) {
            $('#em_status').removeClass('ok info').addClass('err').text('Please enter at least one recipient email address.').show();
            $('#em_to').focus();
            return;
        }
        if (!subject) {
            $('#em_status').removeClass('ok info').addClass('err').text('Please enter an email subject.').show();
            $('#em_subject').focus();
            return;
        }

        var wantPdf = ($('#em_att_row').is(':visible') && $('#em_attach_pdf').is(':checked') && window._emState.pdfUrl);
        $('#em_send_btn').prop('disabled', true).html(wantPdf ? '&#128196; Generating PDF...' : '&#128232; Sending...');
        $('#em_status').removeClass('ok err').addClass('info').text(wantPdf ? 'Generating PDF attachment in memory and sending email...' : 'Sending email via SMTP...').show();

        var doSend = function(pdfB64) {
            var payload = $.extend({}, window._emState.extraPost, {
                to_email: to,
                cc_email: cc,
                subject: subject,
                body: body,
                pdf_base64: pdfB64 || '',
                pdf_filename: wantPdf ? window._emState.pdfFilename : ''
            });
            $.post(window._emState.sendUrl, payload, function(res) {
                if (res && res.status === 'success') {
                    $('#em_status').removeClass('err info').addClass('ok').text('✅ ' + (res.message || 'Email sent successfully!')).show();
                    $('#em_send_btn').prop('disabled', false).html('&#10003; Sent!');
                    if (typeof window._emState.onSuccess === 'function') window._emState.onSuccess(res);
                    setTimeout(function() { closeErpMailModal(); }, 1300);
                } else {
                    $('#em_status').removeClass('ok info').addClass('err').text('⚠️ ' + ((res && res.message) ? res.message : 'Failed to send email.')).show();
                    $('#em_send_btn').prop('disabled', false).html('&#128232; Send Mail Now');
                }
            }, 'json').fail(function() {
                $('#em_status').removeClass('ok info').addClass('err').text('Network / server error while sending email.').show();
                $('#em_send_btn').prop('disabled', false).html('&#128232; Send Mail Now');
            });
        };

        if (wantPdf) {
            generateIframePdfBase64(window._emState.pdfUrl, window._emState.pdfFilename)
                .then(function(b64) { doSend(b64); })
                .catch(function() { doSend(''); });
        } else {
            doSend('');
        }
    };
}
</script>
