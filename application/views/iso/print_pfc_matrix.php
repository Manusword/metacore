<?php
$comp = (isset($company) && is_array($company)) ? $company : array();
$comp_name = strtoupper(trim((string)($comp['full_name'] ?? ($comp['short_name'] ?? 'METALCORE INDUSTRIES'))));
$comp_logo = !empty($comp['logo_url']) ? $comp['logo_url'] : (!empty($comp['logo']) ? base_url(ltrim($comp['logo'], '/')) : '');
$comp_addr = trim((string)($comp['full_address'] ?? ''));
$doc_no  = !empty($doc['doc_no']) ? $doc['doc_no'] : 'MCI-QMS-PFC-02';
$rev_no  = !empty($rev_no) ? $rev_no : (isset($doc['rev_no']) && $doc['rev_no'] !== '' ? $doc['rev_no'] : '00');
$eff_dt  = !empty($doc['effective_date']) ? date('d-m-Y', strtotime($doc['effective_date'])) : date('d-m-Y');
$sel_sz  = trim((string)($size ?? ''));
$sel_gr  = trim((string)($grade ?? ''));
$hist    = (isset($history) && is_array($history)) ? $history : array();
$cur_id  = intval($loaded_id ?? 0);

$default_ops = array(
    array('op_no'=>'10', 'desc'=>'Raw Material Receipt',              'variation'=>'Wrong Grade Dispatch',                    'cols'=>array('op','','',''),   'prod_char'=>'Verify Ch. & Grade As per Bill / Invoice',                  'proc_char'=>'—'),
    array('op_no'=>'11', 'desc'=>'Raw Material Inspection / Testing', 'variation'=>'Wrong Identification',                    'cols'=>array('','','insp',''), 'prod_char'=>'Wire OD, Tensile Strength, Surface, Breaking Load, Elong.', 'proc_char'=>'UTM & Micrometer'),
    array('op_no'=>'12', 'desc'=>'Raw Material Storage',              'variation'=>'Wrong Storage',                           'cols'=>array('','','','stor'), 'prod_char'=>'Proper Storage with Identification Tag',                    'proc_char'=>'Maintain FIFO'),
    array('op_no'=>'13', 'desc'=>'Bobbin Winding / Spooling',         'variation'=>'Wrong Wire Size Winding',                 'cols'=>array('','oi','',''),   'prod_char'=>'Verify Wire Dia Before Bobbin Winding',                     'proc_char'=>'Micrometer & Tension'),
    array('op_no'=>'20', 'desc'=>'Stranding (1x7 / 1x19 / 3x9)',      'variation'=>'Wrong Pitch, Lay and B.L.',               'cols'=>array('','oi','',''),   'prod_char'=>'Strand Dia, Lay Length, Surface & Preforming',              'proc_char'=>'Vernier & Lay Scale'),
    array('op_no'=>'30', 'desc'=>'Final Rope Closing (7x7)',          'variation'=>'Wrong Pitch, Lay, B.L., Opening & Twist', 'cols'=>array('','oi','',''),   'prod_char'=>'Rope OD, Lay Length, Surface & Casting',                    'proc_char'=>'Length Counter'),
    array('op_no'=>'40', 'desc'=>'Rewinding / Spooling',              'variation'=>'Material Identification & Length',        'cols'=>array('','oi','',''),   'prod_char'=>'OD, Surface, Opening, Twisting, Straightness & Length',     'proc_char'=>'Length Meter & Jig'),
    array('op_no'=>'50', 'desc'=>'Final QC Inspection',               'variation'=>'Material Wound / Defect',                 'cols'=>array('','','insp',''), 'prod_char'=>'OD, Construction, Breaking Load, Zinc / SS Grade',          'proc_char'=>'UTM & Testing Jig'),
    array('op_no'=>'60', 'desc'=>'FG Storage',                        'variation'=>'Mixing / Wrong Location',                 'cols'=>array('','','','stor'), 'prod_char'=>'Proper Spool Batch & Size Tagging',                         'proc_char'=>'FIFO'),
    array('op_no'=>'70', 'desc'=>'Pre-Dispatch Inspection (PDI)',     'variation'=>'Wrong Material Offered for Inspection',   'cols'=>array('','','insp',''), 'prod_char'=>'OD Variation, Surface Defect, Breaking Load & TC',          'proc_char'=>'UTM & Micrometer'),
    array('op_no'=>'80', 'desc'=>'Packing',                           'variation'=>'Not As Per Packing Standard',             'cols'=>array('op','','',''),   'prod_char'=>'Reel / Spool Label & Stretch Wrapping',                     'proc_char'=>'Packing Checklist'),
    array('op_no'=>'90', 'desc'=>'Dispatch',                          'variation'=>'Wrong Material Dispatch',                 'cols'=>array('op','','',''),   'prod_char'=>'Invoice, Packing List, TC & PDIR Verified',                 'proc_char'=>'Gate / Dispatch Check'),
);

