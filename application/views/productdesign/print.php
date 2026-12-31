<?php
$comp = isset($company) && is_array($company) ? $company : [];
$com_name = !empty($comp['full_name']) ? $comp['full_name'] : 'MetalCore Industries';
$com_addr = !empty($comp['full_address']) ? $comp['full_address'] : '';
$com_gst  = !empty($comp['gstno']) ? $comp['gstno'] : '';
$com_mob  = !empty($comp['mob1']) ? $comp['mob1'] : '';
$com_mail = !empty($comp['email']) ? $comp['email'] : '';
$logo_rel = !empty($comp['logo']) ? trim((string)$comp['logo']) : '';
$logo_url = ($logo_rel !== '' && file_exists(FCPATH . $logo_rel)) ? (base_url() . $logo_rel) : '';

$d = $design ?? [];
$items = $d['items'] ?? [];
$rmBreakdown = $rm_breakdown ?? [];
$subStages = $sub_stages ?? [];
$wtGm = (float)($d['calc_wt_per_mtr_gm'] ?? 0);
$scrapPct = (float)($d['scrap_allowance_pct'] ?? 2.0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Product Design Sheet — <?= htmlspecialchars($d['design_code'] . ' ' . $d['design_name']) ?></title>
<style>
    @page { size: A4 portrait; margin: 10mm; }
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; background: #e5e7eb; color: #111827; font-family: Arial, Helvetica, sans-serif; font-size: 10.5px; line-height: 1.38; }
    .no-print {
        background: #1f2937; color: #fff; padding: 10px 18px;
        display: flex; align-items: center; justify-content: space-between; gap: 10px;
        position: sticky; top: 0; z-index: 99;
    }
    .no-print button {
        padding: 6px 14px; border-radius: 6px; border: 1px solid #4b5563;
        background: #374151; color: #fff; font-weight: 700; font-size: 12px; cursor: pointer;
    }
    .no-print button.primary { background: #e37209; border-color: #e37209; }
    .sheet { width: 210mm; min-height: 297mm; margin: 14px auto; padding: 11mm; background: #fff; box-shadow: 0 4px 18px rgba(0,0,0,0.12); }
    .hdr { width: 100%; border-collapse: collapse; border-bottom: 2px solid #111827; margin-bottom: 10px; }
    .hdr td { vertical-align: middle; padding-bottom: 7px; }
    .doc-box { border: 1.8px solid #111827; padding: 5px 11px; display: inline-block; text-align: right; background: #fff; }
    .sec-h { font-size: 11px; font-weight: 900; text-transform: uppercase; border-bottom: 1.5px solid #111827; padding-bottom: 3px; margin: 12px 0 6px; }
    /* Ink-saving White Headers & Totals */
    .tbl { width: 100%; border-collapse: collapse; margin-bottom: 8px; font-size: 10px; }
    .tbl th, .tbl td { border: 1px solid #111827; padding: 4.5px 6px; vertical-align: top; }
    .tbl th { background: #ffffff; color: #111827; font-weight: 800; text-transform: uppercase; font-size: 9px; border-bottom: 1.8px solid #111827; text-align: left; }
    .tbl tfoot td { background: #ffffff; font-weight: 800; border-top: 1.8px solid #111827; }
    .kv { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
    .kv td { border: 1px solid #111827; padding: 4px 7px; font-size: 10px; }
    .kv td.k { width: 18%; font-weight: 800; background: #ffffff; color: #374151; }
    .kv td.v { width: 32%; font-weight: 700; }
    .r { text-align: right !important; }
    .c { text-align: center !important; }
    .sig { width: 100%; border-collapse: collapse; margin-top: 24px; }
    .sig td { width: 33.33%; text-align: center; padding: 28px 6px 5px; border: 1px solid #9ca3af; font-size: 9.5px; font-weight: 700; }
    @media print {
        body { background: #fff; }
        .no-print { display: none !important; }
        .sheet { width: 100%; min-height: auto; margin: 0; padding: 0; box-shadow: none; }
    }
</style>
</head>
<body>
<div class="no-print">
    <div><strong>Engineering BOM &amp; Product Design Sheet</strong> — <?= htmlspecialchars($d['design_code']) ?></div>
    <div style="display:flex; gap:8px;">
        <button class="primary" onclick="window.print()">🖨 Print Sheet</button>
        <button onclick="window.close()">✕ Close</button>
    </div>
</div>

<div class="sheet">
    <table class="hdr">
        <tr>
            <?php if ($logo_url !== ''): ?>
            <td style="width:65px; padding-right:10px;"><img src="<?= htmlspecialchars($logo_url) ?>" style="max-width:60px; max-height:50px;"></td>
            <?php endif; ?>
            <td>
                <div style="font-size:15px; font-weight:900; text-transform:uppercase;"><?= htmlspecialchars($com_name) ?></div>
                <?php if ($com_addr !== ''): ?><div style="font-size:9.5px; color:#374151;"><?= htmlspecialchars($com_addr) ?></div><?php endif; ?>
                <div style="font-size:9.5px; color:#374151;">
                    <?= htmlspecialchars(implode(' | ', array_filter([
                        $com_gst ? 'GSTIN: ' . $com_gst : '',
                        $com_mob ? 'Ph: ' . $com_mob : '',
                        $com_mail ? 'Email: ' . $com_mail : '',
                    ]))) ?>
                </div>
            </td>
            <td style="text-align:right; width:215px;">
                <div class="doc-box">
                    <div style="font-size:11.5px; font-weight:900; text-transform:uppercase;">PRODUCT DESIGN SHEET</div>
                    <div style="font-size:10px; font-weight:800; margin-top:2px;"><?= htmlspecialchars($d['design_code']) ?> (<?= htmlspecialchars($d['revision_no']) ?>)</div>
                    <div style="font-size:9px; color:#374151;">Print Date: <?= date('d-m-Y') ?></div>
                </div>
            </td>
        </tr>
    </table>

    <div class="sec-h">1. Product &amp; Technical Specification</div>
    <table class="kv">
        <tr>
            <td class="k">Design Name</td><td class="v"><?= htmlspecialchars($d['design_name']) ?></td>
            <td class="k">Production Stage</td><td class="v"><?= htmlspecialchars($d['stage_label']) ?></td>
        </tr>
        <tr>
            <td class="k">Material / Grade</td><td class="v"><?= htmlspecialchars($d['material_type'] . ' — ' . ($d['grade_name'] ?: 'Standard')) ?></td>
            <td class="k">Sellable FG</td><td class="v"><?= $d['is_fg_sellable'] === 'Yes' ? htmlspecialchars($d['fg_product_name'] ?: 'Yes') : 'Intermediate Semi-FG' ?></td>
        </tr>
        <tr>
            <td class="k">Construction</td><td class="v"><?= htmlspecialchars($d['construction']) ?></td>
            <td class="k">Nominal Dia &amp; Tol.</td><td class="v"><?= number_format((float)$d['nominal_dia_mm'], 2) ?> mm (<?= htmlspecialchars($d['tolerance_mm']) ?>)</td>
        </tr>
        <tr>
            <td class="k">Lay Dir &amp; Pitch</td><td class="v"><?= htmlspecialchars($d['lay_direction']) ?><?= (float)$d['lay_length_mm'] > 0 ? ' • ' . number_format((float)$d['lay_length_mm'], 1) . ' mm' : '' ?></td>
            <td class="k">Machine Type</td><td class="v"><?= htmlspecialchars($d['recommended_machine_type'] ?: '—') ?></td>
        </tr>
        <tr>
            <td class="k">Total Wire Count</td><td class="v"><?= (int)$d['total_wires'] ?> Wires</td>
            <td class="k">Net Weight</td><td class="v"><?= number_format($wtGm, 2) ?> gm/m (<?= number_format($wtGm, 2) ?> Kg / 1,000 m)</td>
        </tr>
    </table>

    <div class="sec-h">2. Direct Layer Composition (Stage <?= (int)$d['stage_no'] ?> BOM)</div>
    <table class="tbl">
        <thead>
            <tr>
                <th class="c" style="width:28px;">#</th>
                <th>Layer Role</th>
                <th>Source</th>
                <th>Component (RM Wire / Sub-Stage Strand)</th>
                <th class="c">Dia (mm)</th>
                <th class="c">Qty</th>
                <th class="c">Lay Factor</th>
                <th class="c">Dir</th>
                <th class="c">Wires</th>
                <th class="r">Wt (gm/m)</th>
            </tr>
        </thead>
        <tbody>
            <?php $i = 1; foreach ($items as $it): ?>
            <tr>
                <td class="c"><?= $i++ ?></td>
                <td><?= htmlspecialchars($it['layer_role']) ?></td>
                <td><?= htmlspecialchars($it['component_source']) ?></td>
                <td><strong><?= htmlspecialchars($it['component_label']) ?></strong><?= !empty($it['notes']) ? '<br><small>' . htmlspecialchars($it['notes']) . '</small>' : '' ?></td>
                <td class="c"><?= number_format((float)$it['wire_dia_mm'], 2) ?></td>
                <td class="c"><strong><?= (int)$it['wire_qty'] ?></strong></td>
                <td class="c"><?= number_format((float)$it['lay_factor'], 3) ?></td>
                <td class="c"><?= htmlspecialchars($it['lay_dir']) ?></td>
                <td class="c"><?= (int)$it['line_total_wires'] ?></td>
                <td class="r"><?= number_format((float)$it['line_wt_per_mtr_gm'], 2) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="8" class="r">TOTAL (Net Weight / Meter)</td>
                <td class="c"><?= (int)$d['total_wires'] ?></td>
                <td class="r"><?= number_format($wtGm, 2) ?> gm/m</td>
            </tr>
        </tfoot>
    </table>

    <?php if (!empty($subStages)): ?>
    <div class="sec-h">3. Intermediate Sub-Stage Strands Required</div>
    <table class="tbl">
        <thead>
            <tr>
                <th>Stage</th>
                <th>Sub-Design Code &amp; Name</th>
                <th>Construction &amp; Dia</th>
                <th>Recommended Machine</th>
                <th class="c">Strands / Unit</th>
                <th class="r">Kg per 1,000 m</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($subStages as $ss): ?>
            <tr>
                <td>Stage <?= (int)$ss['stage_no'] ?></td>
                <td><strong><?= htmlspecialchars($ss['design_code'] . ' — ' . $ss['design_name']) ?></strong></td>
                <td><?= htmlspecialchars($ss['construction']) ?> (<?= number_format((float)$ss['nominal_dia_mm'], 2) ?> mm)</td>
                <td><?= htmlspecialchars($ss['machine_type'] ?: '—') ?></td>
                <td class="c"><?= (int)$ss['qty_per_unit'] ?></td>
                <td class="r"><?= number_format((float)$ss['wt_per_mtr_gm'], 2) ?> Kg</td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>

    <div class="sec-h"><?= !empty($subStages) ? '4.' : '3.' ?> Exploded Base Single Wire (RM) Requirement (Per 1,000 Meters)</div>
    <table class="tbl">
        <thead>
            <tr>
                <th class="c" style="width:28px;">#</th>
                <th>Raw Material Single Wire</th>
                <th class="c">Dia (mm)</th>
                <th class="c">Total Wires</th>
                <th class="r">Share (%)</th>
                <th class="r">Net Kg / 1,000 m</th>
                <th class="r">Gross Kg / 1,000 m (+<?= number_format($scrapPct, 1) ?>% Scrap)</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $ri = 1; $totNet = 0; $totGross = 0;
            foreach ($rmBreakdown as $rm):
                $netKg = (float)$rm['kg_per_1000m'];
                $grKg  = $netKg * (1 + $scrapPct / 100);
                $totNet += $netKg; $totGross += $grKg;
            ?>
            <tr>
                <td class="c"><?= $ri++ ?></td>
                <td><strong><?= htmlspecialchars($rm['rm_name']) ?></strong></td>
                <td class="c"><?= number_format((float)$rm['wire_dia_mm'], 2) ?></td>
                <td class="c"><?= (int)$rm['total_wire_count'] ?></td>
                <td class="r"><?= number_format((float)$rm['pct_share'], 2) ?>%</td>
                <td class="r"><?= number_format($netKg, 2) ?> Kg</td>
                <td class="r"><strong><?= number_format($grKg, 2) ?> Kg</strong></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="5" class="r">TOTAL BASE RAW MATERIAL PER 1,000 METERS</td>
                <td class="r"><?= number_format($totNet, 2) ?> Kg</td>
                <td class="r"><?= number_format($totGross, 2) ?> Kg</td>
            </tr>
        </tfoot>
    </table>

    <?php if (!empty($d['remarks'])): ?>
        <div style="border:1px solid #111827; padding:6px 8px; margin-top:8px; font-size:10px;">
            <strong>Process / Engineering Notes:</strong> <?= htmlspecialchars($d['remarks']) ?>
        </div>
    <?php endif; ?>

    <table class="sig">
        <tr>
            <td>Designed By (Production Engg.)</td>
            <td>Verified By (QC Dept.)</td>
            <td>Approved By (Plant Head)</td>
        </tr>
    </table>
</div>
<?php $this->load->view('main/print_validator'); ?>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
