<?php
$comp = isset($company) && is_array($company) ? $company : [];
$com_name = !empty($comp['full_name']) ? $comp['full_name'] : 'MetalCore Industries';
$com_addr = !empty($comp['full_address']) ? $comp['full_address'] : '';
$com_gst  = !empty($comp['gstno']) ? $comp['gstno'] : '';
$com_mob  = !empty($comp['mob1']) ? $comp['mob1'] : '';
$com_mail = !empty($comp['email']) ? $comp['email'] : '';
$logo_rel = !empty($comp['logo']) ? trim((string)$comp['logo']) : '';
$logo_url = ($logo_rel !== '' && file_exists(FCPATH . $logo_rel)) ? (base_url() . $logo_rel) : '';

$title       = !empty($report_title) ? $report_title : 'HR Report';
$period      = !empty($period_label) ? $period_label : date('F Y');
$filterText  = !empty($filter_summary) ? $filter_summary : '';
$orientation = (!empty($orientation) && $orientation === 'portrait') ? 'portrait' : 'landscape';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?= htmlspecialchars($title . ' — ' . $period) ?></title>
<style id="dynamic-page-style">
    @page {
        size: A4 <?= $orientation ?>;
        margin: 8mm;
    }
</style>
<style>
    * { box-sizing: border-box; }
    html, body {
        margin: 0;
        padding: 0;
        background: #e5e7eb;
        color: #111827;
        font-family: Arial, Helvetica, sans-serif;
        font-size: 10.5px;
        line-height: 1.35;
    }

    /* Sticky Print Control Bar */
    .print-toolbar {
        background: #1f2937;
        color: #f9fafb;
        padding: 10px 18px;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        position: sticky;
        top: 0;
        z-index: 999;
        box-shadow: 0 2px 10px rgba(0,0,0,0.2);
    }
    .print-toolbar .tb-left {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }
    .print-toolbar .tb-title {
        font-size: 13.5px;
        font-weight: 800;
        color: #fff;
    }
    .print-toolbar .tb-pill {
        background: rgba(227, 114, 9, 0.22);
        border: 1px solid rgba(227, 114, 9, 0.55);
        color: #fdba74;
        padding: 2px 9px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
    }
    .print-toolbar .tb-controls {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }
    .print-toolbar label {
        font-size: 11px;
        color: #cbd5e1;
        font-weight: 700;
    }
    .print-toolbar select,
    .print-toolbar button {
        padding: 6px 12px;
        border-radius: 6px;
        border: 1px solid #4b5563;
        background: #374151;
        color: #fff;
        font-size: 12px;
        font-weight: 700;
        cursor: pointer;
    }
    .print-toolbar button.btn-print-go {
        background: #e37209;
        border-color: #e37209;
    }
    .print-toolbar button.btn-print-go:hover { filter: brightness(1.08); }
    .print-toolbar button:hover { border-color: #9ca3af; }

    /* Print Sheet Canvas */
    .print-sheet {
        width: <?= $orientation === 'portrait' ? '210mm' : '297mm' ?>;
        min-height: <?= $orientation === 'portrait' ? '297mm' : '200mm' ?>;
        margin: 14px auto;
        padding: 9mm 10mm;
        background: #ffffff;
        color: #111827;
        box-shadow: 0 4px 20px rgba(0,0,0,0.14);
    }
    .print-sheet.portrait  { width: 210mm; min-height: 297mm; }
    .print-sheet.landscape { width: 297mm; min-height: 200mm; }

    /* Company Letterhead */
    .letterhead {
        width: 100%;
        border-collapse: collapse;
        border-bottom: 2px solid #111827;
        margin-bottom: 10px;
    }
    .letterhead td {
        border: none !important;
        padding: 0 0 8px 0 !important;
        vertical-align: middle;
        background: transparent !important;
    }
    .lh-name {
        font-size: 16px;
        font-weight: 900;
        text-transform: uppercase;
        color: #111827;
        letter-spacing: 0.3px;
    }
    .lh-meta {
        font-size: 10px;
        color: #374151;
        margin-top: 2px;
    }
    .lh-doc-box {
        display: inline-block;
        border: 1.8px solid #111827;
        padding: 5px 12px;
        background: #ffffff;
        color: #111827;
        text-align: right;
    }
    .lh-doc-title {
        font-size: 12px;
        font-weight: 900;
        text-transform: uppercase;
    }
    .lh-doc-sub {
        font-size: 10px;
        font-weight: 700;
        margin-top: 2px;
        color: #374151;
    }
    .meta-strip {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        gap: 8px;
        font-size: 10px;
        color: #374151;
        margin-bottom: 8px;
        padding: 4px 8px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
    }

    /* Normalize All Embedded Sub-Report Content for Ink-Saving Print */
    .report-body {
        font-size: var(--print-font-size, 10px);
        color: #111827 !important;
    }
    .report-body button,
    .report-body .no-print {
        display: none !important;
    }
    .report-body h2,
    .report-body h3,
    .report-body h4,
    .report-body h5,
    .report-body p {
        color: #111827 !important;
        margin: 3px 0;
    }
    .report-body .hr-punch-tbl-wrap,
    .report-body .table-responsive {
        overflow: visible !important;
        border: none !important;
    }
    .report-body table {
        width: 100% !important;
        border-collapse: collapse !important;
        font-size: var(--print-font-size, 10px) !important;
        color: #111827 !important;
        background: #ffffff !important;
        margin-bottom: 8px !important;
    }
    /* Ink-saving White Table Headers & Totals */
    .report-body th {
        background: #ffffff !important;
        color: #111827 !important;
        border: 1px solid #111827 !important;
        border-bottom: 1.8px solid #111827 !important;
        padding: 4px 3px !important;
        font-weight: 800 !important;
        text-align: center;
        vertical-align: middle;
    }
    .report-body td {
        border: 1px solid #111827 !important;
        padding: 3.5px 4px !important;
        color: #111827 !important;
        background: #ffffff !important;
        vertical-align: middle;
    }
    .report-body tfoot td,
    .report-body tfoot th {
        background: #ffffff !important;
        font-weight: 800 !important;
        border-top: 1.8px solid #111827 !important;
    }
    .report-body thead { display: table-header-group; }
    .report-body tfoot { display: table-row-group; }
    .report-body tr { page-break-inside: avoid; break-inside: avoid; }
    .report-body .text-left { text-align: left !important; }
    .report-body .text-right { text-align: right !important; }
    .report-body .hr-sub-txt { font-size: 9px; color: #4b5563 !important; display: block; }
    .report-body .hr-pill {
        display: inline-block;
        padding: 1px 5px;
        border-radius: 3px;
        border: 1px solid #111827 !important;
        background: #ffffff !important;
        color: #111827 !important;
        font-weight: 700;
        font-size: 9px;
    }

    /* Subtle attendance highlights on screen; crisp text on print */
    .report-body td.att-P { font-weight: 800; color: #14532d !important; background: #f0fdf4 !important; }
    .report-body td.att-A,
    .report-body td.att-L { font-weight: 800; color: #991b1b !important; background: #fef2f2 !important; }
    .report-body td.att-HA,
    .report-body td.att-H { font-weight: 800; color: #92400e !important; background: #fffbeb !important; }
    .report-body td.att-R,
    .report-body td.att-S,
    .report-body td.att-T { font-weight: 800; color: #1e3a8a !important; background: #eff6ff !important; }
    .report-body td.att-wrong { font-weight: 800; color: #b91c1c !important; background: #fee2e2 !important; }

    .sig-footer {
        width: 100%;
        border-collapse: collapse;
        margin-top: 18px;
    }
    .sig-footer td {
        width: 33.33%;
        border: 1px solid #9ca3af;
        padding: 26px 8px 5px;
        text-align: center;
        font-size: 10px;
        font-weight: 700;
        color: #374151;
    }

    @media print {
        html, body { background: #ffffff !important; }
        .print-toolbar { display: none !important; }
        .print-sheet {
            width: 100% !important;
            min-height: auto !important;
            margin: 0 !important;
            padding: 0 !important;
            box-shadow: none !important;
        }
        /* Ink-saving pure white cells on paper */
        .report-body td.att-P,
        .report-body td.att-A,
        .report-body td.att-L,
        .report-body td.att-HA,
        .report-body td.att-H,
        .report-body td.att-R,
        .report-body td.att-S,
        .report-body td.att-T,
        .report-body td.att-wrong {
            background: #ffffff !important;
            color: #111827 !important;
        }
    }
</style>
</head>
<body>

<div class="print-toolbar">
    <div class="tb-left">
        <span class="tb-title">🖨 <?= htmlspecialchars($title) ?></span>
        <span class="tb-pill"><?= htmlspecialchars($period) ?></span>
    </div>
    <div class="tb-controls">
        <label for="orientSel">Page:</label>
        <select id="orientSel" onchange="changePrintOrientation(this.value)">
            <option value="landscape" <?= $orientation === 'landscape' ? 'selected' : '' ?>>A4 Landscape</option>
            <option value="portrait" <?= $orientation === 'portrait' ? 'selected' : '' ?>>A4 Portrait</option>
        </select>

        <label for="fontSel">Text:</label>
        <select id="fontSel" onchange="changePrintFont(this.value)">
            <option value="8.5px">Compact (8.5px)</option>
            <option value="10px" selected>Standard (10px)</option>
            <option value="11.5px">Large (11.5px)</option>
        </select>

        <button type="button" class="btn-print-go" onclick="window.print()">🖨 Print Now</button>
        <button type="button" onclick="window.close()">✕ Close</button>
    </div>
</div>

<div class="print-sheet <?= $orientation ?>" id="printSheet">
    <table class="letterhead">
        <tr>
            <?php if ($logo_url !== ''): ?>
            <td style="width:68px; padding-right:10px !important;">
                <img src="<?= htmlspecialchars($logo_url) ?>" alt="Logo" style="max-width:62px; max-height:52px; object-fit:contain;">
            </td>
            <?php endif; ?>
            <td>
                <div class="lh-name"><?= htmlspecialchars($com_name) ?></div>
                <?php if ($com_addr !== ''): ?>
                    <div class="lh-meta"><?= htmlspecialchars($com_addr) ?></div>
                <?php endif; ?>
                <div class="lh-meta">
                    <?php
                    $parts = [];
                    if ($com_gst !== '')  $parts[] = 'GSTIN: ' . $com_gst;
                    if ($com_mob !== '')  $parts[] = 'Ph: ' . $com_mob;
                    if ($com_mail !== '') $parts[] = 'Email: ' . $com_mail;
                    echo htmlspecialchars(implode('  |  ', $parts));
                    ?>
                </div>
            </td>
            <td style="text-align:right; width:240px;">
                <div class="lh-doc-box">
                    <div class="lh-doc-title"><?= htmlspecialchars($title) ?></div>
                    <div class="lh-doc-sub">Period: <?= htmlspecialchars($period) ?></div>
                </div>
            </td>
        </tr>
    </table>

    <div class="meta-strip">
        <div><strong>Print Date:</strong> <?= date('d-m-Y h:i A') ?></div>
        <?php if ($filterText !== ''): ?>
            <div><strong>Filters:</strong> <?= htmlspecialchars($filterText) ?></div>
        <?php endif; ?>
    </div>

    <div class="report-body" id="reportBody">
        <?= $report_html ?>
    </div>

    <table class="sig-footer">
        <tr>
            <td>Prepared By (HR)</td>
            <td>Checked By (Accounts)</td>
            <td>Authorized Signatory</td>
        </tr>
    </table>
</div>

<script>
function changePrintOrientation(val) {
    const sheet = document.getElementById('printSheet');
    const styleEl = document.getElementById('dynamic-page-style');
    sheet.classList.remove('landscape', 'portrait');
    sheet.classList.add(val);
    styleEl.textContent = '@page { size: A4 ' + val + '; margin: 8mm; }';
}
function changePrintFont(val) {
    document.getElementById('reportBody').style.setProperty('--print-font-size', val);
}
</script>
</body>
</html>