$init_ops = (!empty($saved_ops) && is_array($saved_ops)) ? $saved_ops : $default_ops;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars($doc_no . ' — Process Flow Chart (Interactive Matrix)'); ?></title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; background: #cbd5e1; font-family: 'Segoe UI', Arial, sans-serif; color: #111; font-size: 9.8px; }
    .toolbar { background: #0f172a; color: #fff; padding: 8px 16px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px; position: sticky; top: 0; z-index: 200; }
    .toolbar input { padding: 4px 8px; border-radius: 4px; border: 1px solid #475569; background: #1e293b; color: #fff; font-size: 11px; }
    .toolbar button { background: #e37209; color: #fff; border: none; border-radius: 5px; padding: 5px 11px; font-weight: 700; cursor: pointer; font-size: 11.5px; }
    .page { width: 297mm; min-height: 210mm; margin: 10px auto; background: #fff; padding: 9mm 10mm; box-shadow: 0 4px 18px rgba(0,0,0,0.22); }
    table.hdr { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
    table.hdr td { border: 1px solid #111; padding: 5px 8px; vertical-align: middle; }

    /* Process Flow Icons */
    .sym { display: inline-flex; align-items: center; justify-content: center; width: 17px; height: 17px; font-weight: 900; font-size: 10.5px; vertical-align: middle; user-select: none; }
    .sym-op    { border: 2px solid #0f172a; border-radius: 50%; background: #fff; }
    .sym-oi    { border: 2px solid #0284c7; background: #e0f2fe; border-radius: 2px; position: relative; }
    .sym-oi::after { content: ''; width: 9px; height: 9px; border: 1.6px solid #0f172a; border-radius: 50%; display: block; }
    .sym-insp  { border: 2px solid #d97706; background: #fef3c7; }
    .sym-stor  { border: 2px solid #16a34a; background: #dcfce7; clip-path: polygon(0% 0%, 100% 0%, 50% 100%); width: 18px; height: 16px; }
    .sym-tran  { color: #2563eb; font-size: 15px; line-height: 1; }
    .sym-delay { border: 2px solid #dc2626; background: #fee2e2; border-radius: 2px 10px 10px 2px; font-size: 9px; color: #991b1b; }
    .sym-dec   { width: 14px; height: 14px; border: 2px solid #7c3aed; background: #f3e8ff; transform: rotate(45deg); }

    .legend-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 4px 10px;
        font-size: 8.6px;
        line-height: 1.3;
        align-items: center;
    }
    .legend-item {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        white-space: nowrap;
        font-weight: 600;
    }
    .meta { display: flex; justify-content: space-between; background: #f8fafc; border: 1px solid #111; padding: 4px 10px; font-weight: 700; font-size: 10px; margin-bottom: 6px; gap: 16px; }
    table.tbl { width: 100%; border-collapse: collapse; font-size: 9.2px; }
    table.tbl th, table.tbl td { border: 1px solid #222; padding: 4px 4px; vertical-align: middle; }
    table.tbl th { background: #f1f5f9; color: #0f172a; font-weight: 800; text-align: center; }
    .ctr { text-align: center; }
    .pfc-inp { width: 100%; border: none; background: transparent; font: inherit; color: #0f172a; padding: 2px 3px; outline: none; }
    .pfc-inp.bold { font-weight: 700; }
    .pfc-inp.ctr { text-align: center; }
    .pfc-inp:hover { background: rgba(227,114,9,0.06); }
    .pfc-inp:focus { background: #fffbeb; outline: 1px dashed #e37209; }

    .sym-cell { cursor: pointer; min-width: 28px; height: 26px; transition: background 0.12s; position: relative; }
    .sym-cell:hover { background: #fff7ed !important; box-shadow: inset 0 0 0 1.5px #e37209; }
    .row-act-btn { border: 1px solid #cbd5e1; background: #f8fafc; color: #334155; border-radius: 3px; padding: 1px 5px; font-size: 10px; font-weight: 800; cursor: pointer; margin: 0 1px; }
    .row-act-btn:hover { background: #e37209; color: #fff; border-color: #e37209; }
    .row-act-btn.del:hover { background: #dc2626; border-color: #dc2626; }

    /* Floating Symbol Picker Popover */
    .sym-picker {
        display: none; position: fixed; z-index: 9999; width: 225px;
        background: #0f172a; color: #fff; border: 1px solid #475569; border-radius: 9px;
        padding: 8px; box-shadow: 0 14px 32px rgba(0,0,0,0.38);
    }
    .sym-picker-hd { font-size: 10.5px; font-weight: 800; color: #fb923c; text-transform: uppercase; margin-bottom: 6px; padding-bottom: 4px; border-bottom: 1px solid #334155; display: flex; justify-content: space-between; }
    .sym-opt {
        display: flex; align-items: center; gap: 9px; width: 100%; padding: 5px 7px; border-radius: 5px;
        border: none; background: transparent; color: #f8fafc; font-size: 11.5px; font-weight: 600;
        cursor: pointer; text-align: left;
    }
    .sym-opt:hover { background: rgba(227,114,9,0.28); }
    .sym-opt .ico-wrap { width: 22px; display: inline-flex; justify-content: center; }

    .sig-row { margin-top: 18px; display: flex; justify-content: space-between; font-size: 10.5px; font-weight: 700; }
    .sig-box { width: 32%; border-top: 1px solid #111; padding-top: 4px; text-align: center; }

    .hist-box { width: 297mm; margin: 0 auto 28px; background: #fff; border-radius: 8px; padding: 12px 15px; box-shadow: 0 3px 14px rgba(0,0,0,0.16); }
    .hist-tbl { width: 100%; border-collapse: collapse; font-size: 10.5px; margin-top: 8px; }
    .hist-tbl th, .hist-tbl td { border: 1px solid #cbd5e1; padding: 5px 8px; text-align: left; }
    .hist-tbl th { background: #f1f5f9; font-weight: 800; }
    .hist-tbl tr.cur td { background: #fff7ed; font-weight: 700; }

    @page { size: A4 landscape; margin: 5mm; }
    @media print {
        body { background: #fff; }
        .toolbar, .hist-box, .sym-picker, .no-print { display: none !important; }
        .page { margin: 0; box-shadow: none; width: 100%; min-height: auto; padding: 2mm; }
        .sym-cell:hover { box-shadow: none; background: transparent !important; }
    }
</style>
</head>
<body>
<div class="toolbar">
    <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
        <strong><?php echo htmlspecialchars($doc_no); ?> — Interactive Process Flow Matrix</strong>
        <span style="font-size:11px;color:#cbd5e1;">💡 Click any <b>Process Flow</b> box to pick/change icon</span>
        <span id="pfcStatus" style="font-size:11px;color:#4ade80;font-weight:700;"></span>
    </div>
    <div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;">
        <input id="pfc_note" placeholder="Change note (optional)..." style="width:175px;">
        <button type="button" style="background:#0284c7;" onclick="addPfcRow()">+ Add Step</button>
        <button type="button" style="background:#16a34a;" id="pfcSaveBtn" onclick="savePfcMatrix()">💾 Save PFC Matrix</button>
        <button type="button" style="background:#334155;" onclick="document.getElementById('pfcHistoryBox').scrollIntoView({behavior:'smooth'})">History (<?php echo count($hist); ?>)</button>
        <button type="button" onclick="window.print()">🖨 Print A4</button>
        <button type="button" style="background:#475569;" onclick="window.close()">Close</button>
    </div>
</div>

<!-- Floating Icon Picker -->
<div class="sym-picker" id="pfcSymPicker">
    <div class="sym-picker-hd">
        <span>Choose PFC Icon</span>
        <span style="cursor:pointer;color:#94a3b8;" onclick="closeSymPicker()">&times;</span>
    </div>
    <button type="button" class="sym-opt" onclick="pickPfcSym('op')"><span class="ico-wrap"><span class="sym sym-op"></span></span> Operation</button>
    <button type="button" class="sym-opt" onclick="pickPfcSym('oi')"><span class="ico-wrap"><span class="sym sym-oi"></span></span> Operation + Inspection</button>
    <button type="button" class="sym-opt" onclick="pickPfcSym('insp')"><span class="ico-wrap"><span class="sym sym-insp"></span></span> Inspection / Testing</button>
    <button type="button" class="sym-opt" onclick="pickPfcSym('tran')"><span class="ico-wrap"><span class="sym sym-tran">&#8680;</span></span> Transport / Move</button>
    <button type="button" class="sym-opt" onclick="pickPfcSym('delay')"><span class="ico-wrap"><span class="sym sym-delay">D</span></span> Delay / Hold</button>
    <button type="button" class="sym-opt" onclick="pickPfcSym('dec')"><span class="ico-wrap"><span class="sym sym-dec"></span></span> Decision / Check</button>
    <button type="button" class="sym-opt" onclick="pickPfcSym('stor')"><span class="ico-wrap"><span class="sym sym-stor"></span></span> Storage (FIFO)</button>
    <button type="button" class="sym-opt" style="color:#f87171;border-top:1px solid #334155;margin-top:3px;" onclick="pickPfcSym('')"><span class="ico-wrap">&times;</span> Clear / Blank</button>
</div>

<div class="page">
    <table class="hdr">
        <tr>
            <td style="width:23%;">
                <div style="display:flex;align-items:center;gap:8px;">
                    <?php if ($comp_logo !== ''): ?><img src="<?php echo htmlspecialchars($comp_logo); ?>" alt="Logo" style="max-height:38px;max-width:66px;object-fit:contain;flex-shrink:0;" onerror="this.style.display='none'"><?php endif; ?>
                    <div style="line-height:1.2;"><div style="font-weight:800;font-size:10.5px;"><?php echo htmlspecialchars($comp_name); ?></div><?php if ($comp_addr !== ''): ?><div style="font-size:7.5px;color:#475569;"><?php echo htmlspecialchars($comp_addr); ?></div><?php endif; ?></div>
                </div>
            </td>
            <td style="width:23%;text-align:center;">
                <div style="font-size:14.5px;font-weight:800;">PROCESS FLOW CHART</div>
                <div style="font-size:8.8px;color:#475569;">IATF / ISO 9001:2015 Matrix</div>
            </td>
            <td style="width:18%;font-size:8.8px;line-height:1.4;">
                <strong>Document No.:</strong> <?php echo htmlspecialchars($doc_no); ?><br>
                <strong>Revision No.:</strong> <span id="pfcRevDisp"><?php echo htmlspecialchars($rev_no); ?></span><br>
                <strong>Effective Date:</strong> <?php echo htmlspecialchars($eff_dt); ?>
            </td>
            <td style="width:36%;padding:4px 8px;">
                <div class="legend-grid">
                    <span class="legend-item"><span class="sym sym-op"></span> Operation</span>
                    <span class="legend-item"><span class="sym sym-oi"></span> Op + Inspection</span>
                    <span class="legend-item"><span class="sym sym-insp"></span> Inspection</span>
                    <span class="legend-item"><span class="sym sym-stor"></span> Storage</span>
                    <span class="legend-item"><span class="sym sym-tran">&#8680;</span> Transport</span>
                    <span class="legend-item"><span class="sym sym-delay">D</span> Delay</span>
                    <span class="legend-item"><span class="sym sym-dec"></span> Decision</span>
                </div>
            </td>
        </tr>
    </table>

    <div class="meta">
        <span style="flex:1;">Size / Construction : <input id="pfc_size" class="pfc-inp bold" style="width:70%;display:inline-block;border-bottom:1px dotted #64748b;" placeholder="All Sizes / e.g. 3.00 mm (7x7)" value="<?php echo htmlspecialchars($sel_sz); ?>"></span>
        <span style="flex:1;">Material Grade : <input id="pfc_grade" class="pfc-inp bold" style="width:70%;display:inline-block;border-bottom:1px dotted #64748b;" placeholder="GI (38B–62B) & SS G304" value="<?php echo htmlspecialchars($sel_gr); ?>"></span>
    </div>

    <table class="tbl">
        <thead>
            <tr>
                <th rowspan="2" style="width:3.5%;">S.<br>No.</th>
                <th rowspan="2" style="width:5.5%;">Op.<br>No.</th>
                <th rowspan="2" style="width:18%;">Process / Operation Description</th>
                <th rowspan="2" style="width:15%;">Incoming Source of Variation</th>
                <th colspan="4" style="width:14%;">Process Flow (Click to Set Icon)</th>
                <th rowspan="2" style="width:24%;">Product Characteristics</th>
                <th rowspan="2" style="width:14%;">Process Characteristics</th>
                <th rowspan="2" class="no-print" style="width:6%;">Act</th>
            </tr>
            <tr>
                <th style="width:3.5%;">Col 1</th>
                <th style="width:3.5%;">Col 2</th>
                <th style="width:3.5%;">Col 3</th>
                <th style="width:3.5%;">Col 4</th>
            </tr>
        </thead>
        <tbody id="pfcBody"></tbody>
    </table>

    <div class="sig-row">
        <div class="sig-box">PREPARED BY — PROD. / QMS</div>
        <div class="sig-box">REVIEWED BY — QMR</div>
        <div class="sig-box">APPROVED BY — M.D.</div>
    </div>
</div>

<!-- Change History Log -->
<div class="hist-box" id="pfcHistoryBox">
    <div style="display:flex;justify-content:space-between;align-items:center;">
        <h4 style="margin:0;font-size:13.5px;color:#0f172a;">📜 PFC Matrix Change &amp; Revision History</h4>
        <span style="font-size:11px;color:#64748b;">Every save records a full snapshot &amp; increments Revision No.</span>
    </div>
    <?php if (empty($hist)): ?>
        <div style="padding:12px 0;font-size:11.5px;color:#64748b;">No saved revisions yet — click any Process Flow cell to change an icon and click <strong>💾 Save PFC Matrix</strong> to create Rev 01.</div>
    <?php else: ?>
        <table class="hist-tbl">
            <thead>
                <tr>
                    <th style="width:70px;">Rev No.</th>
                    <th style="width:145px;">Saved Date &amp; Time</th>
                    <th style="width:130px;">Saved By</th>
                    <th style="width:150px;">Size / Grade</th>
                    <th>Changes / Revision Summary</th>
                    <th style="width:110px;">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($hist as $h): $is_c = (intval($h['id']) === $cur_id); ?>
                    <tr class="<?php echo $is_c ? 'cur' : ''; ?>">
                        <td><strong>Rev <?php echo htmlspecialchars($h['rev_no']); ?></strong></td>
                        <td><?php echo date('d-m-Y h:i A', strtotime($h['saved_at'])); ?></td>
                        <td><?php echo htmlspecialchars($h['saved_by']); ?></td>
                        <td><?php echo htmlspecialchars(trim(($h['size_val'] ?: 'All') . ' / ' . ($h['grade_val'] ?: 'All'))); ?></td>
                        <td><?php echo htmlspecialchars($h['change_summary']); ?></td>
                        <td>
                            <?php if ($is_c): ?>
                                <span style="color:#16a34a;font-weight:800;">✓ Active View</span>
                            <?php else: ?>
                                <a href="<?php echo site_url('Iso/qms_pfc_matrix?version_id=' . intval($h['id'])); ?>" style="color:#0284c7;font-weight:800;text-decoration:none;">↺ Load Version</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<script>
(function(){
    var OPS = <?php echo json_encode($init_ops); ?>;
    var ORIG_SNAP = JSON.parse(JSON.stringify(OPS));
    var activeCell = null; // { r, c }

    function symHtml(code) {
        if (!code) return '';
        if (code === 'tran') return '<span class="sym sym-tran" title="Transport">&#8680;</span>';
        if (code === 'delay') return '<span class="sym sym-delay" title="Delay / Hold">D</span>';
        var titles = { op:'Operation', oi:'Operation + Inspection', insp:'Inspection', stor:'Storage', dec:'Decision' };
        return '<span class="sym sym-' + code + '" title="' + (titles[code] || code) + '"></span>';
    }

    function esc(s) {
        return String(s == null ? '' : s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    function syncDomToOps() {
        var rows = document.querySelectorAll('#pfcBody tr.pfc-row');
        rows.forEach(function(tr, i) {
            if (!OPS[i]) return;
            OPS[i].op_no     = tr.querySelector('.f-opno').value;
            OPS[i].desc      = tr.querySelector('.f-desc').value;
            OPS[i].variation = tr.querySelector('.f-var').value;
            OPS[i].prod_char = tr.querySelector('.f-prod').value;
            OPS[i].proc_char = tr.querySelector('.f-proc').value;
        });
    }

    window.renderPfcTable = function() {
        var tb = document.getElementById('pfcBody');
        var h = '';
        OPS.forEach(function(o, r) {
            if (!Array.isArray(o.cols) || o.cols.length < 4) o.cols = ['op','','',''];
            h += '<tr class="pfc-row">';
            h += '  <td class="ctr"><strong>' + (r + 1) + '</strong></td>';
            h += '  <td class="ctr"><input class="pfc-inp bold ctr f-opno" value="' + esc(o.op_no) + '"></td>';
            h += '  <td><input class="pfc-inp bold f-desc" value="' + esc(o.desc) + '"></td>';
            h += '  <td><input class="pfc-inp f-var" value="' + esc(o.variation) + '"></td>';
            for (var c = 0; c < 4; c++) {
                h += '<td class="ctr sym-cell" onclick="openSymPicker(event,' + r + ',' + c + ')" title="Click to choose icon">' + symHtml(o.cols[c]) + '</td>';
            }
            h += '  <td><input class="pfc-inp f-prod" value="' + esc(o.prod_char) + '"></td>';
            h += '  <td><input class="pfc-inp ctr f-proc" value="' + esc(o.proc_char) + '"></td>';
            h += '  <td class="ctr no-print" style="white-space:nowrap;">' +
                    '<button type="button" class="row-act-btn" title="Move Up" onclick="movePfcRow(' + r + ',-1)">&uarr;</button>' +
                    '<button type="button" class="row-act-btn" title="Move Down" onclick="movePfcRow(' + r + ',1)">&darr;</button>' +
                    '<button type="button" class="row-act-btn del" title="Delete Step" onclick="delPfcRow(' + r + ')">&times;</button>' +
                 '</td>';
            h += '</tr>';
        });
        tb.innerHTML = h;
    };

    window.openSymPicker = function(ev, r, c) {
        ev.stopPropagation();
        syncDomToOps();
        activeCell = { r: r, c: c };
        var pk = document.getElementById('pfcSymPicker');
        pk.style.display = 'block';
        var rect = ev.currentTarget.getBoundingClientRect();
        var left = Math.min(window.innerWidth - 235, Math.max(8, rect.left));
        var top  = (rect.bottom + 245 > window.innerHeight) ? Math.max(8, rect.top - 245) : (rect.bottom + 4);
        pk.style.left = left + 'px';
        pk.style.top  = top + 'px';
    };

    window.closeSymPicker = function() {
        document.getElementById('pfcSymPicker').style.display = 'none';
        activeCell = null;
    };

    window.pickPfcSym = function(code) {
        if (!activeCell || !OPS[activeCell.r]) return;
        // Exclusive single-icon per row by default unless holding Shift, or clear other cols if placing standard single flow step
        OPS[activeCell.r].cols[activeCell.c] = code;
        closeSymPicker();
        renderPfcTable();
    };

    document.addEventListener('click', function(ev) {
        var pk = document.getElementById('pfcSymPicker');
        if (pk && pk.style.display === 'block' && !pk.contains(ev.target)) {
            closeSymPicker();
        }
    });

    window.addPfcRow = function() {
        syncDomToOps();
        var lastOp = OPS.length ? (parseInt(OPS[OPS.length - 1].op_no, 10) || (OPS.length * 10)) : 0;
        OPS.push({
            op_no: String(lastOp + 10),
            desc: 'New Operation Step',
            variation: '',
            cols: ['op','','',''],
            prod_char: '',
            proc_char: ''
        });
        renderPfcTable();
    };

    window.movePfcRow = function(idx, dir) {
        syncDomToOps();
        var ni = idx + dir;
        if (ni < 0 || ni >= OPS.length) return;
        var tmp = OPS[idx];
        OPS[idx] = OPS[ni];
        OPS[ni]  = tmp;
        renderPfcTable();
    };

    window.delPfcRow = function(idx) {
        if (OPS.length <= 1) { alert('At least one step is required.'); return; }
        if (!confirm('Remove step #' + (idx + 1) + '?')) return;
        syncDomToOps();
        OPS.splice(idx, 1);
        renderPfcTable();
    };

    function buildAutoDiff() {
        var diffs = [];
        if (OPS.length !== ORIG_SNAP.length) {
            diffs.push('Steps ' + ORIG_SNAP.length + '→' + OPS.length);
        }
        var iconChanges = 0, textChanges = 0;
        for (var i = 0; i < Math.min(OPS.length, ORIG_SNAP.length); i++) {
            if ((OPS[i].cols || []).join(',') !== (ORIG_SNAP[i].cols || []).join(',')) iconChanges++;
            if (OPS[i].desc !== ORIG_SNAP[i].desc || OPS[i].variation !== ORIG_SNAP[i].variation || OPS[i].prod_char !== ORIG_SNAP[i].prod_char || OPS[i].proc_char !== ORIG_SNAP[i].proc_char) textChanges++;
        }
        if (iconChanges > 0) diffs.push(iconChanges + ' flow icon(s) changed');
        if (textChanges > 0) diffs.push(textChanges + ' row text(s) edited');
        return diffs.join(', ');
    }

    window.savePfcMatrix = function() {
        syncDomToOps();
        var userNote = document.getElementById('pfc_note').value.trim();
        var autoDiff = buildAutoDiff();
        var summary  = userNote && autoDiff ? (userNote + ' (' + autoDiff + ')') : (userNote || autoDiff || 'Saved PFC Matrix snapshot');

        var btn = document.getElementById('pfcSaveBtn');
        var st  = document.getElementById('pfcStatus');
        btn.disabled = true;
        st.textContent = 'Saving...';

        var fd = new URLSearchParams();
        fd.append('ops_json', JSON.stringify(OPS));
        fd.append('size_val', document.getElementById('pfc_size').value.trim());
        fd.append('grade_val', document.getElementById('pfc_grade').value.trim());
        fd.append('change_summary', summary);

        fetch('<?php echo site_url("Iso/pfc_matrix_save"); ?>', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
            body: fd.toString()
        }).then(function(r){ return r.json(); }).then(function(res){
            btn.disabled = false;
            if (res && res.status === 'success') {
                st.textContent = '✓ Saved Rev ' + res.rev_no;
                window.location.href = '<?php echo site_url("Iso/qms_pfc_matrix"); ?>';
            } else {
                st.textContent = '';
                alert((res && res.message) ? res.message : 'Unable to save PFC Matrix.');
            }
        }).catch(function(){
            btn.disabled = false;
            st.textContent = '';
            alert('Network error while saving PFC Matrix.');
        });
    };

    renderPfcTable();
})();
</script>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
