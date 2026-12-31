<?php
$comp = isset($company) && is_array($company) ? $company : array();
$comp_name = strtoupper(trim((string)($comp['full_name'] ?? ($comp['name'] ?? 'METALCORE INDUSTRIES'))));
$comp_addr = trim((string)($comp['full_address'] ?? ($comp['address'] ?? '')));
$comp_logo = !empty($comp['logo_url']) ? $comp['logo_url'] : '';
$doc_no = !empty($doc['doc_no']) ? $doc['doc_no'] : 'MCI-QMS-SWOT-01';
$rev_no = (isset($doc['rev_no']) && $doc['rev_no'] !== '') ? $doc['rev_no'] : '00';
$eff_dt = !empty($doc['effective_date']) ? date('d-m-Y', strtotime($doc['effective_date'])) : date('d-m-Y');
$sw = isset($swot) && is_array($swot) ? $swot : array();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars($doc_no . ' — AI SWOT Analysis'); ?></title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; background: #cbd5e1; font-family: 'Segoe UI', Arial, sans-serif; color: #0f172a; font-size: 11px; line-height: 1.45; }
    .toolbar { background: #0f172a; color: #fff; padding: 8px 16px; display: flex; justify-content: space-between; align-items: center; }
    .toolbar button { background: #e37209; color: #fff; border: none; border-radius: 5px; padding: 5px 12px; font-weight: 700; cursor: pointer; font-size: 12px; }
    .page { width: 210mm; min-height: 297mm; margin: 12px auto; background: #fff; padding: 12mm 13mm; box-shadow: 0 4px 18px rgba(0,0,0,0.22); }
    .top-hdr { display: flex; align-items: center; gap: 12px; border-bottom: 2.5px solid #0f172a; padding-bottom: 8px; margin-bottom: 10px; }
    h1.main { text-align: center; margin: 4px 0 2px; font-size: 18px; letter-spacing: 0.6px; }
    .sub { text-align: center; font-size: 10.5px; color: #475569; margin-bottom: 12px; }
    .sec-h { font-size: 12px; font-weight: 800; color: #0f172a; border-bottom: 1.5px solid #e37209; padding-bottom: 2px; margin: 12px 0 6px; }
    table.swot { width: 100%; border-collapse: collapse; margin-bottom: 10px; font-size: 10.5px; }
    table.swot th { padding: 6px 8px; color: #fff; font-size: 11px; text-align: left; border: 1px solid #334155; }
    table.swot td { padding: 6px 8px; border: 1px solid #94a3b8; vertical-align: top; width: 50%; }
    table.swot ul { margin: 0; padding-left: 16px; }
    table.swot li { margin-bottom: 4px; }
    table.act { width: 100%; border-collapse: collapse; font-size: 10.5px; }
    table.act th, table.act td { border: 1px solid #334155; padding: 5px 8px; }
    table.act th { background: #e2e8f0; text-align: left; }
    .sig-row { margin-top: 28px; display: flex; justify-content: space-between; font-size: 10.5px; font-weight: 700; }
    .sig-box { width: 30%; border-top: 1px solid #0f172a; padding-top: 4px; text-align: center; }
    @page { size: A4 portrait; margin: 8mm; }
    @media print { body { background: #fff; } .toolbar { display: none !important; } .page { margin: 0; box-shadow: none; width: 100%; padding: 3mm; } }
</style>
</head>
<body>
<div class="toolbar">
    <strong><?php echo htmlspecialchars($doc_no); ?> — Live AI SWOT Analysis (Auto-Generated from ERP Data)</strong>
    <div>
        <button type="button" onclick="window.location.reload()">&#128260; Re-Analyze Live Data</button>
        <button type="button" style="background:#0284c7;margin-left:6px;" onclick="window.print()">&#128424; Print A4</button>
        <button type="button" style="background:#475569;margin-left:6px;" onclick="window.close()">Close</button>
    </div>
</div>
<div class="page">
    <div class="top-hdr">
        <?php if ($comp_logo !== ''): ?><img src="<?php echo htmlspecialchars($comp_logo); ?>" alt="Logo" style="max-height:48px;max-width:84px;object-fit:contain;" onerror="this.style.display='none'"><?php endif; ?>
        <div style="flex:1;">
            <div style="font-size:14px;font-weight:900;"><?php echo htmlspecialchars($comp_name); ?></div>
            <?php if ($comp_addr !== ''): ?><div style="font-size:9.5px;color:#475569;"><?php echo htmlspecialchars($comp_addr); ?></div><?php endif; ?>
        </div>
        <div style="text-align:right;font-size:9.5px;line-height:1.4;">
            <strong>Doc No.:</strong> <?php echo htmlspecialchars($doc_no); ?><br>
            <strong>Rev. No.:</strong> <?php echo htmlspecialchars($rev_no); ?><br>
            <strong>Generated:</strong> <?php echo date('d-m-Y h:i A'); ?>
        </div>
    </div>

    <h1 class="main">SWOT ANALYSIS (AI LIVE DIAGNOSTIC)</h1>
    <div class="sub">ISO 9001:2015 Clause 4.1 &bull; Automatically analyzed from live ERP Production, QC, Store, Maintenance, HR &amp; ISO data</div>

    <div class="sec-h">1. Purpose &amp; Scope</div>
    <div>To identify internal strengths/weaknesses and external opportunities/threats affecting the Wire Rope &amp; Strand Quality Management System using real-time ERP metrics — highlighting exact gaps requiring management improvement.</div>

    <div class="sec-h">2. Live SWOT Matrix</div>
    <table class="swot">
        <tr>
            <th style="background:#15803d;">✅ STRENGTHS (What Is Working Well)</th>
            <th style="background:#b91c1c;">⚠ WEAKNESSES (Internal Gaps Found by AI)</th>
        </tr>
        <tr>
            <td><ul><?php foreach (($sw['strengths'] ?? array()) as $s): ?><li><?php echo $s; ?></li><?php endforeach; ?></ul></td>
            <td><ul><?php foreach (($sw['weaknesses'] ?? array()) as $w): ?><li><?php echo $w; ?></li><?php endforeach; ?></ul></td>
        </tr>
    </table>

    <table class="swot">
        <tr>
            <th style="background:#0369a1;">🚀 OPPORTUNITIES (Growth &amp; Efficiency)</th>
            <th style="background:#b45309;">🛡 THREATS (External / Operational Risks)</th>
        </tr>
        <tr>
            <td><ul><?php foreach (($sw['opportunities'] ?? array()) as $o): ?><li><?php echo $o; ?></li><?php endforeach; ?></ul></td>
            <td><ul><?php foreach (($sw['threats'] ?? array()) as $t): ?><li><?php echo $t; ?></li><?php endforeach; ?></ul></td>
        </tr>
    </table>

    <div class="sec-h">3. AI Recommended Improvement Action Plan</div>
    <table class="act">
        <thead><tr><th style="width:32%;">Detected Gap / Issue</th><th style="width:46%;">Recommended Action</th><th style="width:12%;">Priority</th><th style="width:10%;">Owner</th></tr></thead>
        <tbody>
        <?php foreach (($sw['actions'] ?? array()) as $a): ?>
            <tr>
                <td><strong><?php echo htmlspecialchars($a['issue']); ?></strong></td>
                <td><?php echo htmlspecialchars($a['action']); ?></td>
                <td style="text-align:center;font-weight:800;color:<?php echo $a['priority']==='High'?'#dc2626':'#d97706'; ?>;"><?php echo htmlspecialchars($a['priority']); ?></td>
                <td><?php echo htmlspecialchars($a['owner']); ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <div class="sec-h">4. Review</div>
    <div>This SWOT Analysis is auto-refreshed from live ERP records and shall be reviewed during every Management Review Meeting (MRM) or whenever significant operational changes occur.</div>

    <div class="sig-row">
        <div class="sig-box">Prepared By<br>(QMS Coordinator)</div>
        <div class="sig-box">Reviewed By<br>(Plant / Operations Head)</div>
        <div class="sig-box">Approved By<br>(MD / Director)</div>
    </div>
</div>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
