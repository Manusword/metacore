<?php
$inv  = !empty($res2[0]) ? $res2[0] : array();
$c    = !empty($cust[0]) ? $cust[0] : array();
$rows = (isset($res3) && is_array($res3)) ? $res3 : array();

// Always read active company strictly from company table (never company_profile)
if (!empty($company) && is_array($company)) {
    $comp = $company;
} else {
    $prof = $this->Company->profile();
    $comp = !empty($prof[0]) ? $prof[0] : array();
}

// Helper: safely split "Rajasthan (08)" or plain "Rajasthan" + fallback GSTIN 1st 2 digits
if (!function_exists('dp_parse_state')) {
    function dp_parse_state($state_raw, $gst_no = '') {
        $s = trim((string)$state_raw);
        $name = $s;
        $code = '';
        if (strpos($s, '(') !== false) {
            $p1 = explode('(', $s, 2);
            $name = trim($p1[0]);
            $p2 = explode(')', $p1[1], 2);
            $code = trim($p2[0]);
        }
        if ($code === '' && strlen(trim((string)$gst_no)) >= 2 && ctype_digit(substr(trim((string)$gst_no), 0, 2))) {
            $code = substr(trim((string)$gst_no), 0, 2);
        }
        return array('name' => $name, 'code' => $code);
    }
}

if (!function_exists('dp_amount_words')) {
    function dp_amount_words($ci, $val) {
        $v = round(floatval($val), 2);
        if ($v <= 0) return 'Zero Only';
        $rupees = (int)floor($v);
        $paise  = (int)round(($v - $rupees) * 100);
        $w = trim((string)$ci->Mymodel->convert_number_to_words($rupees));
        $out = 'Rupees ' . ucwords($w);
        if ($paise > 0) {
            $pw = trim((string)$ci->Mymodel->convert_number_to_words($paise));
            $out .= ' and ' . ucwords($pw) . ' Paise';
        }
        return $out . ' Only';
    }
}

// Copy selection: ?page_no=1 -> All 4 copies (default); ?copy=1/2/3/4 or ?copy=spools -> single copy / spool sheet only
$pages_to_print = array(1, 2, 3, 4);
$active_copy_mode = 'all';
$spools_only_mode = false;
if (isset($_REQUEST['copy']) && $_REQUEST['copy'] === 'spools') {
    $pages_to_print = array();
    $active_copy_mode = 'spools';
    $spools_only_mode = true;
} elseif (isset($_REQUEST['copy']) && in_array(intval($_REQUEST['copy']), array(1, 2, 3, 4), true)) {
    $pages_to_print = array(intval($_REQUEST['copy']));
    $active_copy_mode = (string)intval($_REQUEST['copy']);
} elseif (isset($_REQUEST['page_no']) && intval($_REQUEST['page_no']) > 1 && intval($_REQUEST['page_no']) <= 4) {
    $pages_to_print = array(intval($_REQUEST['page_no']));
    $active_copy_mode = (string)intval($_REQUEST['page_no']);
}

