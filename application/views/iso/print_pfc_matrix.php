<?php
$comp = (isset($company) && is_array($company)) ? $company : array();
$comp_name = strtoupper(trim((string)($comp['full_name'] ?? ($comp['short_name'] ?? 'METALCORE INDUSTRIES'))));
$comp_logo = !empty($comp['logo_url']) ? $comp['logo_url'] : (!empty($comp['logo']) ? base_url(ltrim($comp['logo'], '/')) : '');
$comp_addr = trim((string)($comp['full_address'] ?? ''));
$doc_no  = !empty($doc['doc_no']) ? $doc['doc_no'] : 'MCI-QMS-PFC-02';
$rev_no  = isset($doc['rev_no']) && $doc['rev_no'] !== '' ? $doc['rev_no'] : '00';
$eff_dt  = !empty($doc['effective_date']) ? date('d-m-Y', strtotime($doc['effective_date'])) : date('d-m-Y');
$sel_sz  = trim((string)($size ?? ''));
$sel_gr  = trim((string)($grade ?? ''));

// [sn, op_no, desc, variation, sym_idx (0=Op, 1=Op+Insp, 2=Insp, 3=Storage), prod_char, proc_char]
$ops = array(
    array(1,  '10', 'Raw Material Receipt',                'Wrong Grade Dispatch',                     0, 'Verify Ch. & Grade As per Bill / Invoice',                    '—'),
    array(2,  '11', 'Raw Material Inspection / Testing',   'Wrong Identification',                     2, 'Wire OD, Tensile Strength, Surface, Breaking Load, Elong.',   '—'),
    array(3,  '12', 'Raw Material Storage',                'Wrong Storage',                            3, 'Proper Storage with Identification Tag',                      'Maintain FIFO'),
    array(4,  '13', 'Raw Material Spooling',               'Wrong Size Spooling',                      1, 'Verify Size Before Material Spooling',                        'Micrometer'),
    array(5,  '20', 'Core Strand / Closing',               'Wrong Pitch, Lay and B.L.',                1, 'Length, Surface & Casting',                                   'Length Meter'),
    array(6,  '30', 'Final Closing',                       'Wrong Pitch, Lay, B.L., Opening & Twist',  1, 'Length, Surface & Casting',                                   'Length Meter'),
    array(7,  '40', 'Material Rewinding',                  'Material Identification & Length',         1, 'OD, Surface, Opening, Twisting, Straightness & Length',       'Length Meter & Testing Jig'),
    array(8,  '50', 'Final Inspection',                    'Material Wound / Defect',                  2, 'OD, Surface, Opening, Twisting, Straightness & Length',       'Testing Jig'),
    array(9,  '60', 'FG Storage',                          'Mixing / Wrong Location',                  3, 'Proper Lot & Size Tagging',                                   'FIFO'),
    array(10, '70', 'Pre-Dispatch Inspection (PDI)',       'Wrong Material Offered for Inspection',    2, 'OD Variation, Surface Defect, Breaking Load',                 'UTM & Micrometer'),
    array(11, '80', 'Packing',                             'Not As Per Packing Standard',              0, 'Reel / Coil Label & Wrapping',                                'Packing Checklist'),
    array(12, '90', 'Dispatch',                            'Wrong Material Dispatch',                  0, 'Invoice, Packing List, TC & PDIR Verified',                   'Gate / Dispatch Check'),
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars($doc_no . ' — Process Flow Chart (Detailed Matrix)'); ?></title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; background: #cbd5e1; font-family: 'Segoe UI', Arial, sans-serif; color: #111; font-size: 9.8px; }
    .toolbar { background: #0f172a; color: #fff; padding: 8px 16px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px; }
    .toolbar input { padding: 4px 8px; border-radius: 4px; border: 1px solid #475569; background: #1e293b; color: #fff; font-size: 11px; width: 130px; }
    .toolbar button { background: #e37209; color: #fff; border: none; border-radius: 5px; padding: 5px 12px; font-weight: 700; cursor: pointer; font-size: 11.5px; }
    .page { width: 297mm; min-height: 210mm; margin: 10px auto; background: #fff; padding: 9mm 10mm; box-shadow: 0 4px 18px rgba(0,0,0,0.22); }
    table.hdr { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
    table.hdr td { border: 1px solid #111; padding: 5px 8px; vertical-align: middle; }
    .sym { display: inline-block; width: 16px; height: 16px; line-height: 14px; text-align: center; font-weight: 900; font-size: 11px; vertical-align: middle; }
    .sym-op   { border: 2px solid #0f172a; border-radius: 50%; }
    .sym-oi   { border: 2px solid #0284c7; background: #e0f2fe; border-radius: 2px; }
    .sym-insp { border: 2px solid #d97706; background: #fef3c7; }
    .sym-stor { border: 2px solid #16a34a; background: #dcfce7; clip-path: polygon(50% 0%, 100% 100%, 0% 100%); width: 17px; height: 15px; }
    .legend { font-size: 9px; line-height: 1.75; }
    .meta { display: flex; justify-content: space-between; background: #f8fafc; border: 1px solid #111; padding: 4px 10px; font-weight: 700; font-size: 10px; margin-bottom: 6px; }
    table.tbl { width: 100%; border-collapse: collapse; font-size: 9.2px; }
    table.tbl th, table.tbl td { border: 1px solid #222; padding: 5px 5px; vertical-align: middle; }
    table.tbl th { background: #e2e8f0; font-weight: 800; text-align: center; }
    .ctr { text-align: center; }
    .sig-row { margin-top: 20px; display: flex; justify-content: space-between; font-size: 10.5px; font-weight: 700; }
    .sig-box { width: 32%; border-top: 1px solid #111; padding-top: 4px; text-align: center; }
    @page { size: A4 landscape; margin: 5mm; }
    @media print { body { background: #fff; } .toolbar { display: none !important; } .page { margin: 0; box-shadow: none; width: 100%; min-height: auto; padding: 2mm; } }
</style>
</head>
<body>
<div class="toolbar">
    <strong><?php echo htmlspecialchars($doc_no); ?> — Process Flow Chart (Detailed Matrix)</strong>
    <form method="get" style="display:flex;gap:6px;align-items:center;margin:0;">
        <input name="size" placeholder="Size (e.g. 3.10 mm)" value="<?php echo htmlspecialchars($sel_sz); ?>">
        <input name="grade" placeholder="Grade (e.g. GI / SS304)" value="<?php echo htmlspecialchars($sel_gr); ?>">
        <button type="submit">Apply</button>
        <button type="button" onclick="window.print()">&#128424; Print A4 Landscape</button>
        <button type="button" style="background:#475569;" onclick="window.close()">Close</button>
    </form>
</div>
<div class="page">
    <table class="hdr">
        <tr>
            <td style="width:27%;">
                <div style="display:flex;align-items:center;gap:8px;">
                    <?php if ($comp_logo !== ''): ?><img src="<?php echo htmlspecialchars($comp_logo); ?>" alt="Logo" style="max-height:42px;max-width:72px;object-fit:contain;flex-shrink:0;" onerror="this.style.display='none'"><?php endif; ?>
                    <div style="line-height:1.25;"><div style="font-weight:800;font-size:11px;"><?php echo htmlspecialchars($comp_name); ?></div><?php if ($comp_addr !== ''): ?><div style="font-size:7.8px;color:#475569;"><?php echo htmlspecialchars($comp_addr); ?></div><?php endif; ?></div>
                </div>
            </td>
            <td style="width:29%;text-align:center;">
                <div style="font-size:15.5px;font-weight:800;">PROCESS FLOW CHART</div>
                <div style="font-size:9px;color:#475569;">IATF / ISO 9001:2015 Matrix</div>
            </td>
            <td style="width:22%;font-size:9.2px;line-height:1.5;">
                <strong>Document No.:</strong> <?php echo htmlspecialchars($doc_no); ?><br>
                <strong>Revision No.:</strong> <?php echo htmlspecialchars($rev_no); ?><br>
                <strong>Effective Date:</strong> <?php echo htmlspecialchars($eff_dt); ?>
            </td>
            <td style="width:22%;" class="legend">
                <span class="sym sym-op"></span> &nbsp;Operation<br>
                <span class="sym sym-oi"></span> &nbsp;Operation with Inspection<br>
                <span class="sym sym-insp"></span> &nbsp;Inspection &nbsp;&nbsp; <span class="sym sym-stor"></span> &nbsp;Storage
            </td>
        </tr>
    </table>

    <div class="meta">
        <span>Size : <?php echo htmlspecialchars($sel_sz !== '' ? $sel_sz : '___________________________'); ?></span>
        <span>Grade : <?php echo htmlspecialchars($sel_gr !== '' ? $sel_gr : '___________________________'); ?></span>
    </div>

    <table class="tbl">
        <thead>
            <tr>
                <th rowspan="2" style="width:4%;">S.<br>No.</th>
                <th rowspan="2" style="width:6%;">Op.<br>No.</th>
                <th rowspan="2" style="width:18%;">Process / Operation Description</th>
                <th rowspan="2" style="width:16%;">Incoming Source of Variation</th>
                <th colspan="4" style="width:16%;">Process Flow</th>
                <th rowspan="2" style="width:25%;">Product Characteristics</th>
                <th rowspan="2" style="width:15%;">Process Characteristics</th>
            </tr>
            <tr>
                <th style="width:4%;">Op.</th>
                <th style="width:4%;">Op+In</th>
                <th style="width:4%;">Insp.</th>
                <th style="width:4%;">Stor.</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($ops as $o): ?>
            <tr>
                <td class="ctr"><?php echo $o[0]; ?></td>
                <td class="ctr"><strong><?php echo $o[1]; ?></strong></td>
                <td><strong><?php echo htmlspecialchars($o[2]); ?></strong></td>
                <td><?php echo htmlspecialchars($o[3]); ?></td>
                <td class="ctr"><?php if ($o[4] === 0) echo '<span class="sym sym-op"></span>'; ?></td>
                <td class="ctr"><?php if ($o[4] === 1) echo '<span class="sym sym-oi"></span>'; ?></td>
                <td class="ctr"><?php if ($o[4] === 2) echo '<span class="sym sym-insp"></span>'; ?></td>
                <td class="ctr"><?php if ($o[4] === 3) echo '<span class="sym sym-stor"></span>'; ?></td>
                <td><?php echo htmlspecialchars($o[5]); ?></td>
                <td class="ctr"><?php echo htmlspecialchars($o[6]); ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <div class="sig-row">
        <div class="sig-box">PREPARED BY — PROD. / QMS</div>
        <div class="sig-box">REVIEWED BY — QMR</div>
        <div class="sig-box">APPROVED BY — M.D.</div>
    </div>
</div>
</body>
</html>
