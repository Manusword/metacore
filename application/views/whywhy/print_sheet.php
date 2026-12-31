<?php
$comp      = (isset($company) && is_array($company)) ? $company : array();
$comp_name = strtoupper(trim((string)($comp['full_name'] ?? ($comp['short_name'] ?? 'METALCORE INDUSTRIES'))));
$comp_logo = !empty($comp['logo']) ? ((stripos($comp['logo'], 'http') === 0) ? $comp['logo'] : base_url(ltrim($comp['logo'], '/'))) : '';
$comp_addr = trim((string)($comp['full_address'] ?? ''));
$doc_no    = !empty($doc['doc_no']) ? $doc['doc_no'] : 'MCI-QMS-WWA-01';
$rev_no    = (isset($doc['rev_no']) && $doc['rev_no'] !== '') ? $doc['rev_no'] : '00';
$eff_dt    = !empty($doc['effective_date']) ? date('d-m-Y', strtotime($doc['effective_date'])) : date('d-m-Y');

$w          = $ww ?? array();
$st_lbl     = strtoupper($st ?? 'GENERAL');
$saved_list = $saved_list ?? array();
$filter_type = $filter_type ?? '';
$search_q    = $search_q ?? '';
$pick_id     = intval($pick_id ?? 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars($doc_no . ' — Why-Why (5-Why) Analysis Sheet'); ?></title>
<style>
    @page { size: A4 portrait; margin: 8mm; }
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; background: #cbd5e1; font-family: 'Segoe UI', Arial, sans-serif; color: #111827; font-size: 11.5px; }
    .toolbar {
        background: #0f172a; color: #fff; padding: 8px 14px;
        display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;
    }
    .toolbar select, .toolbar input[type="text"] {
        padding: 4px 7px; border-radius: 5px; border: 1px solid #475569;
        background: #1e293b; color: #fff; font-size: 11.5px;
    }
    .toolbar button, .toolbar a.tbtn {
        background: #e37209; color: #fff; border: none; border-radius: 5px;
        padding: 5px 11px; font-weight: 700; cursor: pointer; font-size: 11.5px; text-decoration: none;
    }
    .toolbar a.tbtn.sec, .toolbar button.sec { background: #475569; }
    .sheet {
        width: 210mm; min-height: 277mm; margin: 10px auto; background: #fff;
        padding: 8mm; box-shadow: 0 4px 18px rgba(0,0,0,0.22);
        display: flex; flex-direction: column;
    }
    table.hdr { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
    table.hdr td { border: 1.2px solid #111; padding: 6px 8px; vertical-align: middle; }
    table.meta { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
    table.meta td { border: 1px solid #334155; padding: 5px 8px; font-size: 11px; }
    table.meta td.lbl { background: #f1f5f9; font-weight: 800; width: 18%; }
    .prob-box { border: 1.5px solid #dc2626; background: #fef2f2; border-radius: 6px; padding: 8px 10px; margin-bottom: 10px; }
    .prob-box .plbl { font-size: 9.5px; font-weight: 800; color: #b91c1c; text-transform: uppercase; letter-spacing: .4px; }
    .prob-box .ptxt { font-size: 13px; font-weight: 700; margin-top: 2px; min-height: 18px; }
    .why-row { border: 1px solid #94a3b8; border-left: 4px solid #e37209; border-radius: 5px; padding: 6px 10px; margin-bottom: 3px; min-height: 44px; }
    .why-lbl { font-size: 9.8px; font-weight: 800; color: #c2410c; text-transform: uppercase; }
    .why-txt { font-size: 11.8px; margin-top: 2px; white-space: pre-wrap; }
    .arrow { text-align: center; font-size: 12px; color: #64748b; line-height: 1; margin: 1px 0 3px; }
    .rc-box { border: 1.5px solid #16a34a; background: #f0fdf4; border-radius: 6px; padding: 8px 10px; margin-top: 8px; min-height: 48px; }
    .rc-box .rlbl { font-size: 9.8px; font-weight: 800; color: #15803d; text-transform: uppercase; }
    .cm-box { border: 1.5px solid #0284c7; background: #f0f9ff; border-radius: 6px; padding: 8px 10px; margin-top: 8px; min-height: 54px; }
    .cm-box .clbl { font-size: 9.8px; font-weight: 800; color: #0369a1; text-transform: uppercase; }
    .signs { margin-top: auto; padding-top: 26px; display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; text-align: center; }
    .sign-line { border-top: 1px solid #111; padding-top: 4px; font-size: 10.5px; font-weight: 700; }
    @media print {
        body { background: #fff; }
        .toolbar { display: none !important; }
        .sheet { margin: 0; box-shadow: none; width: 100%; min-height: 274mm; padding: 3mm; }
    }
</style>
</head>
<body>
<div class="toolbar">
    <strong style="font-size:12.5px;"><?php echo htmlspecialchars($doc_no); ?> — 5-Why Analysis Sheet</strong>
    <form method="get" action="<?php echo base_url('index.php/Whywhy/print_sheet/general/0'); ?>" style="display:flex; flex-wrap:wrap; gap:6px; align-items:center; margin:0;">
        <select name="filter_type" onchange="this.form.submit()" title="Filter by Source">
            <option value="all" <?php echo ($filter_type === '' || $filter_type === 'all') ? 'selected' : ''; ?>>All Sources</option>
            <option value="capa" <?php echo ($filter_type === 'capa') ? 'selected' : ''; ?>>CAPA</option>
            <option value="redbin" <?php echo ($filter_type === 'redbin') ? 'selected' : ''; ?>>Red Bin</option>
            <option value="breakdown" <?php echo ($filter_type === 'breakdown') ? 'selected' : ''; ?>>Breakdown</option>
            <option value="general" <?php echo ($filter_type === 'general') ? 'selected' : ''; ?>>General</option>
        </select>
        <input type="text" name="q" value="<?php echo htmlspecialchars($search_q); ?>" placeholder="Search problem / M/C..." style="width:165px;">
        <select name="ww_id" onchange="this.form.submit()" style="max-width:260px;" title="Select Saved 5-Why Record">
            <option value="0">— Blank Printable Sheet —</option>
            <?php foreach ($saved_list as $sl):
                $dt_s = !empty($sl['entry_date']) ? date('d-m-y', strtotime($sl['entry_date'])) : '';
                $lbl = '[' . strtoupper($sl['source_type']) . '] ' . mb_strimwidth((string)$sl['problem_title'], 0, 42, '...') . ($dt_s ? " ({$dt_s})" : '');
            ?>
                <option value="<?php echo intval($sl['id']); ?>" <?php echo ($pick_id === intval($sl['id'])) ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($lbl); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Search</button>
        <a href="<?php echo base_url('index.php/Whywhy/print_sheet/general/0'); ?>" class="tbtn sec">Blank</a>
        <button type="button" onclick="window.print()">&#128424; Print A4</button>
        <button type="button" class="sec" onclick="window.close()">Close</button>
    </form>
</div>

<div class="sheet">
    <table class="hdr">
        <tr>
            <td style="width:30%;">
                <div style="display:flex; align-items:center; gap:8px;">
                    <?php if ($comp_logo !== ''): ?>
                        <img src="<?php echo htmlspecialchars($comp_logo); ?>" alt="Logo" style="max-height:42px; max-width:72px; object-fit:contain; flex-shrink:0;" onerror="this.style.display='none'">
                    <?php endif; ?>
                    <div style="line-height:1.25;">
                        <div style="font-weight:800; font-size:11px;"><?php echo htmlspecialchars($comp_name); ?></div>
                        <?php if ($comp_addr !== ''): ?><div style="font-size:8px; color:#475569;"><?php echo htmlspecialchars($comp_addr); ?></div><?php endif; ?>
                    </div>
                </div>
            </td>
            <td style="width:46%; text-align:center;">
                <div style="font-size:14px; font-weight:800; color:#111;">WHY-WHY (5-WHY) ANALYSIS SHEET</div>
                <div style="font-size:9px; color:#334155;">Root Cause Investigation &amp; Permanent Countermeasure (ISO 9001:2015)</div>
            </td>
            <td style="width:24%; font-size:9px; line-height:1.5;">
                <strong>FORMAT NO.:</strong> <?php echo htmlspecialchars($doc_no); ?><br>
                <strong>REV. NO.:</strong> <?php echo htmlspecialchars($rev_no); ?><br>
                <strong>EFF. DATE:</strong> <?php echo htmlspecialchars($eff_dt); ?>
            </td>
        </tr>
    </table>

    <table class="meta">
        <tr>
            <td class="lbl">Analysis Date</td><td><?php echo !empty($w['entry_date']) ? date('d-m-Y', strtotime($w['entry_date'])) : '_____ / _____ / 202___'; ?></td>
            <td class="lbl">Department</td><td><?php echo htmlspecialchars($w['dept'] ?? 'Quality / Maintenance'); ?></td>
        </tr>
        <tr>
            <td class="lbl">Machine / Item</td><td><?php echo htmlspecialchars($w['mc_or_item'] ?? ''); ?></td>
            <td class="lbl">Ref. Source / Status</td><td><strong><?php echo !empty($w) ? htmlspecialchars($st_lbl . ' #' . intval($sid ?? 0) . ' — ' . ($w['status'] ?? 'Open')) : 'Blank Sheet'; ?></strong></td>
        </tr>
    </table>

    <div class="prob-box">
        <div class="plbl">Problem Statement / Defect / Breakdown</div>
        <div class="ptxt"><?php echo htmlspecialchars($w['problem_title'] ?? ''); ?></div>
    </div>

    <?php for ($i = 1; $i <= 5; $i++): ?>
        <div class="why-row">
            <div class="why-lbl">Why <?php echo $i; ?>?</div>
            <div class="why-txt"><?php echo htmlspecialchars($w['why' . $i] ?? ''); ?></div>
        </div>
        <?php if ($i < 5): ?><div class="arrow">▼</div><?php endif; ?>
    <?php endfor; ?>

    <div class="rc-box">
        <div class="rlbl">Verified Root Cause</div>
        <div class="why-txt" style="font-weight:700;"><?php echo htmlspecialchars($w['root_cause'] ?? ''); ?></div>
    </div>

    <div class="cm-box">
        <div class="clbl">Permanent Countermeasure / Preventive Action (CAPA)</div>
        <div class="why-txt"><?php echo htmlspecialchars($w['countermeasure'] ?? ''); ?></div>
        <div style="margin-top:8px; font-size:10.5px; color:#334155;">
            <b>Responsibility:</b> <?php echo htmlspecialchars($w['responsibility'] ?? '_______________________'); ?> &nbsp;&nbsp;|&nbsp;&nbsp;
            <b>Target Date:</b> <?php echo !empty($w['target_date']) ? date('d-m-Y', strtotime($w['target_date'])) : '____/____/202__'; ?>
        </div>
    </div>

    <div class="signs">
        <div><div style="height:28px;"></div><div class="sign-line">Prepared By (<?php echo htmlspecialchars($w['updated_by'] ?? 'QA / Maint.'); ?>)</div></div>
        <div><div style="height:28px;"></div><div class="sign-line">Reviewed By (Production / QC)</div></div>
        <div><div style="height:28px;"></div><div class="sign-line">Approved By (For <?php echo htmlspecialchars($comp_name); ?>)</div></div>
    </div>
</div>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