// Fetch all QC Spool / Coil details dispatched on this invoice (ascending natural order)
$cur_dispatch_id = intval(isset($inv['dispatch_id']) ? $inv['dispatch_id'] : 0);
$all_spool_ids = array();
foreach ($rows as $r_sp) {
    if (!empty($r_sp['spool_ids'])) {
        foreach (explode(',', (string)$r_sp['spool_ids']) as $spid_raw) {
            $spid_i = intval(trim($spid_raw));
            if ($spid_i > 0) $all_spool_ids[$spid_i] = $spid_i;
        }
    }
}
$dispatched_spools = array();
if ($cur_dispatch_id > 0 || !empty($all_spool_ids)) {
    $cond_parts = array();
    if ($cur_dispatch_id > 0) $cond_parts[] = "T.dispatch_id = " . $cur_dispatch_id;
    if (!empty($all_spool_ids)) $cond_parts[] = "T.id IN (" . implode(',', $all_spool_ids) . ")";
    $dispatched_spools = $this->db->query("
        SELECT T.*, L.qc_batch_no, L.entry_date AS qc_date, L.construction, L.material_type, L.finish_size AS nom_size,
               L.product_id, L.product_grade,
               COALESCE(P.name, CONCAT(L.finish_size, ' mm ', L.construction)) AS product_name,
               COALESCE(G.name, '') AS grade_name,
               COALESCE(M.name, '') AS mc_name
        FROM qc_test1 T
        INNER JOIN qc_log_test L ON L.id = T.qc_log_test_id
        LEFT JOIN product P ON P.product_id = L.product_id
        LEFT JOIN product_grade G ON G.id = L.product_grade
        LEFT JOIN machine_list M ON M.mc_id = L.mc_no
        WHERE (" . implode(' OR ', $cond_parts) . ")
    ")->result_array();

    // Natural ascending sort by Product Name, then Spool No. (2 < 12 < 24 < 58, SP-01 < SP-02)
    usort($dispatched_spools, function($a, $b) {
        $pc = strcasecmp((string)$a['product_name'], (string)$b['product_name']);
        if ($pc !== 0) return $pc;
        $sc = strnatcasecmp((string)$a['coil_no'], (string)$b['coil_no']);
        return ($sc !== 0) ? $sc : (intval($a['id']) - intval($b['id']));
    });
}
$has_spool_sheet = !empty($dispatched_spools);

$copy_labels = array(
    1 => 'ORIGINAL FOR RECIPIENT',
    2 => 'DUPLICATE FOR TRANSPORTER',
    3 => 'TRIPLICATE FOR SUPPLIER',
    4 => 'EXTRA COPY'
);

// Invoice display number
$inv_no_disp = !empty($inv['dispatch_id']) ? $this->Dispatchmodel->get_next_bill_no_display($inv['dispatch_id']) : (isset($inv['dispatch_no']) ? $inv['dispatch_no'] : '');
if (trim((string)$inv_no_disp) === '') {
    $inv_no_disp = isset($inv['dispatch_no']) ? $inv['dispatch_no'] : '';
}
$inv_date_disp = (!empty($inv['entry_date']) && $inv['entry_date'] !== '0000-00-00') ? $this->Base->change_date_dmy($inv['entry_date']) : '';
$bill_title = !empty($inv['type_of_bill']) ? strtoupper(trim($inv['type_of_bill'])) : 'TAX INVOICE';
$is_cancelled = (!empty($inv['is_it_cancel']) && intval($inv['is_it_cancel']) === 1);
$is_returned  = (!empty($inv['is_it_cancel']) && intval($inv['is_it_cancel']) === 2);

// Collect unique PO numbers + dates from items
$po_list = array();
$has_gross_wt = false;
$has_batch_no = false;
foreach ($rows as $r_chk) {
    if (!empty($r_chk['customer_po'])) {
        $po_str = trim($r_chk['customer_po']);
        if (!empty($r_chk['customer_po_date']) && $r_chk['customer_po_date'] !== '0000-00-00') {
            $po_str .= ' (' . $this->Base->change_date_dmy($r_chk['customer_po_date']) . ')';
        }
        if (!in_array($po_str, $po_list, true)) $po_list[] = $po_str;
    }
    if (!empty($r_chk['gross_weight']) && floatval($r_chk['gross_weight']) > 0) $has_gross_wt = true;
    if (!empty($r_chk['spool_batch_no']) && trim($r_chk['spool_batch_no']) !== '') $has_batch_no = true;
}
$po_display = !empty($po_list) ? implode(', ', $po_list) : '-';

// Billed To & Shipped To state/GST
$bill_gst   = isset($c['gst_no']) ? trim($c['gst_no']) : '';
$bill_st    = dp_parse_state(isset($c['state']) ? $c['state'] : '', $bill_gst);

$ship_name  = (!empty($c['bill_name']) && strlen(trim($c['bill_name'])) > 2) ? $c['bill_name'] : (isset($c['name']) ? $c['name'] : '');
$ship_addr  = (!empty($c['bill_address']) && strlen(trim($c['bill_address'])) > 2) ? $c['bill_address'] : (isset($c['address']) ? $c['address'] : '');
$ship_city  = (!empty($c['bill_city']) && strlen(trim($c['bill_city'])) > 2) ? $c['bill_city'] : (isset($c['city']) ? $c['city'] : '');
$ship_gst   = (!empty($c['gst_no2']) && strlen(trim($c['gst_no2'])) > 2) ? trim($c['gst_no2']) : $bill_gst;
$ship_st    = (!empty($c['bill_state']) && strlen(trim($c['bill_state'])) > 2) ? dp_parse_state($c['bill_state'], $ship_gst) : $bill_st;

// Financial figures
$sub_before_dis = isset($inv['total_before_dis']) && floatval($inv['total_before_dis']) > 0 ? floatval($inv['total_before_dis']) : floatval(isset($inv['total']) ? $inv['total'] : 0);
$disc_per   = floatval(isset($inv['other_discount_per']) ? $inv['other_discount_per'] : 0);
$disc_val   = floatval(isset($inv['discount']) ? $inv['discount'] : 0);
$tod_val    = floatval(isset($inv['tod_cost_val']) ? $inv['tod_cost_val'] : 0);
$amort_val  = floatval(isset($inv['amortisation_cost_val']) ? $inv['amortisation_cost_val'] : 0);
$ffc_amt    = floatval(isset($inv['ffc_amt']) ? $inv['ffc_amt'] : 0);
$lab_amt    = floatval(isset($inv['laber_charge']) ? $inv['laber_charge'] : 0);
$taxable    = floatval(isset($inv['total']) ? $inv['total'] : 0);
$cgst_per   = floatval(isset($inv['cgst_per']) ? $inv['cgst_per'] : 0);
$cgst_val   = floatval(isset($inv['cgst_val']) ? $inv['cgst_val'] : 0);
$sgst_per   = floatval(isset($inv['sgst_per']) ? $inv['sgst_per'] : 0);
$sgst_val   = floatval(isset($inv['sgst_val']) ? $inv['sgst_val'] : 0);
$igst_per   = floatval(isset($inv['igst_per']) ? $inv['igst_per'] : 0);
$igst_val   = floatval(isset($inv['igst_val']) ? $inv['igst_val'] : 0);
$roundoff   = floatval(isset($inv['roundoff']) ? $inv['roundoff'] : 0);
$tcs_per    = floatval(isset($inv['tds_per']) ? $inv['tds_per'] : 0);
$tcs_val    = floatval(isset($inv['tds_val']) ? $inv['tds_val'] : 0);
$grand_val  = (isset($inv['grandtotal2']) && floatval($inv['grandtotal2']) > 0) ? floatval($inv['grandtotal2']) : floatval(isset($inv['grandtotal']) ? $inv['grandtotal'] : 0);

$lr_date_disp = (!empty($inv['lr_date']) && $inv['lr_date'] !== '0000-00-00') ? $this->Base->change_date_dmy($inv['lr_date']) : '';
$base_print_url = base_url() . 'index.php/Welcome/print_dispatch/' . intval(isset($inv['dispatch_id']) ? $inv['dispatch_id'] : 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title><?php echo htmlspecialchars($bill_title . ' #' . $inv_no_disp); ?></title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0; padding: 0;
            font-family: 'Segoe UI', Arial, Helvetica, sans-serif;
            font-size: 11px; color: #0f172a; background: #e2e8f0;
            -webkit-print-color-adjust: exact; print-color-adjust: exact;
        }

        /* Screen Print Controls Toolbar */
        .print-toolbar {
            position: sticky; top: 0; z-index: 100;
            background: #0f172a; color: #f8fafc;
            padding: 10px 18px; display: flex; flex-wrap: wrap;
            align-items: center; justify-content: space-between; gap: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.25);
        }
        .pt-group { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; }
        .pt-btn {
            display: inline-block; padding: 6px 12px; border-radius: 5px; font-size: 12px; font-weight: 600;
            text-decoration: none; cursor: pointer; border: 1px solid #334155; background: #1e293b; color: #e2e8f0;
        }
        .pt-btn:hover { border-color: #e37209; color: #ffffff; }
        .pt-btn.active { background: #e37209; border-color: #e37209; color: #ffffff; }
        .pt-btn.print-now { background: #16a34a; border-color: #16a34a; color: #ffffff; padding: 7px 18px; }
        .pt-btn.print-now:hover { background: #15803d; }

        /* A4 Invoice Sheet */
        .inv-sheet {
            width: 210mm; min-height: 282mm; margin: 14px auto; background: #ffffff;
            padding: 9mm 10mm; box-shadow: 0 8px 28px rgba(15,23,42,0.18); position: relative;
        }
        .inv-watermark {
            position: absolute; top: 44%; left: 50%; transform: translate(-50%, -50%) rotate(-32deg);
            font-size: 72px; font-weight: 900; color: rgba(220,38,38,0.16); border: 6px solid rgba(220,38,38,0.2);
            padding: 8px 26px; border-radius: 10px; pointer-events: none; letter-spacing: 6px; z-index: 5;
        }

        .inv-top-bar {
            display: flex; align-items: center; justify-content: space-between;
            margin-bottom: 5px;
        }
        .inv-top-title { font-size: 16px; font-weight: 800; letter-spacing: 0.8px; color: #0f172a; }
        .inv-copy-tag {
            font-size: 10px; font-weight: 700; padding: 3px 9px; border: 1px solid #0f172a;
            border-radius: 3px; letter-spacing: 0.5px; background: #f8fafc;
        }

        .inv-box { border: 1.4px solid #0f172a; width: 100%; }
        .inv-header {
            display: flex; align-items: center; padding: 8px 12px; border-bottom: 1.2px solid #0f172a;
            gap: 14px;
        }
        .inv-logo { width: 120px; text-align: center; flex-shrink: 0; }
        .inv-logo img { max-height: 70px; max-width: 118px; object-fit: contain; }
        .inv-comp { flex: 1; text-align: center; }
        .inv-comp-name { font-size: 20px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px; color: #0f172a; line-height: 1.15; }
        .inv-comp-addr { font-size: 10.5px; color: #334155; margin-top: 3px; line-height: 1.35; }
        .inv-comp-meta {
            display: inline-block; margin-top: 5px; padding: 3px 10px; border-radius: 3px;
            background: #ffffff; border: 1px solid #0f172a; font-size: 10.5px; font-weight: 700; color: #0f172a;
        }

        .grid-2 { display: table; width: 100%; table-layout: fixed; border-collapse: collapse; }
        .grid-2 > .col-half {
            display: table-cell; width: 50%; vertical-align: top; padding: 6px 9px;
            border-bottom: 1px solid #0f172a;
        }
        .grid-2 > .col-half:first-child { border-right: 1px solid #0f172a; }

        .kv-tbl { width: 100%; border-collapse: collapse; }
        .kv-tbl td { padding: 1.8px 2px; font-size: 10.5px; vertical-align: top; }
        .kv-tbl td.k { width: 39%; color: #475569; font-weight: 600; }
        .kv-tbl td.v { color: #0f172a; font-weight: 700; }

        .sec-bar {
            background: #ffffff; font-size: 10px; font-weight: 800; text-transform: uppercase;
            letter-spacing: 0.5px; padding: 4px 9px; border-bottom: 1px solid #0f172a; color: #0f172a;
        }
        .party-name { font-size: 12px; font-weight: 800; color: #0f172a; margin-bottom: 2px; }
        .party-line { font-size: 10.5px; color: #1e293b; line-height: 1.38; }

        /* Items Table (Ink-friendly white headers) */
        .items-tbl { width: 100%; border-collapse: collapse; }
        .items-tbl th {
            background: #ffffff; color: #0f172a; font-size: 10px; font-weight: 800;
            text-transform: uppercase; padding: 6px 5px; border-right: 1px solid #0f172a;
            border-bottom: 1.4px solid #0f172a; text-align: left;
        }
        .items-tbl th:last-child { border-right: none; }
        .items-tbl th.r, .items-tbl td.r { text-align: right; }
        .items-tbl th.c, .items-tbl td.c { text-align: center; }
        .items-tbl td {
            padding: 6px 5px; font-size: 10.8px; vertical-align: top;
            border-right: 1px solid #cbd5e1; border-bottom: 1px solid #e2e8f0;
        }
        .items-tbl td:last-child { border-right: none; }
        .items-tbl tr.spacer-row td { height: 70px; border-bottom: 1px solid #0f172a; }
        .items-tbl tr.tot-row td {
            background: #ffffff; font-weight: 800; font-size: 10.8px;
            border-top: 1.2px solid #0f172a; border-bottom: 1.2px solid #0f172a; padding: 5px;
        }

        /* Bottom Totals + Words */
        .bot-grid { display: table; width: 100%; table-layout: fixed; border-collapse: collapse; }
        .bot-left { display: table-cell; width: 57%; vertical-align: top; padding: 7px 9px; border-right: 1px solid #0f172a; border-bottom: 1px solid #0f172a; }
        .bot-right { display: table-cell; width: 43%; vertical-align: top; padding: 0; border-bottom: 1px solid #0f172a; }

        .sum-tbl { width: 100%; border-collapse: collapse; }
        .sum-tbl td { padding: 4px 8px; font-size: 10.8px; border-bottom: 1px solid #e2e8f0; }
        .sum-tbl td.r { text-align: right; font-weight: 700; font-variant-numeric: tabular-nums; }
        .sum-tbl tr.taxable-row td { background: #ffffff; font-weight: 800; border-top: 1px solid #0f172a; border-bottom: 1px solid #0f172a; }
        .sum-tbl tr.grand-row td {
            background: #ffffff; color: #0f172a; font-size: 13px; font-weight: 800; padding: 7px 8px;
            border-top: 1.6px solid #0f172a; border-bottom: none;
        }

        .words-box {
            background: #ffffff; border: 1px solid #0f172a; border-radius: 3px;
            padding: 5px 7px; margin-bottom: 6px; font-size: 10.5px; line-height: 1.35;
        }
        .decl-txt { font-size: 9.5px; color: #475569; line-height: 1.35; margin-top: 6px; }

        /* Terms & Signatory */
        .foot-grid { display: table; width: 100%; table-layout: fixed; }
        .foot-left { display: table-cell; width: 64%; vertical-align: top; padding: 7px 9px; border-right: 1px solid #0f172a; font-size: 9.8px; line-height: 1.4; }
        .foot-right { display: table-cell; width: 36%; vertical-align: bottom; padding: 7px 9px; text-align: right; }

        .last-note { margin-top: 5px; font-size: 10px; font-weight: 700; text-align: center; color: #334155; }

        @media print {
            body { background: #ffffff !important; }
            .print-toolbar { display: none !important; }
            .inv-sheet {
                width: 100%; min-height: auto; margin: 0; padding: 5mm 6mm;
                box-shadow: none; page-break-after: always; break-after: page;
            }
            .inv-sheet:last-child { page-break-after: auto; break-after: auto; }
        }
    </style>
</head>
<body>

<!-- Screen-Only Print Toolbar -->
<div class="print-toolbar">
    <div class="pt-group">
        <strong style="font-size:13px; color:#fb923c; margin-right:6px;"><?php echo htmlspecialchars($bill_title . ' #' . $inv_no_disp); ?></strong>
        <a class="pt-btn <?php echo ($active_copy_mode === 'all') ? 'active' : ''; ?>" href="<?php echo $base_print_url; ?>?page_no=1">All 4 Copies</a>
        <a class="pt-btn <?php echo ($active_copy_mode === '1') ? 'active' : ''; ?>" href="<?php echo $base_print_url; ?>?copy=1">Original</a>
        <a class="pt-btn <?php echo ($active_copy_mode === '2') ? 'active' : ''; ?>" href="<?php echo $base_print_url; ?>?copy=2">Duplicate</a>
        <a class="pt-btn <?php echo ($active_copy_mode === '3') ? 'active' : ''; ?>" href="<?php echo $base_print_url; ?>?copy=3">Triplicate</a>
        <a class="pt-btn <?php echo ($active_copy_mode === '4') ? 'active' : ''; ?>" href="<?php echo $base_print_url; ?>?copy=4">Extra Copy</a>
        <a class="pt-btn <?php echo ($active_copy_mode === 'spools') ? 'active' : ''; ?>" href="<?php echo $base_print_url; ?>?copy=spools">Spool QC Sheet (<?php echo count($dispatched_spools); ?>)</a>
    </div>
    <div class="pt-group">
        <?php if (!$spools_only_mode && $has_spool_sheet) { ?>
        <label style="display:inline-flex; align-items:center; gap:5px; font-size:12px; color:#e2e8f0; cursor:pointer; margin-right:6px;">
            <input type="checkbox" id="chk_inc_spools" checked onchange="document.getElementById('spool_annexure_sheet').style.display = this.checked ? 'block' : 'none';" style="accent-color:#e37209;">
            Include Spool Details Sheet
        </label>
        <?php } ?>
        <button type="button" class="pt-btn print-now" onclick="window.print();">Print / Save PDF</button>
        <button type="button" class="pt-btn" onclick="window.close();">Close</button>
    </div>
</div>

<?php foreach ($pages_to_print as $pg_no) {
    $copy_lbl = isset($copy_labels[$pg_no]) ? $copy_labels[$pg_no] : '';
    $tot_pkgs = 0; $tot_net = 0.0; $tot_gross = 0.0; $tot_line_amt = 0.0;
?>
<div class="inv-sheet">
    <?php if ($is_cancelled) { ?>
        <div class="inv-watermark">CANCELLED</div>
    <?php } elseif ($is_returned) { ?>
        <div class="inv-watermark">RETURNED</div>
    <?php } ?>

    <div class="inv-top-bar">
        <span style="font-size:10px; color:#475569; font-weight:600;">GST Tax Invoice (Section 31 of CGST Act, 2017)</span>
        <span class="inv-top-title"><?php echo htmlspecialchars($bill_title); ?></span>
        <span class="inv-copy-tag"><?php echo htmlspecialchars($copy_lbl); ?></span>
    </div>

    <div class="inv-box">
        <!-- Company Header -->
        <div class="inv-header">
            <?php if (!empty($comp['logo'])) { ?>
            <div class="inv-logo">
                <img src="<?php echo base_url() . $comp['logo']; ?>" alt="Logo">
            </div>
            <?php } ?>
            <div class="inv-comp">
                <div class="inv-comp-name"><?php echo htmlspecialchars(!empty($comp['full_name']) ? $comp['full_name'] : 'MetalCore Industries'); ?></div>
                <div class="inv-comp-addr"><?php echo nl2br(htmlspecialchars(isset($comp['full_address']) ? $comp['full_address'] : '')); ?></div>
                <div class="inv-comp-addr">
                    <?php
                    $c_contacts = array();
                    if (!empty($comp['mob1'])) $c_contacts[] = 'Phone: ' . $comp['mob1'] . (!empty($comp['mob2']) ? ' / ' . $comp['mob2'] : '');
                    if (!empty($comp['email'])) $c_contacts[] = 'Email: ' . $comp['email'];
                    echo htmlspecialchars(implode('  |  ', $c_contacts));
                    ?>
                </div>
                <div class="inv-comp-meta">
                    GSTIN: <?php echo htmlspecialchars(!empty($comp['gstno']) ? $comp['gstno'] : '-'); ?>
                    <?php if (!empty($comp['udyam_no'])) echo ' &nbsp;|&nbsp; Udyam: ' . htmlspecialchars($comp['udyam_no']); ?>
                    &nbsp;|&nbsp; State: <?php echo htmlspecialchars(!empty($comp['state']) ? $comp['state'] : 'Rajasthan'); ?>
                    (Code: <?php echo htmlspecialchars(!empty($comp['state_code']) ? $comp['state_code'] : '08'); ?>)
                </div>
            </div>
        </div>

        <!-- Invoice Meta & Transport Details -->
        <div class="grid-2">
            <div class="col-half">
                <table class="kv-tbl">
                    <tr><td class="k">Invoice No.</td><td class="v" style="font-size:12px;">: <?php echo htmlspecialchars($inv_no_disp); ?></td></tr>
                    <tr><td class="k">Invoice Date</td><td class="v">: <?php echo htmlspecialchars($inv_date_disp); ?></td></tr>
                    <tr><td class="k">P.O. No. &amp; Date</td><td class="v">: <?php echo htmlspecialchars($po_display); ?></td></tr>
                    <?php if (!empty($c['vender_code'])) { ?>
                    <tr><td class="k">Vendor Code</td><td class="v">: <?php echo htmlspecialchars($c['vender_code']); ?></td></tr>
                    <?php } ?>
                    <tr><td class="k">Payment Terms</td><td class="v">: <?php echo htmlspecialchars(!empty($inv['payment_terms']) ? $inv['payment_terms'] : (!empty($c['payment_terms']) ? $c['payment_terms'] : '-')); ?></td></tr>
                    <?php if (!empty($inv['tc_no'])) { ?>
                    <tr><td class="k">TC / QC Cert. No.</td><td class="v">: <?php echo htmlspecialchars($inv['tc_no']); ?></td></tr>
                    <?php } ?>
                    <tr><td class="k">Reverse Charge</td><td class="v">: No</td></tr>
                </table>
            </div>
            <div class="col-half">
                <table class="kv-tbl">
                    <tr><td class="k">Transport Mode</td><td class="v">: <?php echo htmlspecialchars(!empty($inv['transport_mode']) ? $inv['transport_mode'] : 'Road'); ?><?php if (!empty($inv['freight_type'])) echo ' (' . htmlspecialchars($inv['freight_type']) . ')'; ?></td></tr>
                    <tr><td class="k">Transporter</td><td class="v">: <?php echo htmlspecialchars(!empty($inv['transporter_name']) ? $inv['transporter_name'] : '-'); ?></td></tr>
                    <tr><td class="k">Vehicle No.</td><td class="v">: <?php echo htmlspecialchars(!empty($inv['vehicle_no']) ? strtoupper($inv['vehicle_no']) : '-'); ?></td></tr>
                    <?php if (!empty($inv['driver_name']) || !empty($inv['driver_phone'])) { ?>
                    <tr><td class="k">Driver Details</td><td class="v">: <?php echo htmlspecialchars(trim((isset($inv['driver_name']) ? $inv['driver_name'] : '') . (!empty($inv['driver_phone']) ? ' (' . $inv['driver_phone'] . ')' : ''))); ?></td></tr>
                    <?php } ?>
                    <?php if (!empty($inv['lr_no']) || $lr_date_disp !== '') { ?>
                    <tr><td class="k">LR / GR No. &amp; Date</td><td class="v">: <?php echo htmlspecialchars(trim((isset($inv['lr_no']) ? $inv['lr_no'] : '-') . ($lr_date_disp ? ' dt. ' . $lr_date_disp : ''))); ?></td></tr>
                    <?php } ?>
                    <?php if (!empty($inv['eway_bill_no'])) { ?>
                    <tr><td class="k">E-Way Bill No.</td><td class="v">: <?php echo htmlspecialchars($inv['eway_bill_no']); ?></td></tr>
                    <?php } ?>
                    <tr><td class="k">Place of Supply</td><td class="v">: <?php echo htmlspecialchars(!empty($inv['place_of_supply']) ? $inv['place_of_supply'] : $ship_st['name']); ?></td></tr>
                </table>
            </div>
        </div>

        <!-- Billed To & Shipped To Headers -->
        <div class="grid-2">
            <div class="col-half" style="padding:0;"><div class="sec-bar" style="border-bottom:none;">Details of Receiver (Billed To)</div></div>
            <div class="col-half" style="padding:0;"><div class="sec-bar" style="border-bottom:none;">Details of Consignee (Shipped To)</div></div>
        </div>
        <div class="grid-2">
            <div class="col-half">
                <div class="party-name"><?php echo htmlspecialchars(isset($c['name']) ? $c['name'] : '-'); ?></div>
                <div class="party-line">
                    <?php echo htmlspecialchars(trim((isset($c['address']) ? $c['address'] : '') . (!empty($c['city']) ? ', ' . $c['city'] : ''), ', ')); ?>
                </div>
                <div class="party-line" style="margin-top:3px;">
                    <b>State:</b> <?php echo htmlspecialchars($bill_st['name'] ?: '-'); ?>
                    &nbsp;&nbsp;|&nbsp;&nbsp;
                    <b>State Code:</b> <?php echo htmlspecialchars($bill_st['code'] ?: '-'); ?>
                </div>
                <div class="party-line" style="margin-top:2px;">
                    <b>GSTIN:</b> <?php echo htmlspecialchars($bill_gst ?: 'Unregistered'); ?>
                    <?php if (!empty($c['telphone'])) echo ' &nbsp;|&nbsp; <b>Ph:</b> ' . htmlspecialchars($c['telphone']); ?>
                </div>
            </div>
            <div class="col-half">
                <div class="party-name"><?php echo htmlspecialchars($ship_name ?: '-'); ?></div>
                <div class="party-line">
                    <?php echo htmlspecialchars(trim($ship_addr . (!empty($ship_city) ? ', ' . $ship_city : ''), ', ')); ?>
                </div>
                <div class="party-line" style="margin-top:3px;">
                    <b>State:</b> <?php echo htmlspecialchars($ship_st['name'] ?: '-'); ?>
                    &nbsp;&nbsp;|&nbsp;&nbsp;
                    <b>State Code:</b> <?php echo htmlspecialchars($ship_st['code'] ?: '-'); ?>
                </div>
                <div class="party-line" style="margin-top:2px;">
                    <b>GSTIN:</b> <?php echo htmlspecialchars($ship_gst ?: 'Unregistered'); ?>
                </div>
            </div>
        </div>

        <!-- Wire Rope & Strand Line Items Table -->
        <table class="items-tbl">
            <thead>
                <tr>
                    <th class="c" style="width:32px;">S.No</th>
                    <th>Description of Goods (Wire Rope / Strand)</th>
                    <th class="c" style="width:62px;">HSN</th>
                    <th class="c" style="width:86px;">Reels / Packing</th>
                    <th class="r" style="width:76px;">Net Qty</th>
                    <?php if ($has_gross_wt) { ?>
                    <th class="r" style="width:68px;">Gross Wt</th>
                    <?php } ?>
                    <th class="c" style="width:42px;">UOM</th>
                    <th class="r" style="width:68px;">Rate (₹)</th>
                    <th class="r" style="width:88px;">Amount (₹)</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $sn = 1;
                $cust_id_i = intval(isset($inv['customer_id']) ? $inv['customer_id'] : 0);
                foreach ($rows as $d) {
                    $pid_i = intval($d['product_id']);
                    $cust_alias = $this->Customermodel->get_customer_product_rate_detials($cust_id_i, $pid_i);
                    if (!empty($cust_alias) && strlen(trim($cust_alias[0]['custname'])) > 0) {
                        $desc = trim($cust_alias[0]['custname']);
                    } else {
                        $desc = !empty($d['product_name']) ? trim($d['product_name']) : ('Product #' . $pid_i);
                        if (!empty($d['product_details'])) $desc .= ' (' . trim($d['product_details']) . ')';
                    }
                    $grade_txt = !empty($d['grade_name']) ? trim($d['grade_name']) : '';
                    $pack_txt  = !empty($d['packing_type']) ? trim($d['packing_type']) : 'Wooden Reel';
                    $spool_nos_txt = !empty($d['spool_nos']) ? trim($d['spool_nos']) : '';
                    $batch_txt = !empty($d['spool_batch_no']) ? trim($d['spool_batch_no']) : '';
                    $display_spools = ($spool_nos_txt !== '') ? $spool_nos_txt : $batch_txt;

                    $pkg_v = intval($d['package_no']);
                    $net_v = floatval($d['qty']);
                    $grs_v = floatval(isset($d['gross_weight']) ? $d['gross_weight'] : 0);
                    $rt_v  = floatval($d['rate']);
                    $amt_v = floatval($d['total_amt']);

                    $tot_pkgs += $pkg_v;
                    $tot_net  += $net_v;
                    $tot_gross += $grs_v;
                    $tot_line_amt += $amt_v;
                ?>
                <tr>
                    <td class="c"><?php echo $sn++; ?></td>
                    <td>
                        <div style="font-weight:700; color:#0f172a;">
                            <?php echo htmlspecialchars($desc); ?>
                            <?php if ($grade_txt !== '') echo ' &mdash; Grade: ' . htmlspecialchars($grade_txt); ?>
                        </div>
                        <?php if ($display_spools !== '' || !empty($d['customer_po'])) { ?>
                            <div style="font-size:9.5px; color:#334155; margin-top:2px;">
                                <?php if ($display_spools !== '') echo '<b>Spool / Reel Nos:</b> ' . htmlspecialchars($display_spools); ?>
                                <?php if ($display_spools !== '' && !empty($d['customer_po'])) echo ' &nbsp;|&nbsp; '; ?>
                                <?php if (!empty($d['customer_po'])) echo '<b>PO:</b> ' . htmlspecialchars($d['customer_po']); ?>
                            </div>
                        <?php } ?>
                    </td>
                    <td class="c"><?php echo htmlspecialchars(!empty($d['hsn']) ? $d['hsn'] : '7312'); ?></td>
                    <td class="c"><?php echo ($pkg_v > 0 ? $pkg_v . ' ' : '') . htmlspecialchars($pack_txt); ?></td>
                    <td class="r" style="font-weight:700;"><?php echo number_format($net_v, 2); ?></td>
                    <?php if ($has_gross_wt) { ?>
                    <td class="r"><?php echo $grs_v > 0 ? number_format($grs_v, 2) : '-'; ?></td>
                    <?php } ?>
                    <td class="c"><?php echo htmlspecialchars(!empty($d['unit_name']) ? $d['unit_name'] : 'Kgs'); ?></td>
                    <td class="r"><?php echo number_format($rt_v, 2); ?></td>
                    <td class="r" style="font-weight:700;"><?php echo number_format($amt_v, 2); ?></td>
                </tr>
                <?php } ?>

                <?php if (count($rows) < 6) { ?>
                <tr class="spacer-row">
                    <td></td>
                    <td><?php if (!empty($inv['remarks'])) echo '<div style="font-size:10px; color:#334155; margin-top:8px;"><b>Remarks:</b> ' . nl2br(htmlspecialchars($inv['remarks'])) . '</div>'; ?></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <?php if ($has_gross_wt) echo '<td></td>'; ?>
                    <td></td>
                    <td></td>
                    <td></td>
                </tr>
                <?php } ?>

                <tr class="tot-row">
                    <td colspan="3" class="r">Total</td>
                    <td class="c"><?php echo number_format($tot_pkgs); ?> Pkg(s)</td>
                    <td class="r"><?php echo number_format($tot_net, 2); ?></td>
                    <?php if ($has_gross_wt) { ?>
                    <td class="r"><?php echo number_format($tot_gross, 2); ?></td>
                    <?php } ?>
                    <td class="c">Kgs</td>
                    <td></td>
                    <td class="r">₹<?php echo number_format($tot_line_amt, 2); ?></td>
                </tr>
            </tbody>
        </table>

        <!-- Amount in Words & Tax Breakdown -->
        <div class="bot-grid">
            <div class="bot-left">
                <div class="words-box">
                    <div style="font-size:9.5px; text-transform:uppercase; color:#475569; font-weight:700;">Total Invoice Amount (In Words)</div>
                    <div style="font-weight:800; color:#0f172a; margin-top:2px;"><?php echo htmlspecialchars(dp_amount_words($this, $grand_val)); ?></div>
                </div>

                <div style="font-size:10px; line-height:1.45; color:#1e293b;">
                    <?php if ($cgst_val > 0) { ?>
                        <div><b>CGST (<?php echo $cgst_per; ?>%):</b> <?php echo htmlspecialchars(dp_amount_words($this, $cgst_val)); ?></div>
                    <?php } ?>
                    <?php if ($sgst_val > 0) { ?>
                        <div><b>SGST (<?php echo $sgst_per; ?>%):</b> <?php echo htmlspecialchars(dp_amount_words($this, $sgst_val)); ?></div>
                    <?php } ?>
                    <?php if ($igst_val > 0) { ?>
                        <div><b>IGST (<?php echo $igst_per; ?>%):</b> <?php echo htmlspecialchars(dp_amount_words($this, $igst_val)); ?></div>
                    <?php } ?>
                </div>

                <?php if (!empty($comp['dispatch_certificate_line_status']) && $comp['dispatch_certificate_line_status'] === 'Yes' && !empty($comp['dispatch_certificate_line'])) { ?>
                <div class="decl-txt">
                    <b>Declaration:</b> <?php echo htmlspecialchars(strip_tags($comp['dispatch_certificate_line'])); ?>
                </div>
                <?php } ?>
            </div>

            <div class="bot-right">
                <table class="sum-tbl">
                    <?php if ($disc_val > 0 || $ffc_amt > 0 || $lab_amt > 0 || $amort_val > 0 || $tod_val > 0) { ?>
                    <tr>
                        <td>Items Sub-Total</td>
                        <td class="r">₹<?php echo number_format($sub_before_dis, 2); ?></td>
                    </tr>
                    <?php } ?>
                    <?php if ($disc_val > 0) { ?>
                    <tr>
                        <td>Discount <?php echo $disc_per > 0 ? '(' . $disc_per . '%)' : ''; ?></td>
                        <td class="r">- ₹<?php echo number_format($disc_val, 2); ?></td>
                    </tr>
                    <?php } ?>
                    <?php if ($tod_val > 0) { ?>
                    <tr>
                        <td>TOD Charge</td>
                        <td class="r">- ₹<?php echo number_format($tod_val, 2); ?></td>
                    </tr>
                    <?php } ?>
                    <?php if ($amort_val > 0) { ?>
                    <tr>
                        <td>Amortisation Cost</td>
                        <td class="r">+ ₹<?php echo number_format($amort_val, 2); ?></td>
                    </tr>
                    <?php } ?>
                    <?php if ($ffc_amt > 0) { ?>
                    <tr>
                        <td>Freight / Forwarding</td>
                        <td class="r">+ ₹<?php echo number_format($ffc_amt, 2); ?></td>
                    </tr>
                    <?php } ?>
                    <?php if ($lab_amt > 0) { ?>
                    <tr>
                        <td>Packing / Labour Charges</td>
                        <td class="r">+ ₹<?php echo number_format($lab_amt, 2); ?></td>
                    </tr>
                    <?php } ?>

                    <tr class="taxable-row">
                        <td>Taxable Value</td>
                        <td class="r">₹<?php echo number_format($taxable, 2); ?></td>
                    </tr>

                    <?php if ($igst_val > 0) { ?>
                    <tr>
                        <td>IGST @ <?php echo $igst_per; ?>%</td>
                        <td class="r">₹<?php echo number_format($igst_val, 2); ?></td>
                    </tr>
                    <?php } else { ?>
                    <tr>
                        <td>CGST @ <?php echo $cgst_per; ?>%</td>
                        <td class="r">₹<?php echo number_format($cgst_val, 2); ?></td>
                    </tr>
                    <tr>
                        <td>SGST @ <?php echo $sgst_per; ?>%</td>
                        <td class="r">₹<?php echo number_format($sgst_val, 2); ?></td>
                    </tr>
                    <?php } ?>

                    <?php if ($roundoff != 0) { ?>
                    <tr>
                        <td>Round Off</td>
                        <td class="r"><?php echo ($roundoff > 0 ? '+' : '') . number_format($roundoff, 2); ?></td>
                    </tr>
                    <?php } ?>

                    <?php if ($tcs_val > 0) { ?>
                    <tr>
                        <td>TCS @ <?php echo $tcs_per; ?>%</td>
                        <td class="r">₹<?php echo number_format($tcs_val, 2); ?></td>
                    </tr>
                    <?php } ?>

                    <tr class="grand-row">
                        <td>GRAND TOTAL</td>
                        <td class="r">₹<?php echo number_format($grand_val, 2); ?></td>
                    </tr>
                </table>
            </div>
        </div>

        <!-- Terms & Authorised Signatory -->
        <div class="foot-grid">
            <div class="foot-left">
                <div style="font-weight:800; color:#0f172a; margin-bottom:3px;">Terms &amp; Conditions:</div>
                <?php if (!empty($comp['dispatch_term_condition_status']) && $comp['dispatch_term_condition_status'] === 'Yes' && !empty($comp['dispatch_term_condition'])) { ?>
                    <div><?php echo $comp['dispatch_term_condition']; ?></div>
                <?php } else { ?>
                    <div>1. Material once sold will not be taken back except for manufacturing defects.</div>
                    <div>2. All disputes are subject to local jurisdiction only.</div>
                <?php } ?>
                <div style="margin-top:4px; font-weight:700; color:#475569;">E. &amp; O.E.</div>
            </div>
            <div class="foot-right">
                <div style="font-size:11px; font-weight:800; color:#0f172a;">For <?php echo htmlspecialchars(!empty($comp['full_name']) ? $comp['full_name'] : 'MetalCore Industries'); ?></div>
                <div style="height:46px;"></div>
                <div style="border-top:1px solid #64748b; display:inline-block; padding-top:3px; font-size:10.5px; font-weight:700; min-width:135px; text-align:center;">
                    Authorised Signatory
                </div>
            </div>
        </div>
    </div>

    <?php if (!empty($comp['dispatch_show_last_line_status']) && $comp['dispatch_show_last_line_status'] === 'Yes' && !empty($comp['dispatch_show_last_line'])) { ?>
        <div class="last-note"><?php echo htmlspecialchars(strip_tags($comp['dispatch_show_last_line'])); ?></div>
    <?php } ?>
</div>
<?php } ?>

<?php if ($has_spool_sheet || $spools_only_mode) {
    $sp_tot_wt = 0.0;
    $sp_tot_len = 0.0;
    $sp_tot_jnt = 0;
    $sp_bl_min = null; $sp_bl_max = null;
    $sp_uts_sum = 0.0; $sp_uts_cnt = 0;
    foreach ($dispatched_spools as $sp_c) {
        $sp_tot_wt += floatval($sp_c['coil_weight']);
        $sp_tot_len += floatval(isset($sp_c['length_mtr']) ? $sp_c['length_mtr'] : 0);
        $sp_tot_jnt += intval(isset($sp_c['no_of_joints']) ? $sp_c['no_of_joints'] : 0);
        $blv = floatval($sp_c['breaking_load_kn']);
        if ($blv > 0) {
            if ($sp_bl_min === null || $blv < $sp_bl_min) $sp_bl_min = $blv;
            if ($sp_bl_max === null || $blv > $sp_bl_max) $sp_bl_max = $blv;
        }
        if (floatval($sp_c['uts']) > 0) {
            $sp_uts_sum += floatval($sp_c['uts']);
            $sp_uts_cnt++;
        }
    }
    $sp_uts_avg = ($sp_uts_cnt > 0) ? round($sp_uts_sum / $sp_uts_cnt, 1) : 0;
?>
<!-- Ink-Friendly White A4 Annexure: Dispatched Spool / Coil Packing & QC Inspection Details -->
<div class="inv-sheet" id="spool_annexure_sheet">
    <div class="inv-top-bar">
        <span style="font-size:10px; color:#475569; font-weight:600;">Annexure to Invoice #<?php echo htmlspecialchars($inv_no_disp); ?> (Date: <?php echo htmlspecialchars($inv_date_disp); ?>)</span>
        <span class="inv-top-title">SPOOL / COIL PACKING &amp; QC TEST DETAILS</span>
        <span class="inv-copy-tag">CUSTOMER COPY</span>
    </div>

    <div class="inv-box">
        <div class="inv-header" style="padding:7px 12px;">
            <?php if (!empty($comp['logo'])) { ?>
            <div class="inv-logo" style="width:95px;">
                <img src="<?php echo base_url() . $comp['logo']; ?>" alt="Logo" style="max-height:54px;">
            </div>
            <?php } ?>
            <div class="inv-comp">
                <div class="inv-comp-name" style="font-size:17px;"><?php echo htmlspecialchars(!empty($comp['full_name']) ? $comp['full_name'] : 'MetalCore Industries'); ?></div>
                <div class="inv-comp-addr"><?php echo nl2br(htmlspecialchars(isset($comp['full_address']) ? $comp['full_address'] : '')); ?></div>
            </div>
        </div>

        <div class="grid-2">
            <div class="col-half">
                <table class="kv-tbl">
                    <tr><td class="k">Customer Name</td><td class="v">: <?php echo htmlspecialchars(isset($c['name']) ? $c['name'] : '-'); ?></td></tr>
                    <tr><td class="k">P.O. No. &amp; Date</td><td class="v">: <?php echo htmlspecialchars($po_display); ?></td></tr>
                    <tr><td class="k">TC / QC Cert. No.</td><td class="v">: <?php echo htmlspecialchars(!empty($inv['tc_no']) ? $inv['tc_no'] : ('MTC-' . $inv_no_disp)); ?></td></tr>
                </table>
            </div>
            <div class="col-half">
                <table class="kv-tbl">
                    <tr><td class="k">Invoice No. &amp; Date</td><td class="v">: <?php echo htmlspecialchars($inv_no_disp . ' dt. ' . $inv_date_disp); ?></td></tr>
                    <tr><td class="k">Vehicle / LR No.</td><td class="v">: <?php echo htmlspecialchars(trim((!empty($inv['vehicle_no']) ? strtoupper($inv['vehicle_no']) : '-') . (!empty($inv['lr_no']) ? ' / LR: ' . $inv['lr_no'] : ''))); ?></td></tr>
                    <tr><td class="k">Total Spools / Wt / Len</td><td class="v">: <?php echo count($dispatched_spools); ?> Spool(s) &bull; <?php echo number_format($sp_tot_wt, 2); ?> Kg &bull; <?php echo number_format($sp_tot_len, 0); ?> m</td></tr>
                </table>
            </div>
        </div>

        <table class="items-tbl">
            <thead>
                <tr>
                    <th class="c" style="width:30px;">S.No</th>
                    <th style="width:76px;">Spool No.</th>
                    <th>Product &amp; Grade (Construction)</th>
                    <th class="r" style="width:62px;">Wt (Kg)</th>
                    <th class="r" style="width:68px;">Length (m)</th>
                    <th class="c" style="width:52px;">Joints</th>
                    <th class="r" style="width:64px;">Dia (mm)</th>
                    <th class="r" style="width:68px;">BL (kN)</th>
                    <th class="r" style="width:68px;">UTS (MPa)</th>
                    <th class="c" style="width:62px;">Surface</th>
                    <th class="c" style="width:60px;">QC</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($dispatched_spools)) { ?>
                    <tr>
                        <td colspan="11" class="c" style="padding:18px; color:#475569;">
                            No QC-tested spools are linked to this dispatch invoice yet. Edit this dispatch and click <b>Pick QC Spools</b> to attach spool test details.
                        </td>
                    </tr>
                <?php } else {
                    $sp_sn = 1;
                    foreach ($dispatched_spools as $sp) {
                        $len_v = floatval(isset($sp['length_mtr']) ? $sp['length_mtr'] : 0);
                        $jnt_v = intval(isset($sp['no_of_joints']) ? $sp['no_of_joints'] : 0);
                ?>
                    <tr>
                        <td class="c"><?php echo $sp_sn++; ?></td>
                        <td style="font-weight:800; color:#0f172a;"><?php echo htmlspecialchars($sp['coil_no']); ?></td>
                        <td>
                            <b><?php echo htmlspecialchars($sp['product_name']); ?></b>
                            <?php if (!empty($sp['grade_name'])) echo ' &mdash; ' . htmlspecialchars($sp['grade_name']); ?>
                            <?php if (!empty($sp['construction'])) echo ' (' . htmlspecialchars($sp['construction']) . ')'; ?>
                        </td>
                        <td class="r" style="font-weight:700;"><?php echo number_format(floatval($sp['coil_weight']), 2); ?></td>
                        <td class="r"><?php echo $len_v > 0 ? number_format($len_v, 0) : '-'; ?></td>
                        <td class="c" style="font-weight:700;"><?php echo $jnt_v; ?></td>
                        <td class="r"><?php echo number_format(floatval($sp['finish_size']), 3); ?></td>
                        <td class="r" style="font-weight:700;"><?php echo number_format(floatval($sp['breaking_load_kn']), 3); ?></td>
                        <td class="r"><?php echo number_format(floatval($sp['uts']), 0); ?></td>
                        <td class="c"><?php echo htmlspecialchars($sp['surface_check'] ?: 'OK'); ?></td>
                        <td class="c" style="font-weight:800;"><?php echo strtoupper(htmlspecialchars($sp['qc_decision'] ?: 'PASS')); ?></td>
                    </tr>
                <?php } ?>
                    <tr class="tot-row">
                        <td colspan="3" class="r">Total / Summary (<?php echo count($dispatched_spools); ?> Spools)</td>
                        <td class="r"><?php echo number_format($sp_tot_wt, 2); ?></td>
                        <td class="r"><?php echo number_format($sp_tot_len, 0); ?> m</td>
                        <td class="c"><?php echo $sp_tot_jnt; ?></td>
                        <td colspan="2" class="c" style="font-weight:600; font-size:9.8px;">BL: <?php echo ($sp_bl_min !== null) ? (number_format($sp_bl_min, 3) . '–' . number_format($sp_bl_max, 3) . ' kN') : '-'; ?></td>
                        <td colspan="3" class="r" style="font-weight:700; font-size:9.8px;">Avg UTS: <?php echo number_format($sp_uts_avg, 0); ?> MPa</td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>

        <div class="foot-grid">
            <div class="foot-left">
                <div style="font-weight:800; color:#0f172a; margin-bottom:2px;">Quality Certificate Note:</div>
                <div>We hereby certify that the Wire Rope / Strand spools listed above have been inspected and tested on calibrated TTM tensile testing equipment and conform to the agreed technical specification.</div>
            </div>
            <div class="foot-right">
                <div style="font-size:10.5px; font-weight:800; color:#0f172a;">Quality Control / Authorised Signatory</div>
                <div style="height:40px;"></div>
                <div style="border-top:1px solid #64748b; display:inline-block; padding-top:3px; font-size:10px; font-weight:700; min-width:140px; text-align:center;">
                    For <?php echo htmlspecialchars(!empty($comp['full_name']) ? $comp['full_name'] : 'MetalCore Industries'); ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php } ?>

</body>
</html>
