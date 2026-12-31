<?php
$hdr   = (!empty($batch) && !empty($batch['header'])) ? $batch['header'] : array();
$coils = (!empty($batch) && !empty($batch['coils'])) ? $batch['coils'] : array();
$comp_name = !empty($company['full_name']) ? trim($company['full_name']) : 'METALCORE';
$comp_short = strtoupper(substr($comp_name, 0, 22));
$stk_w    = (isset($company['qc_sticker_width']) && floatval($company['qc_sticker_width']) > 0) ? floatval($company['qc_sticker_width']) : 2.00;
$stk_h    = (isset($company['qc_sticker_height']) && floatval($company['qc_sticker_height']) > 0) ? floatval($company['qc_sticker_height']) : 1.00;
$stk_u    = (isset($company['qc_sticker_unit']) && $company['qc_sticker_unit'] === 'mm') ? 'mm' : 'in';
$stk_g    = (isset($company['qc_sticker_gap']) && floatval($company['qc_sticker_gap']) >= 0) ? floatval($company['qc_sticker_gap']) : 0.12;
$stk_cols = (isset($company['qc_sticker_cols']) && intval($company['qc_sticker_cols']) >= 1) ? min(4, intval($company['qc_sticker_cols'])) : 1;
$batch_no = isset($hdr['qc_batch_no']) ? $hdr['qc_batch_no'] : 'QC-BATCH';
$entry_date_fmt = !empty($hdr['entry_date']) ? date('d-m-y', strtotime($hdr['entry_date'])) : date('d-m-y');
$entry_date_full = !empty($hdr['entry_date']) ? date('d-m-Y', strtotime($hdr['entry_date'])) : date('d-m-Y');
$prod_name = !empty($hdr['product_name']) ? trim($hdr['product_name']) : trim((isset($hdr['finish_size']) ? $hdr['finish_size'] : '') . 'mm ' . (isset($hdr['construction']) ? $hdr['construction'] : ''));
$grade_name = !empty($hdr['grade_name']) ? trim($hdr['grade_name']) : '';
$cons_txt = !empty($hdr['construction']) ? trim($hdr['construction']) : '';
$mat_txt  = !empty($hdr['material_type']) ? strtoupper(trim($hdr['material_type'])) : 'GI';
$mc_name  = !empty($hdr['mc_name']) ? trim($hdr['mc_name']) : '';

// Compact label title that fits cleanly on 2in x 1in sticker
$short_prod = preg_replace('/\s+Strand\s+/i', ' ', $prod_name);
$short_prod = preg_replace('/\s+Rope\s+/i', ' ', $short_prod);
$short_prod = preg_replace('/\s+/', ' ', trim($short_prod));
if ($grade_name !== '' && stripos($short_prod, $grade_name) === false) {
    $short_prod .= ' (' . $grade_name . ')';
}

