<?php defined('BASEPATH') OR exit('No direct script access allowed');
$score   = floatval($scan['score']);
$red     = intval($scan['red']);
$amber   = intval($scan['amber']);
$groups  = $scan['groups'];
$score_col = $score >= 90 ? 'var(--erp-green)' : ($score >= 70 ? 'var(--erp-amber)' : 'var(--erp-red)');
$score_msg = $score >= 90 ? 'डेटा क्लीन — सब ठीक है' : ($score >= 70 ? 'ध्यान दें — कुछ डेटा बाकी है' : 'तुरंत एक्शन लें — डेटा में बड़े गैप्स हैं');
$fill_total = 0;
foreach ($autofill as $a) $fill_total += intval($a['count']);
$modules = array();
foreach ($groups as $g) { if ($g['bad'] > 0) $modules[$g['module']] = true; }
?>
<style>
.dh-wrap { padding: 14px; color: var(--erp-text); }
.dh-card { background: var(--erp-surface-card); border: 1px solid var(--erp-border); border-radius: 10px; padding: 16px; margin-bottom: 14px; box-shadow: var(--erp-shadow); }
.dh-kpi { background: var(--erp-surface-2); border: 1px solid var(--erp-border); border-radius: 10px; padding: 12px 14px; height: 100%; border-left: 4px solid var(--erp-accent); }
.dh-kpi .kl { font-size: 11px; color: var(--erp-text-muted); text-transform: uppercase; font-weight: 700; letter-spacing: .3px; }
.dh-kpi .kv { font-size: 26px; font-weight: 800; color: var(--erp-text-strong); line-height: 1.2; margin-top: 2px; }
.dh-kpi .ks { font-size: 11.5px; color: var(--erp-text-muted); margin-top: 2px; }
.dh-ring { width: 92px; height: 92px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex: 0 0 92px; }
.dh-ring > div { width: 70px; height: 70px; border-radius: 50%; background: var(--erp-surface-card); display: flex; align-items: center; justify-content: center; font-size: 20px; font-weight: 800; color: var(--erp-text-strong); }
.dh-tbl { width: 100%; border-collapse: collapse; font-size: 12.5px; }
.dh-tbl th { background: var(--erp-thead-bg); color: var(--erp-text-strong); padding: 8px 10px; border-bottom: 1px solid var(--erp-border); text-align: left; white-space: nowrap; font-size: 11.5px; text-transform: uppercase; letter-spacing: .3px; }
.dh-tbl td { padding: 8px 10px; border-bottom: 1px solid var(--erp-border-soft); vertical-align: top; }
.dh-tbl tr.dh-grp { cursor: pointer; }
.dh-tbl tr.dh-grp:hover td { background: var(--erp-surface-2); }
.dh-tbl tr.dh-grp.red td:first-child { box-shadow: inset 4px 0 0 var(--erp-red); }
.dh-tbl tr.dh-grp.amber td:first-child { box-shadow: inset 4px 0 0 var(--erp-amber); }
.dh-tbl tr.dh-grp.ok td:first-child { box-shadow: inset 4px 0 0 var(--erp-green); }
.dh-tbl tr.dh-det td { background: var(--erp-surface-2); padding: 0; }
.dh-det-in { padding: 8px 14px 10px 28px; }
.dh-det-row { display: flex; align-items: center; gap: 10px; padding: 5px 0; border-bottom: 1px dashed var(--erp-border-soft); font-size: 12px; }
.dh-det-row:last-child { border-bottom: 0; }
.dh-det-row .ref { font-weight: 700; color: var(--erp-text-strong); min-width: 200px; max-width: 280px; }
.dh-det-row .dt { flex: 1; color: var(--erp-text); }
.dh-badge { display: inline-block; padding: 2px 9px; border-radius: 999px; font-size: 11px; font-weight: 800; white-space: nowrap; }
.dh-badge.red { background: var(--erp-red-soft); color: var(--erp-red); }
.dh-badge.amber { background: var(--erp-amber-soft); color: var(--erp-amber); }
.dh-badge.ok { background: var(--erp-green-soft); color: var(--erp-green); }
.dh-mod { font-weight: 700; color: var(--erp-text-strong); }
.dh-how { color: var(--erp-text-muted); font-size: 12px; line-height: 1.45; }
.dh-chip { display: inline-block; padding: 4px 12px; border-radius: 999px; border: 1px solid var(--erp-border); background: var(--erp-surface-2); color: var(--erp-text); font-size: 12px; font-weight: 700; cursor: pointer; margin: 0 6px 6px 0; }
.dh-chip.active { background: var(--erp-accent-soft); border-color: var(--erp-accent); color: var(--erp-accent-text); }
.dh-fix { background: var(--erp-accent); color: #fff; border: 0; border-radius: 6px; padding: 5px 12px; font-size: 12px; font-weight: 700; white-space: nowrap; cursor: pointer; }
.dh-fix:hover { filter: brightness(1.1); }
.dh-fix.sm { padding: 3px 9px; font-size: 11px; }
.dh-af { background: var(--erp-surface-2); border: 1px solid var(--erp-border); border-radius: 10px; padding: 12px 14px; height: 100%; }
.dh-af h6 { font-size: 13px; font-weight: 800; color: var(--erp-text-strong); margin: 0 0 4px; }
.dh-af .d { font-size: 12px; color: var(--erp-text-muted); min-height: 54px; }
.dh-af .c { font-size: 22px; font-weight: 800; color: var(--erp-green); }
.dh-btn-safe { background: var(--erp-green); color: #fff; border: 0; border-radius: 6px; padding: 6px 12px; font-size: 12px; font-weight: 700; cursor: pointer; }
.dh-btn-safe[disabled] { opacity: .45; cursor: not-allowed; }
.dh-btn-undo { background: transparent; border: 1px solid var(--erp-red); color: var(--erp-red); border-radius: 6px; padding: 3px 10px; font-size: 11.5px; font-weight: 700; cursor: pointer; }
.dh-prev { max-height: 160px; overflow: auto; font-size: 11.5px; color: var(--erp-text); margin-top: 8px; border-top: 1px dashed var(--erp-border); padding-top: 6px; display: none; }
.dh-msg { padding: 8px 12px; border-radius: 8px; font-size: 12.5px; font-weight: 600; margin-bottom: 10px; display: none; }
.dh-msg.ok { background: var(--erp-green-soft); color: var(--erp-green); }
.dh-msg.err { background: var(--erp-red-soft); color: var(--erp-red); }
.dh-title { margin: 0; font-size: 20px; font-weight: 800; color: var(--erp-text-strong); }
.dh-sub { font-size: 12px; color: var(--erp-text-muted); }
</style>

<div class="dh-wrap">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:14px;">
        <div>
            <h3 class="dh-title">🩺 Factory Data Health &amp; Missing-Data Control Center</h3>
            <div class="dh-sub">Purchase/GRN, Store/Gate Pass, Production/BOM, RM &amp; FG QC/CAPA, Sales/Dispatch &amp; HR/Maintenance/DWM — कहाँ डेटा मिसिंग है, कैसे भरना है, और 1-Click Fix। Last scan: <?php echo date('d-M-Y h:i A', strtotime($scan['scanned_at'])); ?></div>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <button type="button" class="btn btn-sm btn-primary" onclick="showPage('Datahealth/index')">🔄 Re-scan Now</button>
            <a href="<?php echo base_url('index.php/Welcome/home?Production/rope_pro_add'); ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-info">➕ Production Entry ↗</a>
        </div>
    </div>

    <div class="row mb-3">
        <div class="col-lg-4 col-md-12 mb-2">
            <div class="dh-kpi" style="display:flex; gap:14px; align-items:center; border-left-color:<?php echo $score_col; ?>;">
                <div class="dh-ring" style="background: conic-gradient(<?php echo $score_col; ?> <?php echo $score * 3.6; ?>deg, var(--erp-border) 0deg);"><div><?php echo ind_num($score, 0); ?>%</div></div>
                <div>
                    <div class="kl">Overall Data Completeness</div>
                    <div class="kv" style="color:<?php echo $score_col; ?>; font-size:18px;"><?php echo $score_msg; ?></div>
                    <div class="ks"><?php echo intval($scan['clean']); ?> / <?php echo intval($scan['checks']); ?> checks fully clean (Red checks 3x weight)</div>
                </div>
            </div>
        </div>
        <div class="col-lg-2 col-md-4 col-6 mb-2"><div class="dh-kpi" style="border-left-color:var(--erp-red);"><div class="kl">🔴 Critical (Red)</div><div class="kv" style="color:var(--erp-red);"><?php echo ind_num($red); ?></div><div class="ks">तुरंत भरना ज़रूरी</div></div></div>
        <div class="col-lg-2 col-md-4 col-6 mb-2"><div class="dh-kpi" style="border-left-color:var(--erp-amber);"><div class="kl">🟠 Warning (Amber)</div><div class="kv" style="color:var(--erp-amber);"><?php echo ind_num($amber); ?></div><div class="ks">आज-कल में भरें</div></div></div>
        <div class="col-lg-2 col-md-4 col-6 mb-2"><div class="dh-kpi" style="border-left-color:var(--erp-cyan);"><div class="kl">Modules With Gaps</div><div class="kv"><?php echo count($modules); ?></div><div class="ks"><?php echo intval($scan['checks']); ?> live checks run</div></div></div>
        <div class="col-lg-2 col-md-4 col-6 mb-2"><div class="dh-kpi" style="border-left-color:var(--erp-green);"><div class="kl">⚡ Safe Auto-Fill Ready</div><div class="kv" style="color:var(--erp-green);"><?php echo ind_num($fill_total); ?></div><div class="ks">records, 1-click &amp; undoable</div></div></div>
    </div>

    <div class="dh-card">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:8px;">
            <div>
                <div style="font-weight:800; font-size:15px; color:var(--erp-text-strong);">⚡ 1-Click Safe Auto-Fill</div>
                <div class="dh-sub">सिर्फ़ वही फ़ील्ड्स जो बिना अनुमान के फ़िल हो सकते हैं। हर बदलाव लॉग होता है (old → new) और नीचे हिस्ट्री से Undo हो सकता है। मौजूदा वैल्यू कभी ओवरराइट नहीं होती।</div>
            </div>
            <button type="button" class="dh-btn-safe" id="dh_all_btn" <?php echo $fill_total > 0 ? '' : 'disabled'; ?> onclick="dhRun('all')">⚡ Run All Safe Auto-Fills (<?php echo intval($fill_total); ?>)</button>
        </div>
        <div class="dh-msg" id="dh_msg"></div>
        <div class="row">
            <?php foreach ($autofill as $key => $a): ?>
            <div class="col-lg-4 col-md-6 mb-2">
                <div class="dh-af">
                    <h6><?php echo htmlspecialchars($a['title']); ?></h6>
                    <div class="d"><?php echo htmlspecialchars($a['desc']); ?></div>
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-top:6px;">
                        <div><span class="c"><?php echo intval($a['count']); ?></span> <span class="dh-sub">ready</span></div>
                        <div style="display:flex; gap:6px;">
                            <button type="button" class="btn btn-sm btn-outline-secondary" <?php echo $a['count'] > 0 ? '' : 'disabled'; ?> onclick="$('#dh_prev_<?php echo $key; ?>').slideToggle(120)">👁 Preview</button>
                            <button type="button" class="dh-btn-safe" <?php echo $a['count'] > 0 ? '' : 'disabled'; ?> onclick="dhRun('<?php echo $key; ?>')">Auto-Fill</button>
                        </div>
                    </div>
                    <div class="dh-prev" id="dh_prev_<?php echo $key; ?>">
                        <?php foreach (array_slice($a['items'], 0, 40) as $it): ?>
                            <div><b><?php echo htmlspecialchars($it['ref']); ?></b> — <?php echo htmlspecialchars($it['change']); ?></div>
                        <?php endforeach; ?>
                        <?php if (count($a['items']) > 40): ?><div class="dh-sub">… +<?php echo count($a['items']) - 40; ?> more</div><?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="dh-card">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:8px;">
            <div>
                <span class="dh-chip active" data-f="all" onclick="dhFilter('all', this)">All Checks (<?php echo count($groups); ?>)</span>
                <span class="dh-chip" data-f="red" onclick="dhFilter('red', this)">🔴 Red only</span>
                <span class="dh-chip" data-f="amber" onclick="dhFilter('amber', this)">🟠 Amber only</span>
                <span class="dh-chip" data-f="ok" onclick="dhFilter('ok', this)">✅ Clean</span>
            </div>
            <div>
                <select id="dh_dept_sel" class="form-control form-control-sm" style="min-width:210px; background:var(--erp-surface-2); color:var(--erp-text-strong); border-color:var(--erp-border); font-weight:600;" onchange="dhApplyFilters()">
                    <option value="all">🏢 All 6 Departments / Modules</option>
                    <option value="purchase">1. Purchase &amp; GRN</option>
                    <option value="store">2. Store &amp; Gate Pass</option>
                    <option value="production">3. Production &amp; BOM</option>
                    <option value="qc">4. Quality Control &amp; ISO/CAPA</option>
                    <option value="sales">5. Sales &amp; Dispatch</option>
                    <option value="hrmaint">6. HR, Maintenance, Energy &amp; DWM</option>
                </select>
            </div>
        </div>
        <div style="overflow-x:auto;">
            <table class="dh-tbl">
                <thead>
                    <tr>
                        <th style="width:150px;">Exact Module</th>
                        <th>What is Missing</th>
                        <th class="text-center" style="width:80px;">Records</th>
                        <th style="min-width:300px;">How to Fill / Auto-Fill Rule</th>
                        <th style="width:90px;">Severity</th>
                        <th style="width:150px;">Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($groups)): ?>
                    <tr><td colspan="6" class="text-center" style="padding:20px; color:var(--erp-text-muted);">कोई मॉड्यूल स्कैन नहीं हो पाया।</td></tr>
                <?php endif; ?>
                <?php foreach ($groups as $i => $g):
                    $st = $g['bad'] === 0 ? 'ok' : $g['sev'];
                    $mlow = strtolower((string)$g['module']);
                    $dept_tag = 'hrmaint';
                    if (strpos($mlow, 'purchase') !== false || strpos($mlow, 'po') !== false || strpos($mlow, 'grn') !== false) $dept_tag = 'purchase';
                    elseif (strpos($mlow, 'store') !== false || strpos($mlow, 'gate pass') !== false) $dept_tag = 'store';
                    elseif (strpos($mlow, 'Sales') !== false || strpos($mlow, 'sales') !== false || strpos($mlow, 'dispatch') !== false) $dept_tag = 'sales';
                    elseif (strpos($mlow, 'qc') !== false || strpos($mlow, 'capa') !== false) {
                        $dept_tag = (strpos($mlow, 'production') !== false) ? 'production' : 'qc';
                    } elseif (strpos($mlow, 'production') !== false || strpos($mlow, 'design') !== false || strpos($mlow, 'bom') !== false) $dept_tag = 'production';
                ?>
                    <tr class="dh-grp <?php echo $st; ?>" data-sev="<?php echo $st; ?>" data-dept="<?php echo $dept_tag; ?>" onclick="$('#dh_det_<?php echo $i; ?>').toggle()">
                        <td class="dh-mod"><?php echo htmlspecialchars($g['module']); ?></td>
                        <td><b style="color:var(--erp-text-strong);"><?php echo htmlspecialchars($g['what']); ?></b></td>
                        <td class="text-center">
                            <?php if ($g['bad'] === 0): ?><span class="dh-badge ok">0 / <?php echo ind_num($g['total']); ?></span>
                            <?php else: ?><b style="color:var(--erp-text-strong);"><?php echo ind_num($g['bad']); ?><?php echo $g['capped'] ? '+' : ''; ?></b><span class="dh-sub"> / <?php echo ind_num($g['total']); ?></span><?php endif; ?>
                        </td>
                        <td class="dh-how"><?php echo htmlspecialchars($g['how']); ?>
                            <?php if (!empty($g['autofill']) && isset($autofill[$g['autofill']]) && $autofill[$g['autofill']]['count'] > 0): ?>
                                <br><span class="dh-badge ok">⚡ <?php echo intval($autofill[$g['autofill']]['count']); ?> record(s) safe auto-fill ready</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($g['bad'] === 0): ?><span class="dh-badge ok">✅ Clean</span>
                            <?php else: ?><span class="dh-badge <?php echo $g['sev']; ?>"><?php echo $g['sev'] === 'red' ? '🔴 Red' : '🟠 Amber'; ?></span>
                                <?php if ($g['red'] > 0 && $g['amber'] > 0): ?><div class="dh-sub"><?php echo $g['red']; ?>R / <?php echo $g['amber']; ?>A</div><?php endif; ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button type="button" class="dh-fix" onclick="event.stopPropagation(); dhOpenTab('<?php echo htmlspecialchars($g['route'], ENT_QUOTES); ?>')">Fix Now ↗ <span style="font-weight:500;"><?php echo htmlspecialchars($g['fix_label']); ?></span></button>
                        </td>
                    </tr>
                    <?php if ($g['bad'] > 0): ?>
                    <tr class="dh-det" id="dh_det_<?php echo $i; ?>" style="display:none;" data-sev="<?php echo $st; ?>">
                        <td colspan="6">
                            <div class="dh-det-in">
                                <?php foreach (array_slice($g['rows'], 0, 50) as $r): ?>
                                    <div class="dh-det-row">
                                        <span class="dh-badge <?php echo $r['sev']; ?>"><?php echo $r['sev'] === 'red' ? 'Red' : 'Amber'; ?></span>
                                        <span class="ref"><?php echo htmlspecialchars($r['ref']); ?></span>
                                        <span class="dt"><?php echo htmlspecialchars($r['detail']); ?></span>
                                        <?php if ($r['route'] !== ''): ?>
                                            <button type="button" class="dh-fix sm" onclick="dhOpenTab('<?php echo htmlspecialchars($r['route'], ENT_QUOTES); ?>')">Fix Now ↗</button>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                                <?php if (count($g['rows']) > 50): ?><div class="dh-sub" style="padding-top:6px;">… +<?php echo count($g['rows']) - 50; ?> और रिकॉर्ड — लिस्ट में "Fix Now" से देखें।</div><?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endif; ?>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if (!empty($scan['skipped'])): ?>
            <div class="dh-sub" style="margin-top:8px;">ℹ️ Tables not present (check skipped safely): <?php echo htmlspecialchars(implode(', ', $scan['skipped'])); ?></div>
        <?php endif; ?>
    </div>

    <div class="dh-card">
        <div style="font-weight:800; font-size:15px; color:var(--erp-text-strong); margin-bottom:8px;">🕘 Auto-Fill History &amp; Undo</div>
        <div style="overflow-x:auto;">
            <table class="dh-tbl">
                <thead><tr><th>When</th><th>Rule</th><th class="text-center">Records</th><th class="text-center">Fields</th><th>By</th><th>Status</th><th></th></tr></thead>
                <tbody>
                <?php if (empty($history)): ?>
                    <tr><td colspan="7" class="text-center" style="padding:14px; color:var(--erp-text-muted);">अभी तक कोई Auto-Fill नहीं चला।</td></tr>
                <?php else: foreach ($history as $h):
                    $rname = isset($autofill[$h['rule_key']]) ? $autofill[$h['rule_key']]['title'] : $h['rule_key'];
                    $active = intval($h['active_cells']);
                ?>
                    <tr>
                        <td><?php echo date('d-M-Y h:i A', strtotime($h['fixed_at'])); ?></td>
                        <td><?php echo htmlspecialchars($rname); ?></td>
                        <td class="text-center"><?php echo intval($h['records']); ?></td>
                        <td class="text-center"><?php echo intval($h['cells']); ?></td>
                        <td><?php echo htmlspecialchars((string)$h['fixed_by']); ?></td>
                        <td><?php echo $active > 0 ? '<span class="dh-badge ok">Applied</span>' : '<span class="dh-badge amber">Reverted</span>'; ?></td>
                        <td><?php if ($active > 0): ?><button type="button" class="dh-btn-undo" onclick="dhUndo('<?php echo htmlspecialchars($h['batch_id'], ENT_QUOTES); ?>')">↩ Undo</button><?php endif; ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function dhOpenTab(route) {
    if (!route) return;
    window.open(<?php echo json_encode(base_url('index.php/Welcome/home?')); ?> + route, '_blank', 'noopener');
}
function dhMsg(ok, text) {
    var m = $('#dh_msg');
    m.removeClass('ok err').addClass(ok ? 'ok' : 'err').text(text).show();
}
var dhCurSev = 'all';
function dhFilter(f, el) {
    dhCurSev = f;
    $('.dh-chip').removeClass('active'); $(el).addClass('active');
    dhApplyFilters();
}
function dhApplyFilters() {
    var d = $('#dh_dept_sel').val() || 'all';
    $('.dh-tbl tr.dh-det').hide();
    $('.dh-tbl tr.dh-grp').each(function () {
        var s = $(this).data('sev');
        var dept = $(this).data('dept');
        var okSev = (dhCurSev === 'all' || s === dhCurSev);
        var okDept = (d === 'all' || dept === d);
        $(this).toggle(okSev && okDept);
    });
}
function dhRun(rule) {
    var label = rule === 'all' ? 'सभी Safe Auto-Fill नियम' : 'यह Auto-Fill नियम';
    if (!confirm(label + ' चलाएँ?\n\nसिर्फ़ खाली/0 फ़ील्ड्स भरेंगे, हर बदलाव लॉग होगा और Undo हो सकता है।')) return;
    $('.dh-btn-safe').prop('disabled', true);
    $.post(<?php echo json_encode(site_url('Datahealth/autofill_run')); ?>, { rule: rule }, function (r) {
        dhMsg(!!(r && r.ok), (r && r.message) ? r.message : 'Done');
        setTimeout(function () { showPage('Datahealth/index'); }, 1400);
    }, 'json').fail(function () {
        dhMsg(false, 'Auto-fill failed — server error / session expired.');
        $('.dh-btn-safe').prop('disabled', false);
    });
}
function dhUndo(batch) {
    if (!confirm('क्या इस Auto-Fill बैच को Undo करें? फ़ील्ड्स पुरानी वैल्यू पर वापस जाएँगी।')) return;
    $.post(<?php echo json_encode(site_url('Datahealth/autofill_undo')); ?>, { batch: batch }, function (r) {
        dhMsg(!!(r && r.ok), (r && r.message) ? r.message : 'Done');
        setTimeout(function () { showPage('Datahealth/index'); }, 1400);
    }, 'json').fail(function () { dhMsg(false, 'Undo failed — server error / session expired.'); });
}
</script>
