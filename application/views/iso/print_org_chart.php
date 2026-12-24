<?php
$comp = isset($company) && is_array($company) ? $company : array();
$comp_name = strtoupper(trim((string)($comp['full_name'] ?? ($comp['name'] ?? 'METALCORE INDUSTRIES'))));
$comp_logo = !empty($comp['logo_url']) ? $comp['logo_url'] : '';
$doc_no = !empty($doc['doc_no']) ? $doc['doc_no'] : 'MCI-QMS-ORG-01';
$emps = isset($employees) && is_array($employees) ? $employees : array();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars($doc_no . ' — Organization Chart'); ?></title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; background: #cbd5e1; font-family: 'Segoe UI', Arial, sans-serif; color: #0f172a; font-size: 11px; }
    .toolbar { background: #0f172a; color: #fff; padding: 8px 16px; display: flex; justify-content: space-between; align-items: center; }
    .toolbar button { background: #e37209; color: #fff; border: none; border-radius: 5px; padding: 5px 12px; font-weight: 700; cursor: pointer; }
    .page { width: 210mm; min-height: 297mm; margin: 12px auto; background: #fff; padding: 12mm; box-shadow: 0 4px 18px rgba(0,0,0,0.22); }
    .top-hdr { display: flex; align-items: center; gap: 12px; border-bottom: 2.5px solid #0f172a; padding-bottom: 8px; margin-bottom: 12px; }
    .org-tree { border: 1px solid #cbd5e1; border-radius: 8px; padding: 14px; background: #f8fafc; margin-bottom: 14px; text-align: center; }
    .org-top { display: inline-block; background: #0f172a; color: #fff; padding: 8px 22px; border-radius: 6px; font-weight: 800; font-size: 12.5px; margin-bottom: 10px; }
    .org-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; margin-top: 8px; }
    .org-node { border: 1px solid #94a3b8; border-top: 3px solid #e37209; background: #fff; border-radius: 5px; padding: 7px; font-size: 10px; }
    table.tbl { width: 100%; border-collapse: collapse; font-size: 10.5px; }
    table.tbl th, table.tbl td { border: 1px solid #334155; padding: 5px 8px; }
    table.tbl th { background: #e2e8f0; text-align: left; }
    @page { size: A4 portrait; margin: 8mm; }
    @media print { body { background: #fff; } .toolbar { display: none !important; } .page { margin: 0; box-shadow: none; width: 100%; padding: 3mm; } }
</style>
</head>
<body>
<div class="toolbar">
    <strong><?php echo htmlspecialchars($doc_no); ?> — Organization Chart (Live from Employee Master)</strong>
    <div><button type="button" onclick="window.print()">&#128424; Print A4</button><button type="button" style="background:#475569;margin-left:6px;" onclick="window.close()">Close</button></div>
</div>
<div class="page">
    <div class="top-hdr">
        <?php if ($comp_logo !== ''): ?><img src="<?php echo htmlspecialchars($comp_logo); ?>" alt="Logo" style="max-height:46px;max-width:80px;object-fit:contain;" onerror="this.style.display='none'"><?php endif; ?>
        <div style="flex:1;"><div style="font-size:15px;font-weight:900;"><?php echo htmlspecialchars($comp_name); ?></div><div style="font-size:10px;color:#475569;">ORGANIZATION CHART &amp; ROLES (ISO 9001:2015 Clause 5.3)</div></div>
        <div style="text-align:right;font-size:9.5px;"><strong>Doc No.:</strong> <?php echo htmlspecialchars($doc_no); ?><br><strong>Date:</strong> <?php echo date('d-m-Y'); ?></div>
    </div>
    <div class="org-tree">
        <div class="org-top">MD / DIRECTOR / TOP MANAGEMENT</div>
        <div class="org-grid">
            <?php foreach (array_slice($emps, 0, 12) as $em): ?>
            <div class="org-node">
                <strong><?php echo htmlspecialchars($em['full_name']); ?></strong><br>
                <span style="color:#0284c7;font-weight:700;"><?php echo htmlspecialchars($em['role'] ?: 'Staff'); ?></span>
                <?php if (!empty($em['dept'])): ?><br><small style="color:#64748b;"><?php echo htmlspecialchars($em['dept']); ?></small><?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <h3 style="margin:8px 0 6px;font-size:12.5px;border-bottom:1.5px solid #e37209;padding-bottom:2px;">Roles &amp; Responsibilities Matrix</h3>
    <table class="tbl">
        <thead><tr><th style="width:28%;">Position / Role</th><th>Key Responsibility</th></tr></thead>
        <tbody>
            <tr><td><strong>MD / Director</strong></td><td>Business management, policy approval, MRM review &amp; resource allocation</td></tr>
            <tr><td><strong>Sales / Dispatch Manager</strong></td><td>Customer order schedule, PO coordination, packing &amp; on-time dispatch</td></tr>
            <tr><td><strong>Production / QMS Manager</strong></td><td>Production planning, machine allocation, OEE monitoring &amp; QMS compliance</td></tr>
            <tr><td><strong>Quality Inspector (QC)</strong></td><td>Incoming RM QC, in-process checks, final spool testing, TC &amp; PDIR release</td></tr>
            <tr><td><strong>Store In-Charge</strong></td><td>RM receipt, FIFO stock control, wire issue &amp; gate register</td></tr>
            <tr><td><strong>Operators &amp; Maintenance</strong></td><td>Safe machine operation, daily check sheets, PM &amp; breakdown repair</td></tr>
        </tbody>
    </table>
</div>
</body>
</html>