$qr_payloads = array();
foreach ($coils as $c) {
    $cid = intval($c['id']);
    $wt  = number_format(floatval($c['coil_weight']), 1);
    $len = floatval(isset($c['length_mtr']) ? $c['length_mtr'] : 0);
    $jnt = intval(isset($c['no_of_joints']) ? $c['no_of_joints'] : 0);
    $dia = number_format(floatval($c['finish_size']), 3);
    $bl  = number_format(floatval($c['breaking_load_kn']), 3);
    $uts = number_format(floatval($c['uts']), 0);
    $dec = strtoupper($c['qc_decision'] ?: 'PASS');

    // Offline-ready direct scan text (shows details immediately on ANY phone camera!)
    $txt = $comp_short . "\n"
        . "SPOOL: " . $c['coil_no'] . " [" . $dec . "]\n"
        . "ITEM: " . $prod_name . ($grade_name ? " (" . $grade_name . ")" : "") . "\n"
        . "WT: " . $wt . " Kg | LEN: " . ($len > 0 ? round($len) . " m" : "-") . " | JNT: " . $jnt . "\n"
        . "DIA: " . $dia . " mm | BL: " . $bl . " kN | UTS: " . $uts . " MPa\n"
        . "LOT NO: " . $batch_no . " | DATE: " . $entry_date_full;

    // Live Web Traceability URL (opens formatted mobile page when on LAN/live domain)
    $url = base_url() . 'index.php/Welcome/spool_qr/' . $cid;

    $qr_payloads[$cid] = array('text' => $txt, 'url' => $url);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Spool QR Stickers (2&quot; x 1&quot;) &mdash; <?php echo htmlspecialchars($batch_no); ?></title>
    <script src="<?php echo base_url() . 'dist-assets/js/qrcode.min.js'; ?>"></script>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: Arial, Helvetica, sans-serif;
            background: #e2e8f0;
            color: #000000;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        /* Screen-only control bar */
        .stk-toolbar {
            position: sticky; top: 0; z-index: 100;
            background: #0f172a; color: #f8fafc;
            padding: 10px 18px; display: flex; flex-wrap: wrap;
            align-items: center; justify-content: space-between; gap: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.25);
            font-size: 12px;
        }
        .stk-grp { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
        .stk-btn {
            display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px;
            border-radius: 6px; font-size: 12px; font-weight: 700; cursor: pointer;
            border: 1px solid #334155; background: #1e293b; color: #f8fafc; text-decoration: none;
        }
        .stk-btn.print { background: #16a34a; border-color: #16a34a; color: #fff; }
        .stk-btn.print:hover { background: #15803d; }
        .stk-sel {
            background: #1e293b; color: #f8fafc; border: 1px solid #475569;
            border-radius: 6px; padding: 5px 9px; font-size: 12px; font-weight: 600;
        }
        .stk-num {
            width: 56px; background: #1e293b; color: #f8fafc; border: 1px solid #475569;
            border-radius: 5px; padding: 4px 6px; font-size: 12px; font-weight: 700; text-align: center;
        }
        .stk-size-bar {
            display: inline-flex; flex-wrap: wrap; align-items: center; gap: 6px;
            background: rgba(255,255,255,0.06); border: 1px solid #334155;
            padding: 4px 8px; border-radius: 7px;
        }
        .stk-size-bar label { font-size: 11px; color: #94a3b8; font-weight: 700; }
        .stk-btn.save { background: #e37209; border-color: #e37209; color: #fff; padding: 5px 11px; font-size: 11.5px; }
        .stk-btn.save:hover { background: #c96205; }
        .stk-chk-lbl { display: inline-flex; align-items: center; gap: 4px; cursor: pointer; font-weight: 600; }

        /* Screen preview wrapper */
        .preview-stage {
            padding: 20px;
            display: flex;
            flex-wrap: wrap;
            gap: 14px;
            justify-content: center;
        }

        /* Exact 2 inch x 1 inch Thermal Label */
        .sticker-wrap {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 4px;
        }
        .sticker-screen-tag {
            font-size: 10.5px; color: #475569; font-weight: 700;
            display: flex; align-items: center; gap: 8px;
        }
        .sticker-screen-tag a { color: #0284c7; text-decoration: none; }
        .tag-pill {
            padding: 1px 7px; border-radius: 999px; font-size: 9.5px; font-weight: 800; text-transform: uppercase;
        }
        .tag-pill.pass      { background: #dcfce7; color: #15803d; border: 1px solid #86efac; }
        .tag-pill.deviation { background: #fef3c7; color: #b45309; border: 1px solid #fcd34d; }
        .tag-pill.fail      { background: #fee2e2; color: #dc2626; border: 1px solid #fca5a5; }

        .sticker {
            width: 2in;
            height: 1in;
            background: #ffffff;
            color: #000000;
            border: 1.5px dashed #94a3b8;
            padding: 0.04in 0.05in;
            display: flex;
            align-items: center;
            gap: 0.05in;
            overflow: hidden;
            box-shadow: 0 3px 10px rgba(15,23,42,0.14);
        }

        /* Screen-only status color coding (Pass = Green, Deviation = Orange, Fail = Red) */
        .sticker.st-pass {
            border: 2px solid #16a34a;
            background: #f0fdf4;
        }
        .sticker.st-pass .stk-dec {
            background: #16a34a; color: #ffffff; border-color: #16a34a;
        }
        .sticker.st-pass .stk-spool { color: #14532d; }

        .sticker.st-deviation {
            border: 2px solid #d97706;
            background: #fffbeb;
        }
        .sticker.st-deviation .stk-dec {
            background: #d97706; color: #ffffff; border-color: #d97706;
        }
        .sticker.st-deviation .stk-spool { color: #92400e; }

        /* DISTINCT FAIL / HOLD STICKER DESIGN (Impossible to mix with Pass/Dev!) */
        .sticker.st-fail {
            border: 2.5px solid #dc2626;
            background: #fef2f2;
            flex-direction: column;
            align-items: stretch;
            gap: 0.02in;
            padding: 0.03in 0.04in;
        }
        .fail-banner {
            text-align: center;
            font-size: 6.5pt;
            font-weight: 900;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            padding: 1.5px 3px;
            border: 1.5px solid #dc2626;
            background: #dc2626;
            color: #ffffff;
            line-height: 1.05;
        }
        .fail-body {
            flex: 1;
            display: flex;
            align-items: center;
            gap: 0.05in;
            min-height: 0;
        }
        .st-fail .stk-qr {
            width: 0.64in;
            height: 0.64in;
        }
        .st-fail .stk-qr img, .st-fail .stk-qr canvas {
            width: 0.62in !important;
            height: 0.62in !important;
        }
        .st-fail .stk-spool {
            font-size: 9pt;
            color: #991b1b;
        }
        .st-fail .stk-dec {
            background: #dc2626; color: #ffffff; border-color: #dc2626;
        }
        .fail-reason {
            font-size: 5.7pt;
            font-weight: 800;
            color: #991b1b;
            border: 0.8px dashed #dc2626;
            padding: 1px 3px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .fail-foot {
            font-size: 5.4pt;
            font-weight: 900;
            text-align: center;
            letter-spacing: 0.4px;
            border-top: 1px solid #dc2626;
            color: #991b1b;
            padding-top: 1px;
        }
        .stk-qr {
            width: 0.80in;
            height: 0.80in;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #ffffff;
        }
        .stk-qr img, .stk-qr canvas {
            width: 0.78in !important;
            height: 0.78in !important;
            display: block;
            image-rendering: pixelated;
        }
        .stk-info {
            flex: 1;
            min-width: 0;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            line-height: 1.12;
        }
        .stk-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 2px;
            border-bottom: 1px solid #000;
            padding-bottom: 1.5px;
        }
        .stk-spool {
            font-size: 9.5pt;
            font-weight: 900;
            letter-spacing: 0.2px;
            white-space: nowrap;
        }
        .stk-dec {
            font-size: 6pt;
            font-weight: 900;
            border: 1px solid #000;
            padding: 0.5px 3px;
            border-radius: 2px;
            white-space: nowrap;
        }
        .stk-prod {
            font-size: 6.4pt;
            font-weight: 800;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            margin-top: 1px;
        }
        .stk-line {
            font-size: 6.1pt;
            font-weight: 700;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .stk-foot {
            font-size: 5.3pt;
            font-weight: 700;
            border-top: 0.7px solid #000;
            padding-top: 1px;
            display: flex;
            justify-content: space-between;
            white-space: nowrap;
        }

        .hidden-sticker { display: none !important; }

        /* Base print resets (Dynamic @page size & gap injected via #dyn_stk_style) */
        @media print {
            html, body {
                margin: 0 !important;
                padding: 0 !important;
                background: #ffffff !important;
            }
            .stk-toolbar, .sticker-screen-tag { display: none !important; }
            .sticker {
                border: none !important;
                box-shadow: none !important;
                margin: 0 !important;
                background: #ffffff !important;
                color: #000000 !important;
            }
            /* Strictly Black & White in Print (No color ink!), keep distinct Fail structural borders */
            .sticker.st-pass, .sticker.st-deviation {
                background: #ffffff !important;
                border: none !important;
            }
            .sticker.st-fail {
                background: #ffffff !important;
                border: 2px solid #000000 !important;
            }
            .stk-spool, .stk-prod, .stk-line, .stk-foot, .fail-reason, .fail-foot {
                color: #000000 !important;
                border-color: #000000 !important;
            }
            .stk-dec {
                background: #ffffff !important;
                color: #000000 !important;
                border: 1.2px solid #000000 !important;
            }
            .fail-banner {
                background: #ffffff !important;
                color: #000000 !important;
                border: 1.8px solid #000000 !important;
            }
        }
    </style>
    <style id="dyn_stk_style"></style>
</head>
<body>

<div class="stk-toolbar">
    <div class="stk-grp">
        <strong style="color:#fb923c; font-size:13px;">Spool QR Stickers &mdash; <?php echo htmlspecialchars($batch_no); ?></strong>
        <span style="color:#94a3b8;">(<span id="vis_stk_cnt"><?php echo count($coils); ?></span> / <?php echo count($coils); ?>)</span>

        <!-- Permanent DB Sticker Size & Gap Controls -->
        <div class="stk-size-bar">
            <label>W</label>
            <input type="number" step="0.05" min="0.5" id="inp_stk_w" class="stk-num" value="<?php echo number_format($stk_w, 2, '.', ''); ?>" oninput="applyStickerLayout()">
            <label>&times; H</label>
            <input type="number" step="0.05" min="0.5" id="inp_stk_h" class="stk-num" value="<?php echo number_format($stk_h, 2, '.', ''); ?>" oninput="applyStickerLayout()">
            <select id="inp_stk_u" class="stk-sel" style="padding:4px 6px;" onchange="onUnitChange()">
                <option value="in" <?php echo ($stk_u === 'in') ? 'selected' : ''; ?>>in</option>
                <option value="mm" <?php echo ($stk_u === 'mm') ? 'selected' : ''; ?>>mm</option>
            </select>
            <label>Gap</label>
            <input type="number" step="0.02" min="0" id="inp_stk_g" class="stk-num" value="<?php echo number_format($stk_g, 2, '.', ''); ?>" oninput="applyStickerLayout()">
            <label>Cols</label>
            <select id="inp_stk_cols" class="stk-sel" style="padding:4px 6px;" onchange="applyStickerLayout()">
                <option value="1" <?php echo ($stk_cols === 1) ? 'selected' : ''; ?>>1-Up</option>
                <option value="2" <?php echo ($stk_cols === 2) ? 'selected' : ''; ?>>2-Up</option>
                <option value="3" <?php echo ($stk_cols === 3) ? 'selected' : ''; ?>>3-Up</option>
                <option value="4" <?php echo ($stk_cols === 4) ? 'selected' : ''; ?>>4-Up</option>
            </select>
            <button type="button" id="btn_save_stk_cfg" class="stk-btn save" onclick="saveStickerSettings()">Save</button>
            <span id="stk_save_msg" style="font-size:11px; color:#4ade80; font-weight:700; display:none;">Saved!</span>
        </div>
    </div>
    <div class="stk-grp">
        <select id="qr_mode_sel" class="stk-sel" onchange="renderAllQrCodes()" title="QR Scan Content Mode">
            <option value="text" selected>QR: Direct Details (Offline)</option>
            <option value="url">QR: Web Link (Live Page)</option>
        </select>

        <label class="stk-chk-lbl" style="color:#4ade80;"><input type="checkbox" id="f_pass" checked onchange="filterStickers()"> Pass</label>
        <label class="stk-chk-lbl" style="color:#fbbf24;"><input type="checkbox" id="f_dev" checked onchange="filterStickers()"> Dev</label>
        <label class="stk-chk-lbl" style="color:#f87171;"><input type="checkbox" id="f_fail" checked onchange="filterStickers()"> Fail</label>

        <button type="button" class="stk-btn print" onclick="window.print();">Print (<span id="btn_lbl_size"><?php echo $stk_w . '&times;' . $stk_h . $stk_u; ?></span>)</button>
        <button type="button" class="stk-btn" onclick="window.close();">Close</button>
    </div>
</div>

<?php if (empty($coils)) { ?>
    <div style="text-align:center; padding:50px 20px; font-size:14px; color:#475569;">
        No spools found for QC Batch #<?php echo htmlspecialchars($batch_no); ?>.
    </div>
<?php } else { ?>
<div class="preview-stage">
    <?php foreach ($coils as $c) {
        $cid = intval($c['id']);
        $dec_raw = $c['qc_decision'] ?: 'Pass';
        $dec_key = strtolower($dec_raw);
        $dec_short = ($dec_raw === 'Deviation') ? 'DEV' : strtoupper($dec_raw);
        $wt  = number_format(floatval($c['coil_weight']), 1);
        $len = floatval(isset($c['length_mtr']) ? $c['length_mtr'] : 0);
        $jnt = intval(isset($c['no_of_joints']) ? $c['no_of_joints'] : 0);
        $dia = number_format(floatval($c['finish_size']), 3);
        $bl  = number_format(floatval($c['breaking_load_kn']), 2);
        $uts = number_format(floatval($c['uts']), 0);
        $ncr = !empty($c['nc_reason']) ? trim($c['nc_reason']) : 'QC Spec Not Met';
    ?>
    <div class="sticker-wrap" data-dec="<?php echo htmlspecialchars($dec_key); ?>">
        <div class="sticker-screen-tag">
            <span><?php echo htmlspecialchars($c['coil_no']); ?></span>
            <span class="tag-pill <?php echo htmlspecialchars($dec_key); ?>"><?php echo strtoupper(htmlspecialchars($dec_raw)); ?></span>
            <a target="_blank" href="<?php echo base_url() . 'index.php/Welcome/spool_qr/' . $cid; ?>">QR Page &rarr;</a>
        </div>

        <?php if ($dec_key === 'fail') { ?>
        <!-- DISTINCT FAIL / REJECT STICKER LAYOUT (Never mixes with Pass/Deviation!) -->
        <div class="sticker st-fail">
            <div class="fail-banner">&#9888; FAIL / HOLD &mdash; DO NOT DISPATCH &#9888;</div>
            <div class="fail-body">
                <div class="stk-qr" id="qr_box_<?php echo $cid; ?>" data-cid="<?php echo $cid; ?>"></div>
                <div class="stk-info">
                    <div class="stk-top" style="border-bottom-width:1.4px;">
                        <span class="stk-spool">X <?php echo htmlspecialchars($c['coil_no']); ?></span>
                        <span class="stk-dec">REJECT</span>
                    </div>
                    <div class="stk-prod"><?php echo htmlspecialchars($short_prod); ?></div>
                    <div class="stk-line">Wt: <?php echo $wt; ?>Kg | Dia: <?php echo $dia; ?> | BL: <?php echo $bl; ?>kN</div>
                    <div class="fail-reason">NC: <?php echo htmlspecialchars($ncr); ?></div>
                </div>
            </div>
            <div class="fail-foot">*** QUARANTINE / REWORK &bull; <?php echo htmlspecialchars($batch_no . ' • ' . $entry_date_fmt); ?> ***</div>
        </div>
        <?php } else { ?>
        <!-- NORMAL PASS / DEVIATION STICKER LAYOUT -->
        <div class="sticker st-<?php echo htmlspecialchars($dec_key); ?>">
            <div class="stk-qr" id="qr_box_<?php echo $cid; ?>" data-cid="<?php echo $cid; ?>"></div>
            <div class="stk-info">
                <div class="stk-top">
                    <span class="stk-spool"><?php echo htmlspecialchars($c['coil_no']); ?></span>
                    <span class="stk-dec"><?php echo $dec_short; ?></span>
                </div>
                <div class="stk-prod"><?php echo htmlspecialchars($short_prod); ?></div>
                <div class="stk-line">Wt: <?php echo $wt; ?>Kg | L: <?php echo ($len > 0 ? round($len) . 'm' : '-'); ?></div>
                <div class="stk-line">Dia: <?php echo $dia; ?> | Jnt: <?php echo $jnt; ?></div>
                <div class="stk-line">BL: <?php echo $bl; ?>kN | <?php echo $uts; ?>MPa</div>
                <div class="stk-foot">
                    <span><?php echo htmlspecialchars($batch_no); ?></span>
                    <span><?php echo htmlspecialchars($entry_date_fmt); ?></span>
                </div>
            </div>
        </div>
        <?php } ?>
    </div>
    <?php } ?>
</div>
<?php } ?>

<script>
    var qrPayloads = <?php echo json_encode($qr_payloads); ?>;

    function renderAllQrCodes() {
        var mode = document.getElementById('qr_mode_sel').value || 'text';
        var boxes = document.querySelectorAll('.stk-qr');
        for (var i = 0; i < boxes.length; i++) {
            var box = boxes[i];
            var cid = box.getAttribute('data-cid');
            var payload = (qrPayloads[cid] && qrPayloads[cid][mode]) ? qrPayloads[cid][mode] : '';
            box.innerHTML = '';
            if (payload && typeof QRCode !== 'undefined') {
                new QRCode(box, {
                    text: payload,
                    width: 150,
                    height: 150,
                    colorDark: '#000000',
                    colorLight: '#ffffff',
                    correctLevel: QRCode.CorrectLevel.L
                });
            }
        }
    }

    function filterStickers() {
        var showPass = document.getElementById('f_pass').checked;
        var showDev  = document.getElementById('f_dev').checked;
        var showFail = document.getElementById('f_fail').checked;
        var wraps = document.querySelectorAll('.sticker-wrap');
        var vis = 0;
        for (var i = 0; i < wraps.length; i++) {
            var d = wraps[i].getAttribute('data-dec');
            var ok = (d === 'pass' && showPass) || (d === 'deviation' && showDev) || (d === 'fail' && showFail);
            wraps[i].classList.toggle('hidden-sticker', !ok);
            if (ok) vis++;
        }
        document.getElementById('vis_stk_cnt').textContent = vis;
    }

    var prevUnit = '<?php echo $stk_u; ?>';

    function onUnitChange() {
        var u = document.getElementById('inp_stk_u').value;
        var wEl = document.getElementById('inp_stk_w');
        var hEl = document.getElementById('inp_stk_h');
        var gEl = document.getElementById('inp_stk_g');
        var w = parseFloat(wEl.value) || 2;
        var h = parseFloat(hEl.value) || 1;
        var g = parseFloat(gEl.value) || 0;
        if (prevUnit === 'in' && u === 'mm') {
            wEl.value = (w * 25.4).toFixed(1);
            hEl.value = (h * 25.4).toFixed(1);
            gEl.value = (g * 25.4).toFixed(1);
        } else if (prevUnit === 'mm' && u === 'in') {
            wEl.value = (w / 25.4).toFixed(2);
            hEl.value = (h / 25.4).toFixed(2);
            gEl.value = (g / 25.4).toFixed(2);
        }
        prevUnit = u;
        applyStickerLayout();
    }

    function applyStickerLayout() {
        var w = parseFloat(document.getElementById('inp_stk_w').value) || 2;
        var h = parseFloat(document.getElementById('inp_stk_h').value) || 1;
        var u = document.getElementById('inp_stk_u').value || 'in';
        var g = Math.max(0, parseFloat(document.getElementById('inp_stk_g').value) || 0);
        var cols = parseInt(document.getElementById('inp_stk_cols').value, 10) || 1;

        // Convert to inches for proportional QR & font scaling
        var wIn = (u === 'mm') ? (w / 25.4) : w;
        var hIn = (u === 'mm') ? (h / 25.4) : h;
        var scale = Math.max(0.75, Math.min(2.2, Math.min(wIn / 2.0, hIn / 1.0)));

        var qrBox  = Math.min(h * 0.78, w * 0.40);
        var qrFail = Math.min(h * 0.62, w * 0.34);
        var pageW  = (cols > 1) ? ((w * cols) + (g * (cols - 1))).toFixed(2) : w.toFixed(2);
        var pageH  = (h + g).toFixed(2);

        var css = ''
            + '.sticker { width: ' + w + u + ' !important; height: ' + h + u + ' !important; }\n'
            + '.stk-qr { width: ' + qrBox.toFixed(2) + u + ' !important; height: ' + qrBox.toFixed(2) + u + ' !important; }\n'
            + '.stk-qr img, .stk-qr canvas { width: ' + (qrBox * 0.96).toFixed(2) + u + ' !important; height: ' + (qrBox * 0.96).toFixed(2) + u + ' !important; }\n'
            + '.st-fail .stk-qr { width: ' + qrFail.toFixed(2) + u + ' !important; height: ' + qrFail.toFixed(2) + u + ' !important; }\n'
            + '.st-fail .stk-qr img, .st-fail .stk-qr canvas { width: ' + (qrFail * 0.96).toFixed(2) + u + ' !important; height: ' + (qrFail * 0.96).toFixed(2) + u + ' !important; }\n'
            + '.stk-spool { font-size: ' + (9.5 * scale).toFixed(1) + 'pt !important; }\n'
            + '.stk-dec { font-size: ' + (6.0 * scale).toFixed(1) + 'pt !important; }\n'
            + '.stk-prod { font-size: ' + (6.4 * scale).toFixed(1) + 'pt !important; }\n'
            + '.stk-line { font-size: ' + (6.1 * scale).toFixed(1) + 'pt !important; }\n'
            + '.stk-foot { font-size: ' + (5.3 * scale).toFixed(1) + 'pt !important; }\n'
            + '.fail-banner { font-size: ' + (6.4 * scale).toFixed(1) + 'pt !important; }\n'
            + '.fail-reason { font-size: ' + (5.7 * scale).toFixed(1) + 'pt !important; }\n'
            + '.fail-foot { font-size: ' + (5.3 * scale).toFixed(1) + 'pt !important; }\n'
            + '.preview-stage { gap: ' + Math.max(12, Math.round(g * (u === 'mm' ? 3.8 : 96))) + 'px; }\n'
            + '@page { size: ' + pageW + u + ' ' + pageH + u + '; margin: 0; }\n'
            + '@media print {\n'
            + '  html, body { width: ' + pageW + u + ' !important; }\n';

        if (cols === 1) {
            css += ''
                + '  .preview-stage { display: block !important; padding: 0 !important; margin: 0 !important; }\n'
                + '  .sticker-wrap { display: block !important; margin: 0 0 ' + g + u + ' 0 !important; padding: 0 !important; page-break-after: always; break-after: page; }\n'
                + '  .sticker-wrap:last-of-type { page-break-after: auto; break-after: auto; }\n';
        } else {
            css += ''
                + '  .preview-stage { display: grid !important; grid-template-columns: repeat(' + cols + ', ' + w + u + '); column-gap: ' + g + u + '; row-gap: ' + g + u + '; padding: 0 !important; margin: 0 !important; justify-content: start !important; }\n'
                + '  .sticker-wrap { display: block !important; margin: 0 !important; padding: 0 !important; break-inside: avoid; page-break-inside: avoid; }\n';
        }
        css += '}\n';

        document.getElementById('dyn_stk_style').textContent = css;
        document.getElementById('btn_lbl_size').innerHTML = w + '&times;' + h + u;
    }

    function saveStickerSettings() {
        var btn = document.getElementById('btn_save_stk_cfg');
        var msg = document.getElementById('stk_save_msg');
        btn.disabled = true;
        btn.textContent = 'Saving...';

        var fd = new FormData();
        fd.append('width', document.getElementById('inp_stk_w').value);
        fd.append('height', document.getElementById('inp_stk_h').value);
        fd.append('unit', document.getElementById('inp_stk_u').value);
        fd.append('gap', document.getElementById('inp_stk_g').value);
        fd.append('cols', document.getElementById('inp_stk_cols').value);

        fetch('<?php echo base_url() . "index.php/Welcome/save_qc_sticker_settings"; ?>', {
            method: 'POST',
            body: fd
        })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            btn.disabled = false;
            btn.textContent = 'Save';
            if (res && res.status === 'success') {
                applyStickerLayout();
                msg.textContent = 'Saved!';
                msg.style.color = '#4ade80';
                msg.style.display = 'inline';
                setTimeout(function() { msg.style.display = 'none'; }, 2500);
            } else {
                alert((res && res.message) ? res.message : 'Unable to save settings');
            }
        })
        .catch(function() {
            btn.disabled = false;
            btn.textContent = 'Save';
            alert('Error saving sticker settings.');
        });
    }

    window.onload = function() {
        applyStickerLayout();
        renderAllQrCodes();
    };
</script>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
