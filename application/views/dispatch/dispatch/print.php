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

// Copy selection: ?page_no=1 -> All 4 copies (default); ?copy=1/2/3/4, ?copy=packing, ?copy=spools, or ?copy=tc
$is_email_mode = !empty($email_mode);
$pages_to_print = array(1, 2, 3, 4);
$active_copy_mode = 'all';
$spools_only_mode = false;
$tc_only_mode = false;
$packing_only_mode = false;
$pdir_only_mode = false;
if ($is_email_mode) {
    $pages_to_print = !empty($inc_invoice) ? array(4) : array();
    $active_copy_mode = !empty($inc_invoice) ? '4' : 'email';
} elseif (isset($_REQUEST['copy']) && $_REQUEST['copy'] === 'pdir') {
    $pages_to_print = array();
    $active_copy_mode = 'pdir';
    $pdir_only_mode = true;
} elseif (isset($_REQUEST['copy']) && $_REQUEST['copy'] === 'packing') {
    $pages_to_print = array();
    $active_copy_mode = 'packing';
    $packing_only_mode = true;
} elseif (isset($_REQUEST['copy']) && $_REQUEST['copy'] === 'tc') {
    $pages_to_print = array();
    $active_copy_mode = 'tc';
    $tc_only_mode = true;
} elseif (isset($_REQUEST['copy']) && $_REQUEST['copy'] === 'spools') {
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
$tc_items = (isset($tc_items) && is_array($tc_items)) ? $tc_items : array();
$has_tc_sheet = !empty($tc_items);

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

        /* Screen-only inline Type-to-Save styling for Packing, TC & PDIR */
        @media screen {
            [data-inline-tbl] {
                cursor: text;
                border-bottom: 1px dashed rgba(37, 99, 235, 0.55);
                transition: background 0.15s, outline 0.15s;
            }
            [data-inline-tbl]:hover {
                background: rgba(59, 130, 246, 0.08);
            }
            [data-inline-tbl]:focus {
                background: #eff6ff !important;
                outline: 1.5px solid #2563eb !important;
                outline-offset: -1px;
                color: #0f172a !important;
            }
            .erp-inline-toast {
                position: fixed;
                bottom: 14px;
                left: 16px;
                z-index: 99999;
                background: #0f172a;
                color: #fff;
                font-size: 12px;
                font-weight: 700;
                padding: 7px 14px;
                border-radius: 8px;
                box-shadow: 0 6px 20px rgba(0,0,0,0.25);
                display: none;
            }
            .erp-spec-ok {
                outline: 1.5px solid #16a34a !important;
                outline-offset: -1px;
                background: rgba(22, 163, 74, 0.10) !important;
                color: #14532d !important;
            }
            .erp-spec-fail {
                outline: 1.8px solid #dc2626 !important;
                outline-offset: -1px;
                background: rgba(220, 38, 38, 0.14) !important;
                color: #991b1b !important;
            }
            .erp-spec-pill {
                position: fixed;
                top: 56px;
                left: 50%;
                transform: translateX(-50%);
                z-index: 99998;
                background: #0f172a;
                color: #f8fafc;
                font-family: 'Segoe UI', Arial, sans-serif;
                font-size: 12px;
                font-weight: 700;
                padding: 7px 16px;
                border-radius: 999px;
                box-shadow: 0 8px 24px rgba(15,23,42,0.32);
                border: 1.5px solid #38bdf8;
                display: none;
                white-space: nowrap;
            }
            .erp-spec-pill.ok { border-color: #22c55e; color: #dcfce7; }
            .erp-spec-pill.fail { border-color: #ef4444; color: #fee2e2; }
        }
        @media print {
            .erp-inline-toast, .erp-spec-pill { display: none !important; }
            [data-inline-tbl] { border-bottom: none !important; background: transparent !important; outline: none !important; }
            .erp-spec-ok, .erp-spec-fail { outline: none !important; background: transparent !important; color: inherit !important; }
        }

        /* A4 Invoice Sheet */
        .inv-sheet {
            width: 210mm; min-height: 282mm; margin: 14px auto; background: #ffffff;
            padding: 9mm 10mm; box-shadow: 0 8px 28px rgba(15,23,42,0.18); position: relative;
            display: flex; flex-direction: column;
        }
        .inv-sheet .inv-box {
            display: flex; flex-direction: column; flex: 1;
        }
        .inv-sheet .inv-box > .foot-grid {
            margin-top: auto;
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
        <?php if ($is_email_mode) { ?>
        body { background: #ffffff !important; }
        .inv-sheet { margin: 0 auto 14px !important; box-shadow: none !important; min-height: auto !important; border: 1px solid #cbd5e1; }
        <?php } ?>
    </style>
</head>
<body>

<?php if (!$is_email_mode) { ?>
<!-- Screen-Only Print Toolbar -->
<div class="print-toolbar">
    <div class="pt-group">
        <strong style="font-size:13px; color:#fb923c; margin-right:6px;"><?php echo htmlspecialchars($bill_title . ' #' . $inv_no_disp); ?></strong>
        <a class="pt-btn <?php echo ($active_copy_mode === 'all') ? 'active' : ''; ?>" href="<?php echo $base_print_url; ?>?page_no=1">All 4 Copies</a>
        <a class="pt-btn <?php echo ($active_copy_mode === '1') ? 'active' : ''; ?>" href="<?php echo $base_print_url; ?>?copy=1">Original</a>
        <a class="pt-btn <?php echo ($active_copy_mode === '2') ? 'active' : ''; ?>" href="<?php echo $base_print_url; ?>?copy=2">Duplicate</a>
        <a class="pt-btn <?php echo ($active_copy_mode === '3') ? 'active' : ''; ?>" href="<?php echo $base_print_url; ?>?copy=3">Triplicate</a>
        <a class="pt-btn <?php echo ($active_copy_mode === '4') ? 'active' : ''; ?>" href="<?php echo $base_print_url; ?>?copy=4">Extra Copy</a>
        <a class="pt-btn <?php echo ($active_copy_mode === 'packing') ? 'active' : ''; ?>" href="<?php echo $base_print_url; ?>?copy=packing">Packing List</a>
        <a class="pt-btn <?php echo ($active_copy_mode === 'tc') ? 'active' : ''; ?>" href="<?php echo $base_print_url; ?>?copy=tc">Test Certificate (TC)</a>
        <a class="pt-btn <?php echo ($active_copy_mode === 'pdir') ? 'active' : ''; ?>" href="<?php echo $base_print_url; ?>?copy=pdir">PDIR Report</a>
    </div>
    <div class="pt-group">
        <?php if (!$packing_only_mode && !$spools_only_mode && !$tc_only_mode && !$pdir_only_mode) { ?>
        <label style="display:inline-flex; align-items:center; gap:5px; font-size:12px; color:#e2e8f0; cursor:pointer; margin-right:6px;">
            <input type="checkbox" id="chk_inc_pdir" onchange="var p=document.getElementById('pdir_report_sheet'); if(p) p.style.display = this.checked ? 'flex' : 'none'; if(window.erpRunPrintValidation) window.erpRunPrintValidation();" style="accent-color:#e37209;">
            Include PDIR
        </label>
        <label style="display:inline-flex; align-items:center; gap:5px; font-size:12px; color:#e2e8f0; cursor:pointer; margin-right:6px;">
            <input type="checkbox" id="chk_inc_packing" onchange="document.getElementById('packing_list_sheet').style.display = this.checked ? 'flex' : 'none'; if(window.erpRunPrintValidation) window.erpRunPrintValidation();" style="accent-color:#e37209;">
            Include Packing List
        </label>
        <?php } ?>
        <?php if (!$packing_only_mode && !$tc_only_mode && $has_tc_sheet) { ?>
        <label style="display:inline-flex; align-items:center; gap:5px; font-size:12px; color:#e2e8f0; cursor:pointer; margin-right:6px;">
            <input type="checkbox" id="chk_inc_tc" onchange="document.getElementById('tc_certificate_sheet').style.display = this.checked ? 'flex' : 'none'; if(window.erpRunPrintValidation) window.erpRunPrintValidation();" style="accent-color:#e37209;">
            Include Test Certificate (TC)
        </label>
        <?php } ?>
        <button type="button" class="pt-btn print-now" onclick="window.print();">Print / Save PDF</button>
        <button type="button" class="pt-btn" onclick="window.close();">Close</button>
    </div>
</div>
<?php } elseif (!empty($email_intro_note)) { ?>
<div style="width:210mm; max-width:100%; margin:0 auto 12px; padding:12px 14px; background:#f8fafc; border:1px solid #cbd5e1; border-left:4px solid #e37209; font-family:'Segoe UI',Arial,sans-serif; font-size:12.5px; color:#0f172a; line-height:1.55;">
    <?php echo nl2br(htmlspecialchars((string)$email_intro_note, ENT_QUOTES, 'UTF-8')); ?>
</div>
<?php } ?>

<?php foreach ($pages_to_print as $pg_no) {
    $copy_lbl = isset($copy_labels[$pg_no]) ? $copy_labels[$pg_no] : '';
    $tot_pkgs = 0; $tot_net = 0.0; $tot_gross = 0.0; $tot_line_amt = 0.0;
?>
<div class="inv-sheet"<?php if ($is_email_mode) echo ' id="invoice_copy_sheet"'; ?>>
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
                    <tr<?php echo empty($inv['vehicle_no']) ? ' data-pv-sec="INVOICE" data-pv-warn="Vehicle No is blank on invoice"' : ''; ?>><td class="k">Vehicle No.</td><td class="v">: <?php echo htmlspecialchars(!empty($inv['vehicle_no']) ? strtoupper($inv['vehicle_no']) : '-'); ?></td></tr>
                    <?php if (!empty($inv['driver_name']) || !empty($inv['driver_phone'])) { ?>
                    <tr><td class="k">Driver Details</td><td class="v">: <?php echo htmlspecialchars(trim((isset($inv['driver_name']) ? $inv['driver_name'] : '') . (!empty($inv['driver_phone']) ? ' (' . $inv['driver_phone'] . ')' : ''))); ?></td></tr>
                    <?php } ?>
                    <?php if (!empty($inv['lr_no']) || $lr_date_disp !== '') { ?>
                    <tr><td class="k">LR / GR No. &amp; Date</td><td class="v">: <?php echo htmlspecialchars(trim((isset($inv['lr_no']) ? $inv['lr_no'] : '-') . ($lr_date_disp ? ' dt. ' . $lr_date_disp : ''))); ?></td></tr>
                    <?php } else { ?>
                    <tr data-pv-sec="INVOICE" data-pv-warn="LR / GR No is blank on invoice"><td class="k">LR / GR No.</td><td class="v">: -</td></tr>
                    <?php } ?>
                    <?php if (!empty($inv['eway_bill_no'])) { ?>
                    <tr><td class="k">E-Way Bill No.</td><td class="v">: <?php echo htmlspecialchars($inv['eway_bill_no']); ?></td></tr>
                    <?php } elseif ($grand_val >= 50000 && (empty($inv['isexport']) || $inv['isexport'] !== 'Yes')) { ?>
                    <tr data-pv-sec="INVOICE" data-pv-err="E-Way Bill No is pending (Grand Total >= Rs 50,000)"><td class="k">E-Way Bill No.</td><td class="v">: Pending (&ge; ₹50,000)</td></tr>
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
                        </div>
                    </td>
                    <td class="c"<?php echo empty($d['hsn']) ? ' data-pv-sec="INVOICE" data-pv-warn="HSN code missing (defaulted to 7312)"' : ''; ?>><?php echo htmlspecialchars(!empty($d['hsn']) ? $d['hsn'] : '7312'); ?></td>
                    <td class="c"><?php echo ($pkg_v > 0 ? $pkg_v . ' ' : '') . htmlspecialchars($pack_txt); ?></td>
                    <td class="r" style="font-weight:700;"<?php echo ($net_v <= 0) ? ' data-pv-sec="INVOICE" data-pv-err="Dispatch quantity is 0 or negative"' : ''; ?>><?php echo ind_num($net_v, 2); ?></td>
                    <?php if ($has_gross_wt) { ?>
                    <td class="r"><?php echo $grs_v > 0 ? ind_num($grs_v, 2) : '-'; ?></td>
                    <?php } ?>
                    <td class="c"><?php echo htmlspecialchars(!empty($d['unit_name']) ? $d['unit_name'] : 'Kgs'); ?></td>
                    <td class="r"<?php echo ($rt_v <= 0) ? ' data-pv-sec="INVOICE" data-pv-err="Item rate is 0.00"' : ''; ?>><?php echo ind_num($rt_v, 2); ?></td>
                    <td class="r" style="font-weight:700;"<?php echo ($amt_v <= 0) ? ' data-pv-sec="INVOICE" data-pv-err="Line amount is 0.00"' : ''; ?>><?php echo ind_num($amt_v, 2); ?></td>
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
                    <td class="c"><?php echo ind_num($tot_pkgs); ?> Pkg(s)</td>
                    <td class="r"><?php echo ind_num($tot_net, 2); ?></td>
                    <?php if ($has_gross_wt) { ?>
                    <td class="r"><?php echo ind_num($tot_gross, 2); ?></td>
                    <?php } ?>
                    <td class="c">Kgs</td>
                    <td></td>
                    <td class="r">₹<?php echo ind_num($tot_line_amt, 2); ?></td>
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
                        <td class="r">₹<?php echo ind_num($sub_before_dis, 2); ?></td>
                    </tr>
                    <?php } ?>
                    <?php if ($disc_val > 0) { ?>
                    <tr>
                        <td>Discount <?php echo $disc_per > 0 ? '(' . $disc_per . '%)' : ''; ?></td>
                        <td class="r">- ₹<?php echo ind_num($disc_val, 2); ?></td>
                    </tr>
                    <?php } ?>
                    <?php if ($tod_val > 0) { ?>
                    <tr>
                        <td>TOD Charge</td>
                        <td class="r">- ₹<?php echo ind_num($tod_val, 2); ?></td>
                    </tr>
                    <?php } ?>
                    <?php if ($amort_val > 0) { ?>
                    <tr>
                        <td>Amortisation Cost</td>
                        <td class="r">+ ₹<?php echo ind_num($amort_val, 2); ?></td>
                    </tr>
                    <?php } ?>
                    <?php if ($ffc_amt > 0) { ?>
                    <tr>
                        <td>Freight / Forwarding</td>
                        <td class="r">+ ₹<?php echo ind_num($ffc_amt, 2); ?></td>
                    </tr>
                    <?php } ?>
                    <?php if ($lab_amt > 0) { ?>
                    <tr>
                        <td>Packing / Labour Charges</td>
                        <td class="r">+ ₹<?php echo ind_num($lab_amt, 2); ?></td>
                    </tr>
                    <?php } ?>

                    <tr class="taxable-row">
                        <td>Taxable Value</td>
                        <td class="r">₹<?php echo ind_num($taxable, 2); ?></td>
                    </tr>

                    <?php if ($igst_val > 0) { ?>
                    <tr>
                        <td>IGST @ <?php echo $igst_per; ?>%</td>
                        <td class="r">₹<?php echo ind_num($igst_val, 2); ?></td>
                    </tr>
                    <?php } else { ?>
                    <tr>
                        <td>CGST @ <?php echo $cgst_per; ?>%</td>
                        <td class="r">₹<?php echo ind_num($cgst_val, 2); ?></td>
                    </tr>
                    <tr>
                        <td>SGST @ <?php echo $sgst_per; ?>%</td>
                        <td class="r">₹<?php echo ind_num($sgst_val, 2); ?></td>
                    </tr>
                    <?php } ?>

                    <?php if ($roundoff != 0) { ?>
                    <tr>
                        <td>Round Off</td>
                        <td class="r"><?php echo ($roundoff > 0 ? '+' : '') . ind_num($roundoff, 2); ?></td>
                    </tr>
                    <?php } ?>

                    <?php if ($tcs_val > 0) { ?>
                    <tr>
                        <td>TCS @ <?php echo $tcs_per; ?>%</td>
                        <td class="r">₹<?php echo ind_num($tcs_val, 2); ?></td>
                    </tr>
                    <?php } ?>

                    <tr class="grand-row">
                        <td>GRAND TOTAL</td>
                        <td class="r">₹<?php echo ind_num($grand_val, 2); ?></td>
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

<?php
// Email-Mode Annexure: Schedule vs Supply Summary for this Customer (This Month)
if ($is_email_mode && !empty($inc_schedule)) {
    $svs_rows = (isset($schedule_vs_supply_rows) && is_array($schedule_vs_supply_rows)) ? $schedule_vs_supply_rows : array();
    $svs_month = !empty($schedule_month_label) ? $schedule_month_label : date('F Y');
    $svs_tot_ord = 0.0; $svs_tot_snd = 0.0; $svs_tot_rem = 0.0;
    // Group by PO No. so multiple orders of same customer are crystal clear
    $svs_by_po = array();
    foreach ($svs_rows as $sr) {
        $po_key = trim((string)($sr['customer_po'] ?? '')) ?: ('SCH-' . intval($sr['schedule_id']));
        if (!isset($svs_by_po[$po_key])) {
            $svs_by_po[$po_key] = array(
                'po_no'   => $po_key,
                'po_date' => (!empty($sr['customer_po_date']) && $sr['customer_po_date'] !== '0000-00-00') ? $this->Base->change_date_dmy($sr['customer_po_date']) : '-',
                'ord'     => 0.0,
                'snd'     => 0.0,
                'rem'     => 0.0,
                'items'   => array(),
            );
        }
        $o_q = floatval($sr['order_qty']);
        $s_q = floatval($sr['send_qty']);
        $r_q = max(0, round($o_q - $s_q, 2));
        $svs_by_po[$po_key]['ord'] += $o_q;
        $svs_by_po[$po_key]['snd'] += $s_q;
        $svs_by_po[$po_key]['rem'] += $r_q;
        $svs_by_po[$po_key]['items'][] = $sr;
        $svs_tot_ord += $o_q;
        $svs_tot_snd += $s_q;
        $svs_tot_rem += $r_q;
    }
    $svs_tot_pct = ($svs_tot_ord > 0) ? min(100, round(($svs_tot_snd / $svs_tot_ord) * 100, 1)) : 0;
?>
<div class="inv-sheet" id="schedule_vs_supply_sheet">
    <div class="inv-top-bar">
        <span style="font-size:10px; color:#475569; font-weight:600;">Customer: <?php echo htmlspecialchars(isset($c['name']) ? $c['name'] : '-'); ?> &bull; Period: <?php echo htmlspecialchars($svs_month); ?></span>
        <span class="inv-top-title">ORDER SCHEDULE vs SUPPLY STATUS</span>
        <span class="inv-copy-tag"><?php echo $svs_tot_pct; ?>% SUPPLIED</span>
    </div>

    <div class="inv-box">
        <div style="padding:8px 12px; background:#f8fafc; border-bottom:1px solid #0f172a; display:flex; justify-content:space-between; flex-wrap:wrap; gap:8px; font-size:11px;">
            <div><strong>Total Ordered:</strong> <?php echo number_format($svs_tot_ord, 2); ?> Kg</div>
            <div style="color:#15803d;"><strong>Total Dispatched:</strong> <?php echo number_format($svs_tot_snd, 2); ?> Kg</div>
            <div style="color:#dc2626;"><strong>Remaining Balance:</strong> <?php echo number_format($svs_tot_rem, 2); ?> Kg</div>
            <div style="color:#0284c7;"><strong>Overall Completion:</strong> <?php echo $svs_tot_pct; ?>%</div>
        </div>

        <table class="items-tbl">
            <thead>
                <tr>
                    <th class="c" style="width:28px;">#</th>
                    <th>PO No. &amp; Date</th>
                    <th>Product &amp; Grade</th>
                    <th class="c" style="width:74px;">Due Date</th>
                    <th class="r" style="width:78px;">Order Qty</th>
                    <th class="r" style="width:78px;">Dispatched</th>
                    <th class="r" style="width:78px;">Remaining</th>
                    <th class="c" style="width:92px;">Supply %</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($svs_by_po)) { ?>
                <tr>
                    <td colspan="8" class="c" style="padding:16px; color:#475569;">No active customer schedule orders found for <?php echo htmlspecialchars($svs_month); ?>.</td>
                </tr>
            <?php } else {
                $sn_s = 1;
                foreach ($svs_by_po as $po_grp) {
                    $po_pct = ($po_grp['ord'] > 0) ? min(100, round(($po_grp['snd'] / $po_grp['ord']) * 100, 1)) : 0;
                    foreach ($po_grp['items'] as $sr) {
                        $oq = floatval($sr['order_qty']);
                        $sq = floatval($sr['send_qty']);
                        $rq = max(0, round($oq - $sq, 2));
                        $ipct = ($oq > 0) ? min(100, round(($sq / $oq) * 100, 1)) : 0;
                        $due_s = (!empty($sr['to_date']) && $sr['to_date'] !== '0000-00-00') ? $this->Base->change_date_dmy($sr['to_date']) : '-';
                        $bar_clr = ($ipct >= 100) ? '#16a34a' : (($ipct >= 50) ? '#e37209' : '#dc2626');
            ?>
                <tr>
                    <td class="c"><?php echo $sn_s++; ?></td>
                    <td>
                        <strong style="color:#0f172a;"><?php echo htmlspecialchars($po_grp['po_no']); ?></strong>
                        <div style="font-size:9.5px; color:#475569;"><?php echo htmlspecialchars($po_grp['po_date']); ?></div>
                    </td>
                    <td>
                        <strong><?php echo htmlspecialchars($sr['pname'] ?: ('Product #' . $sr['product_id'])); ?></strong>
                        <?php if (!empty($sr['grade_name'])) echo ' <span style="color:#0284c7; font-weight:700;">(' . htmlspecialchars($sr['grade_name']) . ')</span>'; ?>
                    </td>
                    <td class="c"><?php echo htmlspecialchars($due_s); ?></td>
                    <td class="r" style="font-weight:700;"><?php echo number_format($oq, 2); ?></td>
                    <td class="r" style="font-weight:700; color:#15803d;"><?php echo number_format($sq, 2); ?></td>
                    <td class="r" style="font-weight:700; color:<?php echo ($rq > 0) ? '#dc2626' : '#15803d'; ?>;"><?php echo number_format($rq, 2); ?></td>
                    <td class="c">
                        <div style="font-weight:800; color:<?php echo $bar_clr; ?>; font-size:10.5px;"><?php echo $ipct; ?>%</div>
                        <div style="width:100%; height:5px; background:#e2e8f0; border-radius:3px; overflow:hidden; margin-top:2px;">
                            <div style="width:<?php echo $ipct; ?>%; height:5px; background:<?php echo $bar_clr; ?>;"></div>
                        </div>
                    </td>
                </tr>
            <?php }
                    if (count($po_grp['items']) > 1) { ?>
                <tr style="background:#f1f5f9;">
                    <td colspan="4" class="r" style="font-weight:800; font-size:10px;">PO #<?php echo htmlspecialchars($po_grp['po_no']); ?> Subtotal (<?php echo count($po_grp['items']); ?> items)</td>
                    <td class="r" style="font-weight:800;"><?php echo number_format($po_grp['ord'], 2); ?></td>
                    <td class="r" style="font-weight:800; color:#15803d;"><?php echo number_format($po_grp['snd'], 2); ?></td>
                    <td class="r" style="font-weight:800; color:#dc2626;"><?php echo number_format($po_grp['rem'], 2); ?></td>
                    <td class="c" style="font-weight:800; color:#0284c7;"><?php echo $po_pct; ?>%</td>
                </tr>
            <?php   }
                }
            ?>
                <tr class="tot-row">
                    <td colspan="4" class="r">GRAND TOTAL (<?php echo count($svs_by_po); ?> PO<?php echo count($svs_by_po) > 1 ? 's' : ''; ?> &bull; <?php echo count($svs_rows); ?> Items)</td>
                    <td class="r"><?php echo number_format($svs_tot_ord, 2); ?></td>
                    <td class="r" style="color:#15803d;"><?php echo number_format($svs_tot_snd, 2); ?></td>
                    <td class="r" style="color:#dc2626;"><?php echo number_format($svs_tot_rem, 2); ?></td>
                    <td class="c" style="color:#0284c7;"><?php echo $svs_tot_pct; ?>%</td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>
</div>
<?php } ?>

<?php
$show_packing_block = $is_email_mode ? !empty($inc_packing) : (!$spools_only_mode && !$tc_only_mode && !$pdir_only_mode);
if ($show_packing_block) {
    $pk_comp_name = !empty($comp['full_name']) ? $comp['full_name'] : 'MetalCore Industries';
    $pk_comp_addr = !empty($comp['full_address']) ? $comp['full_address'] : trim(implode(', ', array_filter(array($comp['address'] ?? '', $comp['city'] ?? '', $comp['state'] ?? ''))));
    $pk_cust_addr = trim(implode(', ', array_filter(array($c['address'] ?? '', $c['city'] ?? '', $c['state'] ?? ''))));
    $pk_dt_fmt = (!empty($inv['entry_date']) && $inv['entry_date'] !== '0000-00-00') ? date('d-m-Y', strtotime($inv['entry_date'])) : date('d-m-Y');
    $pk_net_sum = 0.0; $pk_grs_sum = 0.0; $pk_pkg_sum = 0;
    foreach ($rows as $pr_s) {
        $nw_s = floatval($pr_s['qty']);
        $gw_s = floatval(isset($pr_s['gross_weight']) ? $pr_s['gross_weight'] : 0);
        if ($gw_s <= 0) $gw_s = $nw_s;
        $pk_net_sum += $nw_s;
        $pk_grs_sum += $gw_s;
        $pk_pkg_sum += intval(isset($pr_s['package_no']) ? $pr_s['package_no'] : 0);
    }
?>
<!-- Ink-Friendly Pure White A4 Sheet: Detailed Packing List (Weight & Spool Slip — No Commercial Rates) -->
<div class="inv-sheet" id="packing_list_sheet"<?php echo (!$packing_only_mode && !$is_email_mode) ? ' style="display:none;"' : ''; ?>>
    <div class="inv-top-bar">
        <span style="font-size:10px; color:#475569; font-weight:600;">Annexure to Invoice #<?php echo htmlspecialchars($inv_no_disp); ?> (Date: <?php echo htmlspecialchars($pk_dt_fmt); ?>)</span>
        <span class="inv-top-title">PACKING LIST</span>
        <span class="inv-copy-tag">NON-FINANCIAL COPY</span>
    </div>

    <div class="inv-box">
        <div class="inv-header" style="padding:7px 12px;">
            <?php if (!empty($comp['logo'])) { ?>
            <div class="inv-logo" style="width:95px;">
                <img src="<?php echo base_url() . $comp['logo']; ?>" alt="Logo" style="max-height:56px;">
            </div>
            <?php } ?>
            <div class="inv-comp">
                <div class="inv-comp-name" style="font-size:18px;"><?php echo htmlspecialchars($pk_comp_name); ?></div>
                <?php if ($pk_comp_addr !== '') { ?><div class="inv-comp-addr"><?php echo nl2br(htmlspecialchars($pk_comp_addr)); ?></div><?php } ?>
                <div class="inv-comp-meta">
                    GSTIN: <?php echo htmlspecialchars(!empty($comp['gstno']) ? $comp['gstno'] : (!empty($comp['gst_no']) ? $comp['gst_no'] : '-')); ?>
                    <?php if (!empty($comp['mob1'])) { ?> &nbsp;|&nbsp; Ph: <?php echo htmlspecialchars($comp['mob1']); ?><?php } ?>
                    <?php if (!empty($comp['email'])) { ?> &nbsp;|&nbsp; <?php echo htmlspecialchars($comp['email']); ?><?php } ?>
                </div>
            </div>
        </div>

        <div class="grid-2">
            <div class="col-half" style="padding:0;">
                <div class="sec-bar">Consignee / Shipped To</div>
                <div style="padding:7px 9px;">
                    <div class="party-name"><?php echo htmlspecialchars(!empty($c['name']) ? $c['name'] : 'Customer'); ?></div>
                    <?php if ($pk_cust_addr !== '') { ?><div class="party-line"><?php echo htmlspecialchars($pk_cust_addr); ?></div><?php } ?>
                    <?php if (!empty($c['gst_no'])) { ?><div class="party-line" style="margin-top:3px;"><strong>GSTIN:</strong> <?php echo htmlspecialchars($c['gst_no']); ?></div><?php } ?>
                    <?php if (!empty($c['con_mob1']) || !empty($c['telphone'])) { ?><div class="party-line"><strong>Contact:</strong> <?php echo htmlspecialchars(!empty($c['con_mob1']) ? $c['con_mob1'] : $c['telphone']); ?></div><?php } ?>
                </div>
            </div>
            <div class="col-half" style="padding:0;">
                <div class="sec-bar">Dispatch &amp; Transport Details</div>
                <div style="padding:6px 9px;">
                    <table class="kv-tbl">
                        <tr><td class="k">Invoice / Ref No.</td><td class="v">: <?php echo htmlspecialchars($inv_no_disp); ?></td></tr>
                        <tr><td class="k">Dispatch Date</td><td class="v">: <?php echo htmlspecialchars($pk_dt_fmt); ?></td></tr>
                        <tr><td class="k">Vehicle No.</td><td class="v">: <?php echo htmlspecialchars(!empty($inv['vehicle_no']) ? strtoupper($inv['vehicle_no']) : '-'); ?></td></tr>
                        <tr><td class="k">Transporter</td><td class="v">: <?php echo htmlspecialchars(!empty($inv['transporter_name']) ? $inv['transporter_name'] : '-'); ?></td></tr>
                        <tr><td class="k">LR / GR No.</td><td class="v">: <?php echo htmlspecialchars(!empty($inv['lr_no']) ? $inv['lr_no'] : '-'); ?></td></tr>
                        <tr><td class="k">E-Way Bill No.</td><td class="v">: <?php echo htmlspecialchars(!empty($inv['eway_bill_no']) ? $inv['eway_bill_no'] : '-'); ?></td></tr>
                    </table>
                </div>
            </div>
        </div>

        <div class="sec-bar" style="display:flex; justify-content:space-between; align-items:center;">
            <span>Material &amp; Package Weight Summary (Without Commercial Rates)</span>
            <span>Total Packages: <?php echo $pk_pkg_sum; ?> &nbsp;|&nbsp; Net: <?php echo number_format($pk_net_sum, 2); ?> Kg &nbsp;|&nbsp; Gross: <?php echo number_format($pk_grs_sum, 2); ?> Kg &nbsp;|&nbsp; Tare: <?php echo number_format(max(0, $pk_grs_sum - $pk_net_sum), 2); ?> Kg</span>
        </div>

        <table class="items-tbl">
            <thead>
                <tr>
                    <th class="c" style="width:28px;">#</th>
                    <th>Product / Wire Rope &amp; Strand Specification</th>
                    <th class="c" style="width:62px;">Grade</th>
                    <th class="c" style="width:58px;">HSN</th>
                    <th class="c" style="width:98px;">Reels / Packing</th>
                    <th class="r" style="width:76px;">Net Wt (Kg)</th>
                    <th class="r" style="width:76px;">Gross Wt (Kg)</th>
                    <th style="width:128px;">Lot / Spool Ref</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $pk_i = 1;
                foreach ($rows as $pr) {
                    $pnw = floatval($pr['qty']);
                    $pgw = floatval(isset($pr['gross_weight']) ? $pr['gross_weight'] : 0);
                    if ($pgw <= 0) $pgw = $pnw;
                    $ppk = intval(isset($pr['package_no']) ? $pr['package_no'] : 0);
                    $p_nm = !empty($pr['product_name']) ? $pr['product_name'] : (!empty($pr['name']) ? $pr['name'] : ('Product #' . $pr['product_id']));
                    $p_gr = !empty($pr['grade_name']) ? $pr['grade_name'] : (!empty($pr['gname']) ? $pr['gname'] : '-');
                    $p_pack = !empty($pr['packing_type']) ? $pr['packing_type'] : 'Wooden Reel';
                    $p_lot = !empty($pr['spool_nos']) ? $pr['spool_nos'] : (!empty($pr['spool_batch_no']) ? $pr['spool_batch_no'] : '-');
                    $pk_did = intval($pr['dispatch_details_id'] ?? 0);
                ?>
                <tr>
                    <td class="c"><?php echo $pk_i++; ?></td>
                    <td><strong><?php echo htmlspecialchars($p_nm); ?></strong></td>
                    <td class="c"><?php echo htmlspecialchars($p_gr); ?></td>
                    <td class="c"><?php echo htmlspecialchars(!empty($pr['hsn']) ? $pr['hsn'] : '7312'); ?></td>
                    <td class="c"><?php echo ($ppk > 0 ? $ppk . ' ' : '') . htmlspecialchars($p_pack); ?></td>
                    <td class="r"><strong<?php if ($pk_did > 0 && !$is_email_mode) echo ' contenteditable="true" data-inline-tbl="dispatch_details" data-inline-id="' . $pk_did . '" data-inline-field="qty" title="Click to edit Net Wt (auto-saves)"'; ?>><?php echo number_format($pnw, 2); ?></strong></td>
                    <td class="r"<?php if ($pk_did > 0 && !$is_email_mode) echo ' contenteditable="true" data-inline-tbl="dispatch_details" data-inline-id="' . $pk_did . '" data-inline-field="gross_weight" title="Click to edit Gross Wt (auto-saves)"'; ?>><?php echo number_format($pgw, 2); ?></td>
                    <td style="font-size:9.5px; word-break:break-word;"<?php if ($pk_did > 0 && !$is_email_mode) echo ' contenteditable="true" data-inline-tbl="dispatch_details" data-inline-id="' . $pk_did . '" data-inline-field="spool_nos" title="Click to edit Spool Nos (auto-saves)"'; ?>><?php echo htmlspecialchars($p_lot); ?></td>
                </tr>
                <?php } ?>
                <tr class="tot-row">
                    <td colspan="4" class="r">TOTAL PACKING SUMMARY</td>
                    <td class="c"><?php echo $pk_pkg_sum; ?> Pkgs</td>
                    <td class="r"><?php echo number_format($pk_net_sum, 2); ?> Kg</td>
                    <td class="r"><?php echo number_format($pk_grs_sum, 2); ?> Kg</td>
                    <td style="font-size:9.5px;">Tare: <?php echo number_format(max(0, $pk_grs_sum - $pk_net_sum), 2); ?> Kg</td>
                </tr>
            </tbody>
        </table>

        <?php if (!empty($dispatched_spools)) { ?>
        <div class="sec-bar" style="border-top:1px solid #0f172a;">
            Spool / Reel-Wise Packing Breakdown (<?php echo count($dispatched_spools); ?> Spools)
        </div>
        <table class="items-tbl">
            <thead>
                <tr>
                    <th class="c" style="width:28px;">#</th>
                    <th>Spool / Reel No.</th>
                    <th>Lot No.</th>
                    <th>Product &amp; Grade</th>
                    <th class="r" style="width:65px;">Dia (mm)</th>
                    <th class="r" style="width:72px;">Length (m)</th>
                    <th class="r" style="width:76px;">Net Wt (Kg)</th>
                    <th class="c" style="width:48px;">Joints</th>
                </tr>
            </thead>
            <tbody>
                <?php $sk = 1; $s_wt = 0.0; $s_ln = 0.0; foreach ($dispatched_spools as $sp_row) {
                    $s_wt += floatval($sp_row['coil_weight']);
                    $s_ln += floatval(isset($sp_row['length_mtr']) ? $sp_row['length_mtr'] : 0);
                    $sp_pk_id = intval($sp_row['id'] ?? 0);
                ?>
                <tr>
                    <td class="c"><?php echo $sk++; ?></td>
                    <td><strong<?php if ($sp_pk_id > 0 && !$is_email_mode) echo ' contenteditable="true" data-inline-tbl="qc_test1" data-inline-id="' . $sp_pk_id . '" data-inline-field="coil_no" title="Click to edit Spool No (auto-saves)"'; ?>><?php echo htmlspecialchars($sp_row['coil_no']); ?></strong></td>
                    <td><?php echo htmlspecialchars($sp_row['qc_batch_no'] ?? '-'); ?></td>
                    <td><?php echo htmlspecialchars($sp_row['product_name'] ?? '-'); ?><?php if (!empty($sp_row['grade_name'])) echo ' (' . htmlspecialchars($sp_row['grade_name']) . ')'; ?></td>
                    <td class="r"<?php if ($sp_pk_id > 0 && !$is_email_mode) echo ' contenteditable="true" data-inline-tbl="qc_test1" data-inline-id="' . $sp_pk_id . '" data-inline-field="finish_size" title="Click to edit Dia (auto-saves)"'; ?>><?php echo number_format(floatval($sp_row['finish_size']), 3); ?></td>
                    <td class="r"<?php if ($sp_pk_id > 0 && !$is_email_mode) echo ' contenteditable="true" data-inline-tbl="qc_test1" data-inline-id="' . $sp_pk_id . '" data-inline-field="length_mtr" title="Click to edit Length m (auto-saves)"'; ?>><?php echo number_format(floatval(isset($sp_row['length_mtr']) ? $sp_row['length_mtr'] : 0), 0); ?></td>
                    <td class="r"><strong<?php if ($sp_pk_id > 0 && !$is_email_mode) echo ' contenteditable="true" data-inline-tbl="qc_test1" data-inline-id="' . $sp_pk_id . '" data-inline-field="coil_weight" title="Click to edit Net Wt (auto-saves)"'; ?>><?php echo number_format(floatval($sp_row['coil_weight']), 2); ?></strong></td>
                    <td class="c"<?php if ($sp_pk_id > 0 && !$is_email_mode) echo ' contenteditable="true" data-inline-tbl="qc_test1" data-inline-id="' . $sp_pk_id . '" data-inline-field="no_of_joints" title="Click to edit Joints (auto-saves)"'; ?>><?php echo intval(isset($sp_row['no_of_joints']) ? $sp_row['no_of_joints'] : 0); ?></td>
                </tr>
                <?php } ?>
                <tr class="tot-row">
                    <td colspan="5" class="r">SPOOL TOTAL (<?php echo count($dispatched_spools); ?> Spools)</td>
                    <td class="r"><?php echo number_format($s_ln, 0); ?> m</td>
                    <td class="r"><?php echo number_format($s_wt, 2); ?> Kg</td>
                    <td></td>
                </tr>
            </tbody>
        </table>
        <?php } ?>

        <div class="foot-grid">
            <div class="foot-left">
                <div style="font-weight:800; color:#0f172a; margin-bottom:2px;">Packing &amp; Dispatch Verification:</div>
                <div>1. All Wire Rope / Strand reels &amp; spools have been weighed on calibrated weighing scale and verified against Invoice #<?php echo htmlspecialchars($inv_no_disp); ?>.</div>
                <div>2. Gross weight includes wooden / steel reel tare weight. Commercial rates are intentionally omitted on this Packing List copy.</div>
                <div style="margin-top:24px; display:flex; justify-content:space-between; max-width:340px;">
                    <span style="border-top:1px solid #64748b; padding-top:3px; font-weight:700; min-width:130px; text-align:center;">Prepared By (Dispatch)</span>
                    <span style="border-top:1px solid #64748b; padding-top:3px; font-weight:700; min-width:130px; text-align:center;">Receiver's Signature</span>
                </div>
            </div>
            <div class="foot-right">
                <div style="font-size:10.5px; font-weight:800; color:#0f172a;">For <?php echo htmlspecialchars($pk_comp_name); ?></div>
                <div style="height:46px;"></div>
                <div style="border-top:1px solid #64748b; display:inline-block; padding-top:3px; font-size:10px; font-weight:700; min-width:145px; text-align:center;">
                    Authorised Signatory
                </div>
            </div>
        </div>
    </div>
    <div class="last-note">This is a Computer Generated Packing List &bull; <?php echo htmlspecialchars($pk_comp_name); ?></div>
</div>
<?php } ?>

<?php
$show_spool_block = $is_email_mode ? false : $spools_only_mode;
if ($show_spool_block) {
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

<?php
$show_tc_block = $is_email_mode ? !empty($inc_tc) : (!$packing_only_mode && ($has_tc_sheet || $tc_only_mode));
if ($show_tc_block) {
    $tc_cert_no = !empty($inv['tc_no']) ? trim((string)$inv['tc_no']) : ('MTC/' . date('Y') . '/' . preg_replace('/[^A-Za-z0-9\-]/', '', (string)$inv_no_disp));
    $tc_tot_wt = 0.0;
    $tc_tot_pkgs = 0;
    foreach ($tc_items as $ti_sum) {
        $tc_tot_wt += floatval($ti_sum['row']['qty']);
        $tc_tot_pkgs += intval($ti_sum['row']['package_no']);
    }
?>
<!-- Ink-Friendly Pure White A4 Sheet: Auto-Generated Customer Mill Test Certificate (MTC / TC) -->
<div class="inv-sheet" id="tc_certificate_sheet"<?php echo (!$tc_only_mode && !$is_email_mode) ? ' style="display:none;"' : ''; ?>>
    <div class="inv-top-bar">
        <span style="font-size:10px; color:#475569; font-weight:600;">EN 10204 3.1 / IS Standard Inspection Certificate</span>
        <span class="inv-top-title">MILL TEST CERTIFICATE (TC)</span>
        <span class="inv-copy-tag">CUSTOMER COPY</span>
    </div>

    <div class="inv-box">
        <!-- Company Header -->
        <div class="inv-header" style="padding:7px 12px;">
            <?php if (!empty($comp['logo'])) { ?>
            <div class="inv-logo" style="width:95px;">
                <img src="<?php echo base_url() . $comp['logo']; ?>" alt="Logo" style="max-height:54px;">
            </div>
            <?php } ?>
            <div class="inv-comp">
                <div class="inv-comp-name" style="font-size:17px;"><?php echo htmlspecialchars(!empty($comp['full_name']) ? $comp['full_name'] : 'MetalCore Industries'); ?></div>
                <div class="inv-comp-addr"><?php echo nl2br(htmlspecialchars(isset($comp['full_address']) ? $comp['full_address'] : '')); ?></div>
                <div class="inv-comp-addr">
                    <?php
                    $tc_c_bits = array();
                    if (!empty($comp['gstno'])) $tc_c_bits[] = 'GSTIN: ' . $comp['gstno'];
                    if (!empty($comp['mob1'])) $tc_c_bits[] = 'Ph: ' . $comp['mob1'];
                    if (!empty($comp['email'])) $tc_c_bits[] = 'Email: ' . $comp['email'];
                    echo htmlspecialchars(implode('  |  ', $tc_c_bits));
                    ?>
                </div>
            </div>
        </div>

        <!-- Certificate & Customer Reference Grid -->
        <div class="grid-2">
            <div class="col-half">
                <table class="kv-tbl">
                    <tr><td class="k">Customer Name</td><td class="v">: <?php echo htmlspecialchars(isset($c['name']) ? $c['name'] : '-'); ?></td></tr>
                    <tr><td class="k">Address</td><td class="v" style="font-weight:600;">: <?php echo htmlspecialchars(trim((isset($c['address']) ? $c['address'] : '') . (!empty($c['city']) ? ', ' . $c['city'] : ''), ', ') ?: '-'); ?></td></tr>
                    <tr><td class="k">Customer P.O.</td><td class="v">: <?php echo htmlspecialchars($po_display); ?></td></tr>
                    <tr><td class="k">Customer GSTIN</td><td class="v">: <?php echo htmlspecialchars($bill_gst ?: '-'); ?></td></tr>
                </table>
            </div>
            <div class="col-half">
                <table class="kv-tbl">
                    <tr><td class="k">Certificate No.</td><td class="v" style="font-size:11.5px;">: <?php echo htmlspecialchars($tc_cert_no); ?></td></tr>
                    <tr><td class="k">Certificate Date</td><td class="v">: <?php echo htmlspecialchars($inv_date_disp ?: date('d-m-Y')); ?></td></tr>
                    <tr><td class="k">Invoice No. &amp; Date</td><td class="v">: <?php echo htmlspecialchars($inv_no_disp . ($inv_date_disp ? ' dt. ' . $inv_date_disp : '')); ?></td></tr>
                    <tr><td class="k">Vehicle / Total Qty</td><td class="v">: <?php echo htmlspecialchars(!empty($inv['vehicle_no']) ? strtoupper($inv['vehicle_no']) : '-'); ?> &nbsp;|&nbsp; <?php echo number_format($tc_tot_wt, 2); ?> Kg (<?php echo $tc_tot_pkgs; ?> Reels)</td></tr>
                </table>
            </div>
        </div>

        <?php
        $item_idx = 1;
        foreach ($tc_items as $ti) {
            $dr    = $ti['row'];
            $mat   = $ti['material'];
            $is_ss = ($mat === 'SS');
            $spec  = !empty($ti['spec']) ? $ti['spec'] : array();
            $chem  = !empty($ti['chem']) ? $ti['chem'] : array();
            $sps   = !empty($ti['spools']) ? $ti['spools'] : array();
            $heat_lbl = !empty($chem['heat_no']) ? $chem['heat_no'] : (!empty($sps[0]['log_heat_no']) ? $sps[0]['log_heat_no'] : (!empty($sps[0]['qc_batch_no']) ? $sps[0]['qc_batch_no'] : '-'));
            $has_obs_chem = isset($chem['c_obs']) && $chem['c_obs'] !== null;
        ?>
        <!-- FG Item TC Header Bar -->
        <div class="sec-bar" style="border-top:<?php echo ($item_idx > 1) ? '1.6px solid #0f172a' : 'none'; ?>; display:flex; justify-content:space-between; flex-wrap:wrap; gap:6px;">
            <span>
                ITEM #<?php echo $item_idx++; ?>: <?php echo htmlspecialchars($ti['product_name']); ?>
                <?php if (!empty($ti['grade_name'])) echo ' &mdash; GRADE: ' . htmlspecialchars($ti['grade_name']); ?>
                <?php if (!empty($ti['construction'])) echo ' (' . htmlspecialchars($ti['construction']) . ')'; ?>
            </span>
            <span style="font-weight:700; text-transform:none;">
                Qty: <?php echo number_format(floatval($dr['qty']), 2); ?> Kg (<?php echo intval($dr['package_no']); ?> <?php echo htmlspecialchars(!empty($dr['packing_type']) ? $dr['packing_type'] : 'Reels'); ?>)
                &nbsp;|&nbsp; Std: <?php echo htmlspecialchars($ti['spec_ref']); ?>
            </span>
        </div>

        <!-- A. Chemical Composition (Auto-pulled from Incoming RM QC) -->
        <div style="padding:5px 8px 3px; font-size:9.5px; font-weight:800; color:#0f172a; border-bottom:1px solid #cbd5e1; display:flex; justify-content:space-between;">
            <span>A. CHEMICAL COMPOSITION (%) &mdash; RAW MATERIAL HEAT TRACEABILITY</span>
            <span style="font-weight:600; color:#334155;"><?php echo htmlspecialchars($ti['chem_source']); ?></span>
        </div>
        <table class="items-tbl" style="margin-bottom:0;">
            <thead>
                <tr>
                    <th style="width:18%;">Elements</th>
                    <th class="c">C %</th>
                    <th class="c">Mn %</th>
                    <th class="c">Si %</th>
                    <th class="c">P %</th>
                    <th class="c">S %</th>
                    <?php if ($is_ss) { ?><th class="c">Cr %</th><th class="c">Ni %</th><?php } ?>
                    <th class="c" style="width:16%;">Heat No.</th>
                    <th class="c" style="width:10%;">Result</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td style="font-weight:700;">Grade Min</td>
                    <td class="c"><?php echo isset($chem['c_min']) && $chem['c_min'] !== null ? number_format(floatval($chem['c_min']), 3) : '-'; ?></td>
                    <td class="c"><?php echo isset($chem['mn_min']) && $chem['mn_min'] !== null ? number_format(floatval($chem['mn_min']), 3) : '-'; ?></td>
                    <td class="c"><?php echo isset($chem['si_min']) && $chem['si_min'] !== null ? number_format(floatval($chem['si_min']), 3) : '-'; ?></td>
                    <td class="c"><?php echo isset($chem['p_min']) && $chem['p_min'] !== null ? number_format(floatval($chem['p_min']), 3) : '-'; ?></td>
                    <td class="c"><?php echo isset($chem['s_min']) && $chem['s_min'] !== null ? number_format(floatval($chem['s_min']), 3) : '-'; ?></td>
                    <?php if ($is_ss) { ?>
                    <td class="c"><?php echo isset($chem['cr_min']) && $chem['cr_min'] !== null ? number_format(floatval($chem['cr_min']), 2) : '-'; ?></td>
                    <td class="c"><?php echo isset($chem['ni_min']) && $chem['ni_min'] !== null ? number_format(floatval($chem['ni_min']), 2) : '-'; ?></td>
                    <?php } ?>
                    <td class="c" rowspan="3" style="vertical-align:middle; font-weight:800;"<?php if (!empty($chem['id']) && !$is_email_mode) echo ' contenteditable="true" data-inline-tbl="qc_rm_inspection" data-inline-id="' . intval($chem['id']) . '" data-inline-field="heat_no" title="Click to edit Heat No (auto-saves)"'; ?>><?php echo htmlspecialchars($heat_lbl); ?></td>
                    <td class="c" rowspan="3" style="vertical-align:middle; font-weight:800;"><?php echo strtoupper(htmlspecialchars(!empty($chem['chem_status']) ? $chem['chem_status'] : 'PASS')); ?></td>
                </tr>
                <tr>
                    <td style="font-weight:700;">Grade Max</td>
                    <td class="c"><?php echo isset($chem['c_max']) && $chem['c_max'] !== null ? number_format(floatval($chem['c_max']), 3) : '-'; ?></td>
                    <td class="c"><?php echo isset($chem['mn_max']) && $chem['mn_max'] !== null ? number_format(floatval($chem['mn_max']), 3) : '-'; ?></td>
                    <td class="c"><?php echo isset($chem['si_max']) && $chem['si_max'] !== null ? number_format(floatval($chem['si_max']), 3) : '-'; ?></td>
                    <td class="c"><?php echo isset($chem['p_max']) && $chem['p_max'] !== null ? number_format(floatval($chem['p_max']), 3) : '-'; ?></td>
                    <td class="c"><?php echo isset($chem['s_max']) && $chem['s_max'] !== null ? number_format(floatval($chem['s_max']), 3) : '-'; ?></td>
                    <?php if ($is_ss) { ?>
                    <td class="c"><?php echo isset($chem['cr_max']) && $chem['cr_max'] !== null ? number_format(floatval($chem['cr_max']), 2) : '-'; ?></td>
                    <td class="c"><?php echo isset($chem['ni_max']) && $chem['ni_max'] !== null ? number_format(floatval($chem['ni_max']), 2) : '-'; ?></td>
                    <?php } ?>
                </tr>
                <tr>
                    <td style="font-weight:800;">Observed Value</td>
                    <?php $rm_qc_id_ed = intval($chem['id'] ?? 0); if ($has_obs_chem || ($rm_qc_id_ed > 0 && !$is_email_mode)) {
                        $ed_ch = function($fld, $dec, $min_k, $max_k, $lbl) use ($rm_qc_id_ed, $chem, $is_email_mode) {
                            $v = (isset($chem[$fld]) && $chem[$fld] !== null) ? number_format(floatval($chem[$fld]), $dec) : '';
                            $mn = (isset($chem[$min_k]) && $chem[$min_k] !== null) ? floatval($chem[$min_k]) : '';
                            $mx = (isset($chem[$max_k]) && $chem[$max_k] !== null) ? floatval($chem[$max_k]) : '';
                            $sp_attr = ($mn !== '' || $mx !== '') ? ' data-spec-label="' . htmlspecialchars($lbl) . '" data-spec-min="' . $mn . '" data-spec-max="' . $mx . '" data-spec-sec="TC"' : '';
                            $miss = ($v === '') ? ' data-pv-sec="TC" data-pv-err="Missing ' . htmlspecialchars($lbl) . ' (type value to save)"' : '';
                            $ed = ($rm_qc_id_ed > 0 && !$is_email_mode) ? ' contenteditable="true" data-inline-tbl="qc_rm_inspection" data-inline-id="' . $rm_qc_id_ed . '" data-inline-field="' . $fld . '" title="Type to save to RM QC"' : '';
                            return '<td class="c" style="font-weight:700;"' . $sp_attr . $miss . $ed . '>' . ($v !== '' ? $v : '-') . '</td>';
                        };
                        echo $ed_ch('c_obs', 3, 'c_min', 'c_max', 'C %')
                           . $ed_ch('mn_obs', 3, 'mn_min', 'mn_max', 'Mn %')
                           . $ed_ch('si_obs', 3, 'si_min', 'si_max', 'Si %')
                           . $ed_ch('p_obs', 3, 'p_min', 'p_max', 'P %')
                           . $ed_ch('s_obs', 3, 's_min', 's_max', 'S %');
                        if ($is_ss) echo $ed_ch('cr_obs', 2, 'cr_min', 'cr_max', 'Cr %') . $ed_ch('ni_obs', 2, 'ni_min', 'ni_max', 'Ni %');
                    } else { ?>
                    <td colspan="<?php echo $is_ss ? 7 : 5; ?>" class="c" style="font-style:italic; color:#334155;" data-pv-sec="TC" data-pv-err="Observed RM Chemical Composition missing (enter C/Mn/Si/P/S in Incoming RM QC)">Conforms to Grade <?php echo htmlspecialchars($ti['grade_name'] ?: $mat); ?> Specification (As per Raw Material Mill TC)</td>
                    <?php } ?>
                </tr>
            </tbody>
        </table>

        <!-- B. Physical & Mechanical Properties (Spool / Coil-Wise Tested Results) -->
        <div style="padding:5px 8px 3px; font-size:9.5px; font-weight:800; color:#0f172a; border-top:1px solid #0f172a; border-bottom:1px solid #cbd5e1; display:flex; justify-content:space-between;">
            <span>B. PHYSICAL &amp; MECHANICAL PROPERTIES (FINISHED <?php echo strtoupper(htmlspecialchars($ti['construction'] ?: 'STRAND/ROPE')); ?>)</span>
            <span style="font-weight:600; color:#334155;">Spec Applied: <?php echo htmlspecialchars($ti['spec_source']); ?></span>
        </div>
        <table class="items-tbl" style="margin-bottom:0;">
            <thead>
                <tr>
                    <th class="c" style="width:28px;">Sr</th>
                    <th style="width:66px;">Spool No.</th>
                    <th class="r" style="width:52px;">Wt (Kg)</th>
                    <th class="r" style="width:54px;">Len (m)</th>
                    <th class="c" style="width:36px;">Jnt</th>
                    <th class="r" style="width:56px;">Dia (mm)</th>
                    <th class="r" style="width:58px;">BL (kN)</th>
                    <th class="r" style="width:60px;">UTS (MPa)</th>
                    <th class="c" style="width:46px;">Elong%</th>
                    <th class="c" style="width:52px;">Lay (mm)</th>
                    <th class="c" style="width:46px;">Tor/Bnd</th>
                    <?php if (!$is_ss) { ?><th class="c" style="width:50px;">Zinc</th><?php } ?>
                    <th class="c" style="width:52px;">Surface</th>
                    <th class="c" style="width:46px;">Result</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($spec)) { ?>
                <tr style="border-bottom:1.2px solid #0f172a; font-size:9.5px;">
                    <td colspan="2" style="font-weight:800;">SPEC LIMIT</td>
                    <td class="r">-</td>
                    <td class="r">-</td>
                    <td class="c">0</td>
                    <td class="r" style="font-weight:700;"><?php echo number_format(floatval($spec['min_size']), 3) . '–' . number_format(floatval($spec['max_size']), 3); ?></td>
                    <td class="r" style="font-weight:700;">&ge;<?php echo number_format(floatval($spec['bl_min_kn']), 3); ?></td>
                    <td class="r" style="font-weight:700;"><?php echo number_format(floatval($spec['uts_min']), 0) . (floatval($spec['uts_max']) > 0 ? '–' . number_format(floatval($spec['uts_max']), 0) : '+'); ?></td>
                    <td class="c">&ge;<?php echo number_format(floatval($spec['elongation_min']), 1); ?>%</td>
                    <td class="c"><?php echo floatval($spec['lay_length_min']) > 0 ? (number_format(floatval($spec['lay_length_min']), 1) . '–' . number_format(floatval($spec['lay_length_max']), 1)) : '-'; ?></td>
                    <td class="c"><?php echo intval($spec['torsion_min']) . '/' . intval($spec['bend_min']); ?></td>
                    <?php if (!$is_ss) { ?><td class="c">&ge;<?php echo number_format(floatval($spec['zinc_coating_min']), 0); ?></td><?php } ?>
                    <td class="c">OK</td>
                    <td class="c" style="font-weight:700;">STD</td>
                </tr>
                <?php } ?>

                <?php if (empty($sps)) { ?>
                <tr>
                    <td colspan="<?php echo $is_ss ? 13 : 14; ?>" class="c" style="padding:10px; color:#334155; font-style:italic;">
                        Batch tested &amp; verified within above specification limits (No individual spool IDs attached on this dispatch line — pick spools in Dispatch Entry to list spool-wise readings).
                    </td>
                </tr>
                <?php } else {
                    $sp_i = 1;
                    $t_wt = 0.0; $t_len = 0.0; $t_jnt = 0;
                    $d_min = null; $d_max = null; $b_min = null; $b_max = null; $u_sum = 0.0; $u_cnt = 0;
                    foreach ($sps as $sp) {
                        $wt_v = floatval($sp['coil_weight']);
                        $ln_v = floatval(isset($sp['length_mtr']) ? $sp['length_mtr'] : 0);
                        $jn_v = intval(isset($sp['no_of_joints']) ? $sp['no_of_joints'] : 0);
                        $di_v = floatval($sp['finish_size']);
                        $bl_v = floatval($sp['breaking_load_kn']);
                        $ut_v = floatval($sp['uts']);
                        $t_wt += $wt_v; $t_len += $ln_v; $t_jnt += $jn_v;
                        if ($di_v > 0) { if ($d_min === null || $di_v < $d_min) $d_min = $di_v; if ($d_max === null || $di_v > $d_max) $d_max = $di_v; }
                        if ($bl_v > 0) { if ($b_min === null || $bl_v < $b_min) $b_min = $bl_v; if ($b_max === null || $bl_v > $b_max) $b_max = $bl_v; }
                        if ($ut_v > 0) { $u_sum += $ut_v; $u_cnt++; }
                ?>
                <?php
                $sp_tc_id = intval($sp['id'] ?? 0);
                $ed_sp = function($fld) use ($sp_tc_id, $is_email_mode) { return ($sp_tc_id > 0 && !$is_email_mode) ? ' contenteditable="true" data-inline-tbl="qc_test1" data-inline-id="' . $sp_tc_id . '" data-inline-field="' . $fld . '" title="Type to save to FG QC"' : ''; };
                $sa_dia = (!empty($spec) && (floatval($spec['min_size'] ?? 0) > 0 || floatval($spec['max_size'] ?? 0) > 0)) ? ' data-spec-label="Finish Dia (mm)" data-spec-min="' . floatval($spec['min_size']) . '" data-spec-max="' . floatval($spec['max_size']) . '" data-spec-sec="TC"' : '';
                $sa_bl  = (!empty($spec) && floatval($spec['bl_min_kn'] ?? 0) > 0) ? ' data-spec-label="Breaking Load (kN)" data-spec-min="' . floatval($spec['bl_min_kn']) . '" data-spec-max="" data-spec-sec="TC"' : '';
                $sa_uts = (!empty($spec) && floatval($spec['uts_min'] ?? 0) > 0) ? ' data-spec-label="UTS (MPa)" data-spec-min="' . floatval($spec['uts_min']) . '" data-spec-max="' . (floatval($spec['uts_max'] ?? 0) > 0 ? floatval($spec['uts_max']) : '') . '" data-spec-sec="TC"' : '';
                $sa_elo = (!empty($spec) && floatval($spec['elongation_min'] ?? 0) > 0) ? ' data-spec-label="Elongation %" data-spec-min="' . floatval($spec['elongation_min']) . '" data-spec-max="" data-spec-sec="TC"' : '';
                $sa_lay = (!empty($spec) && floatval($spec['lay_length_min'] ?? 0) > 0) ? ' data-spec-label="Lay Length (mm)" data-spec-min="' . floatval($spec['lay_length_min']) . '" data-spec-max="' . (floatval($spec['lay_length_max'] ?? 0) > 0 ? floatval($spec['lay_length_max']) : '') . '" data-spec-sec="TC"' : '';
                $sa_tor = (!empty($spec) && intval($spec['torsion_min'] ?? 0) > 0) ? ' data-spec-label="Torsion (turns)" data-spec-min="' . intval($spec['torsion_min']) . '" data-spec-max="" data-spec-sec="TC"' : '';
                $sa_bnd = (!empty($spec) && intval($spec['bend_min'] ?? 0) > 0) ? ' data-spec-label="Bend (nos)" data-spec-min="' . intval($spec['bend_min']) . '" data-spec-max="" data-spec-sec="TC"' : '';
                $sa_znc = (!empty($spec) && floatval($spec['zinc_coating_min'] ?? 0) > 0) ? ' data-spec-label="Zinc Coating (g/m2)" data-spec-min="' . floatval($spec['zinc_coating_min']) . '" data-spec-max="" data-spec-sec="TC"' : '';
                ?>
                <tr>
                    <td class="c"><?php echo $sp_i++; ?></td>
                    <td style="font-weight:800;"<?php echo $ed_sp('coil_no'); ?>><?php echo htmlspecialchars($sp['coil_no']); ?></td>
                    <td class="r"<?php echo $ed_sp('coil_weight'); ?>><?php echo number_format($wt_v, 2); ?></td>
                    <td class="r"<?php echo $ed_sp('length_mtr'); ?>><?php echo $ln_v > 0 ? number_format($ln_v, 0) : '-'; ?></td>
                    <td class="c"<?php echo $ed_sp('no_of_joints'); ?>><?php echo $jn_v; ?></td>
                    <td class="r" style="font-weight:700;"<?php echo $sa_dia; ?><?php echo ($di_v <= 0) ? ' data-pv-sec="TC" data-pv-err="Spool ' . htmlspecialchars($sp['coil_no']) . ': Finish Dia missing"' : ''; ?><?php echo $ed_sp('finish_size'); ?>><?php echo $di_v > 0 ? number_format($di_v, 3) : '-'; ?></td>
                    <td class="r" style="font-weight:800;"<?php echo $sa_bl; ?><?php echo ($bl_v <= 0) ? ' data-pv-sec="TC" data-pv-err="Spool ' . htmlspecialchars($sp['coil_no']) . ': Breaking Load (kN) missing"' : ''; ?><?php echo $ed_sp('breaking_load_kn'); ?>><?php echo $bl_v > 0 ? number_format($bl_v, 3) : '-'; ?></td>
                    <td class="r"<?php echo $sa_uts; ?><?php echo ($ut_v <= 0) ? ' data-pv-sec="TC" data-pv-warn="Spool ' . htmlspecialchars($sp['coil_no']) . ': UTS (MPa) missing"' : ''; ?><?php echo $ed_sp('uts'); ?>><?php echo $ut_v > 0 ? number_format($ut_v, 0) : '-'; ?></td>
                    <td class="c"<?php echo $sa_elo; ?><?php echo (floatval($sp['elongation_pct']) <= 0) ? ' data-pv-sec="TC" data-pv-warn="Spool ' . htmlspecialchars($sp['coil_no']) . ': Elongation % missing"' : ''; ?><?php echo $ed_sp('elongation_pct'); ?>><?php echo floatval($sp['elongation_pct']) > 0 ? number_format(floatval($sp['elongation_pct']), 1) . '%' : '-'; ?></td>
                    <td class="c"<?php echo $sa_lay; ?><?php echo (floatval($sp['lay_length']) <= 0) ? ' data-pv-sec="TC" data-pv-warn="Spool ' . htmlspecialchars($sp['coil_no']) . ': Lay Length missing"' : ''; ?><?php echo $ed_sp('lay_length'); ?>><?php echo floatval($sp['lay_length']) > 0 ? number_format(floatval($sp['lay_length']), 1) : '-'; ?></td>
                    <td class="c"<?php echo (intval($sp['torsion_test']) <= 0 && intval($sp['bend_test']) <= 0) ? ' data-pv-sec="TC" data-pv-warn="Spool ' . htmlspecialchars($sp['coil_no']) . ': Torsion/Bend missing"' : ''; ?>><?php if ($sp_tc_id > 0 && !$is_email_mode): ?><span<?php echo $sa_tor . $ed_sp('torsion_test'); ?>><?php echo intval($sp['torsion_test']); ?></span>/<span<?php echo $sa_bnd . $ed_sp('bend_test'); ?>><?php echo intval($sp['bend_test']); ?></span><?php else: ?><?php echo (intval($sp['torsion_test']) > 0 || intval($sp['bend_test']) > 0) ? (intval($sp['torsion_test']) . '/' . intval($sp['bend_test'])) : '-'; ?><?php endif; ?></td>
                    <?php if (!$is_ss) { ?><td class="c"<?php echo $sa_znc; ?><?php echo (floatval($sp['zinc_coating']) <= 0) ? ' data-pv-sec="TC" data-pv-warn="Spool ' . htmlspecialchars($sp['coil_no']) . ': Zinc coating missing"' : ''; ?><?php echo $ed_sp('zinc_coating'); ?>><?php echo floatval($sp['zinc_coating']) > 0 ? number_format(floatval($sp['zinc_coating']), 0) : '-'; ?></td><?php } ?>
                    <td class="c"<?php echo $ed_sp('surface_check'); ?>><?php echo htmlspecialchars($sp['surface_check'] ?: 'OK'); ?></td>
                    <td class="c" style="font-weight:800;"<?php echo $ed_sp('qc_decision'); ?>><?php echo strtoupper(htmlspecialchars($sp['qc_decision'] ?: 'PASS')); ?></td>
                </tr>
                <?php } ?>
                <tr class="tot-row" style="font-size:9.5px;">
                    <td colspan="2" class="r">Summary (<?php echo count($sps); ?> Spools):</td>
                    <td class="r"><?php echo number_format($t_wt, 2); ?></td>
                    <td class="r"><?php echo number_format($t_len, 0); ?></td>
                    <td class="c"><?php echo $t_jnt; ?></td>
                    <td class="r"><?php echo ($d_min !== null) ? (number_format($d_min, 3) . '–' . number_format($d_max, 3)) : '-'; ?></td>
                    <td class="r"><?php echo ($b_min !== null) ? (number_format($b_min, 3) . '–' . number_format($b_max, 3)) : '-'; ?></td>
                    <td class="r">Avg <?php echo $u_cnt > 0 ? number_format($u_sum / $u_cnt, 0) : '-'; ?></td>
                    <td colspan="<?php echo $is_ss ? 5 : 6; ?>" class="r">All Spools Conform to Specification</td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
        <?php } ?>

        <!-- Certification Declaration & 3-Column Signatory -->
        <div style="margin-top:auto;">
        <div style="padding:7px 10px; border-top:1.4px solid #0f172a; font-size:9.8px; line-height:1.4; color:#1e293b;">
            <strong>Quality Conformance Certification:</strong>
            We hereby certify that the finished Wire Rope / Strand material covered by this Test Certificate (<strong><?php echo htmlspecialchars($tc_cert_no); ?></strong>) against Invoice <strong>#<?php echo htmlspecialchars($inv_no_disp); ?></strong> has been manufactured from verified raw material, inspected, and tested on calibrated laboratory equipment and meets all chemical, dimensional, and mechanical requirements of the applicable specification.
        </div>
        <div style="display:table; width:100%; table-layout:fixed; border-top:1px solid #0f172a;">
            <div style="display:table-cell; width:33.33%; padding:28px 8px 6px; text-align:center; border-right:1px solid #0f172a; font-size:10px; font-weight:700;">
                Tested By<br><span style="font-weight:600; color:#475569;">(QC Inspector / Lab)</span>
            </div>
            <div style="display:table-cell; width:33.33%; padding:28px 8px 6px; text-align:center; border-right:1px solid #0f172a; font-size:10px; font-weight:700;">
                Verified By<br><span style="font-weight:600; color:#475569;">(QA / QC Incharge)</span>
            </div>
            <div style="display:table-cell; width:33.34%; padding:28px 8px 6px; text-align:center; font-size:10px; font-weight:700;">
                Authorised Signatory<br><span style="font-weight:600; color:#475569;">For <?php echo htmlspecialchars(!empty($comp['full_name']) ? $comp['full_name'] : 'MetalCore Industries'); ?></span>
            </div>
        </div>
        </div>
    </div>
</div>
<?php } ?>

<?php if ($is_email_mode) { ?>
<script src="<?php echo base_url('assets/js/html2pdf.bundle.min.js'); ?>"></script>
<script>
window.generateDispatchPdfsBase64 = function(safeInvNo, flags) {
    return new Promise(function(resolve, reject) {
        if (typeof window.html2pdf !== 'function') {
            reject(new Error('PDF engine not loaded yet. Please wait 1 second and try again.'));
            return;
        }
        var tasks = [];
        if (flags && flags.inc_invoice) {
            var elInv = document.getElementById('invoice_copy_sheet');
            if (elInv) tasks.push({ key: 'invoice', filename: 'Invoice_' + safeInvNo + '.pdf', el: elInv });
        }
        if (flags && flags.inc_packing) {
            var elPk = document.getElementById('packing_list_sheet');
            if (elPk) tasks.push({ key: 'packing', filename: 'Packing_List_' + safeInvNo + '.pdf', el: elPk });
        }
        if (flags && flags.inc_bobbins) {
            var elSp = document.getElementById('spool_annexure_sheet');
            if (elSp) tasks.push({ key: 'bobbins', filename: 'Spool_Details_' + safeInvNo + '.pdf', el: elSp });
        }
        if (flags && flags.inc_tc) {
            var elTc = document.getElementById('tc_certificate_sheet');
            if (elTc) tasks.push({ key: 'tc', filename: 'Test_Certificate_' + safeInvNo + '.pdf', el: elTc });
        }
        var results = [];
        function runNext(idx) {
            if (idx >= tasks.length) {
                resolve(results);
                return;
            }
            var t = tasks[idx];
            var opt = {
                margin: [4, 4, 4, 4],
                filename: t.filename,
                image: { type: 'jpeg', quality: 0.95 },
                html2canvas: { scale: 2, useCORS: true, logging: false, backgroundColor: '#ffffff', scrollY: 0, scrollX: 0 },
                jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' },
                pagebreak: { mode: ['css', 'legacy'] }
            };
            window.html2pdf().set(opt).from(t.el).outputPdf('datauristring').then(function(dataUri) {
                results.push({ key: t.key, filename: t.filename, base64: dataUri });
                runNext(idx + 1);
            }).catch(reject);
        }
        runNext(0);
    });
};
</script>
<?php } ?>
<?php
// ===== PRE-DESPATCH INSPECTION REPORT (PDIR — MCI-QMS-PDIR-01) =====
// Shows ONLY on ?copy=pdir, on default ?page_no=1 (All Copies), and in dispatch email mode!
$show_pdir_block = $is_email_mode ? true : ($active_copy_mode === 'all' || $pdir_only_mode);
if ($show_pdir_block) {
    $CI =& get_instance();
    $pdir_logo_raw = $comp['logo'] ?? ($company['logo'] ?? '');
    $pdir_logo = '';
    if (!empty($pdir_logo_raw)) {
        $pdir_logo = (stripos($pdir_logo_raw, 'http') === 0) ? $pdir_logo_raw : base_url(ltrim($pdir_logo_raw, '/'));
    } elseif (file_exists(FCPATH . 'pic/company/logo.png')) {
        $pdir_logo = base_url('pic/company/logo.png');
    } elseif (file_exists(FCPATH . 'pic/company/mci_logo.png')) {
        $pdir_logo = base_url('pic/company/mci_logo.png');
    }
    $pdir_comp_name = strtoupper(trim((string)($comp['full_name'] ?? $company['full_name'] ?? ($comp['short_name'] ?? $company['short_name'] ?? 'METALCORE INDUSTRIES'))));
    $pdir_comp_addr = trim((string)($comp['full_address'] ?? ($company['full_address'] ?? '')));
    $pdir_cust_name = trim((string)($c['name'] ?? $customer['name'] ?? ($inv['customer_name'] ?? '')));
    $pdir_inv_no    = trim((string)($inv_no_disp ?? ($inv['dispatch_no'] ?? ($inv['invoice_no'] ?? ''))));
    $pdir_dt_src    = (!empty($inv['entry_date']) && $inv['entry_date'] !== '0000-00-00') ? $inv['entry_date'] : ($inv['invoice_date'] ?? '');
    $pdir_inv_dt    = (!empty($pdir_dt_src) && $pdir_dt_src !== '0000-00-00') ? date('d-m-Y', strtotime($pdir_dt_src)) : date('d-m-Y');

    // Match FG standard from qc_spec1 by exact product_id first, then material_type + size
    $pdir_rows = !empty($rows) ? $rows : array();
    $pdir_first = !empty($pdir_rows[0]) ? $pdir_rows[0] : array();
    $pdir_pid   = intval($pdir_first['product_id'] ?? 0);
    $pdir_pname = trim((string)($pdir_first['product_name'] ?? ''));
    $pdir_gname = trim((string)($pdir_first['grade_name'] ?? ''));
    $pdir_item_mat = (stripos($pdir_pname, 'SS') !== false || strtoupper($pdir_gname) === 'G304') ? 'SS' : 'GI';
    $pdir_size  = 0.0;
    if (preg_match('/(\d+\.\d+)/', $pdir_pname, $sm)) $pdir_size = floatval($sm[1]);
    $pdir_item_cons = '';
    if (preg_match('/\(([^)]+)\)/', $pdir_pname, $cm)) $pdir_item_cons = str_replace(array(' ', '*'), array('', 'x'), trim($cm[1]));
    $pdir_spec = array();
    if ($CI->db->table_exists('qc_spec1')) {
        if ($pdir_pid > 0) {
            $pdir_spec = $CI->db->query("SELECT * FROM qc_spec1 WHERE product_type='FG' AND product_id = ? AND status = 'Active' ORDER BY id ASC LIMIT 1", array($pdir_pid))->row_array() ?: array();
        }
        if (empty($pdir_spec) && $pdir_size > 0) {
            $pdir_spec = $CI->db->query("SELECT * FROM qc_spec1 WHERE product_type='FG' AND UPPER(material_type) = ? AND ABS(size - ?) < 0.05 AND status = 'Active' ORDER BY (spec_code LIKE 'FG-PDIR-%') DESC, id ASC LIMIT 1", array($pdir_item_mat, $pdir_size))->row_array() ?: array();
        }
    }
    $pdir_sp_od = !empty($pdir_spec['size']) ? number_format(floatval($pdir_spec['size']), 2) . ' mm (-' . number_format(floatval($pdir_spec['min_tole'] ?? 0), 2) . '/+' . number_format(floatval($pdir_spec['max_tole'] ?? 0), 2) . ')' : ($pdir_size > 0 ? number_format($pdir_size, 2) . ' mm (As per Order)' : ($pdir_pname ?: 'As per Order'));
    $pdir_bl    = !empty($pdir_spec['bl_min_kgf']) && floatval($pdir_spec['bl_min_kgf']) > 0 ? number_format(floatval($pdir_spec['bl_min_kgf']), 0) . ' kgf Min.' : 'As per Std.';
    $pdir_cons  = !empty($pdir_spec['construction']) ? $pdir_spec['construction'] : ($pdir_item_cons ?: '—');
    $pdir_lay   = !empty($pdir_spec['lay_direction']) ? $pdir_spec['lay_direction'] : 'RH (Z)';
    $pdir_mat   = $pdir_item_mat . ($pdir_gname !== '' ? ' / ' . $pdir_gname : '');
    $pdir_rem   = !empty($pdir_spec['remarks']) ? $pdir_spec['remarks'] : '1 Bend OK / 2 Bend NG';
?>
<div class="inv-sheet" id="pdir_report_sheet" style="page-break-before:always; color:#111; font-family:'Segoe UI',Arial,sans-serif;<?php echo (!$pdir_only_mode && !$is_email_mode) ? ' display:none;' : ''; ?>">
    <div style="flex:1; display:flex; flex-direction:column;">
    <table style="width:100%; border-collapse:collapse; margin-bottom:10px;">
        <tr>
            <td style="border:1px solid #111; padding:6px 8px; width:32%; vertical-align:middle;">
                <div style="display:flex; align-items:center; gap:8px;">
                    <?php if ($pdir_logo !== ''): ?><img src="<?php echo htmlspecialchars($pdir_logo); ?>" alt="Logo" style="max-height:42px; max-width:72px; object-fit:contain; flex-shrink:0;" onerror="this.style.display='none'"><?php endif; ?>
                    <div style="line-height:1.25;">
                        <div style="font-weight:800; font-size:11px;"><?php echo htmlspecialchars($pdir_comp_name); ?></div>
                        <?php if ($pdir_comp_addr !== ''): ?><div style="font-size:7.8px; color:#475569;"><?php echo htmlspecialchars($pdir_comp_addr); ?></div><?php endif; ?>
                    </div>
                </div>
            </td>
            <td style="border:1px solid #111; padding:6px 8px; width:44%; text-align:center; vertical-align:middle;">
                <div style="font-size:15px; font-weight:800; letter-spacing:0.4px;">PRE-DESPATCH INSPECTION<br>REPORT (PDIR)</div>
            </td>
            <td style="border:1px solid #111; padding:6px 8px; width:24%; font-size:9.2px; line-height:1.45; vertical-align:middle;">
                <strong>Format No.:</strong> MCI-QMS-PDIR-01<br>
                <strong>Rev No.:</strong> 00<br>
                <strong>Invoice No.:</strong> <?php echo htmlspecialchars($pdir_inv_no); ?><br>
                <strong>Date:</strong> <?php echo htmlspecialchars($pdir_inv_dt); ?>
            </td>
        </tr>
    </table>
    <table style="width:100%; border-collapse:collapse; font-size:10px; margin-bottom:8px;">
        <tr>
            <td style="border:1px solid #334155; padding:4px 7px; background:#f8fafc;"><strong>Customer:</strong> <?php echo htmlspecialchars($pdir_cust_name); ?></td>
            <td style="border:1px solid #334155; padding:4px 7px; background:#f8fafc;"><strong>Part / Size:</strong> <?php echo htmlspecialchars($pdir_pname); ?></td>
            <td style="border:1px solid #334155; padding:4px 7px; background:#f8fafc;"><strong>Total Coils / Spools:</strong> <?php echo count($dispatched_spools); ?></td>
        </tr>
    </table>
    <table style="width:100%; border-collapse:collapse; font-size:9.8px; margin-bottom:10px;">
        <thead>
            <tr style="background:#e2e8f0;">
                <th style="border:1px solid #222; padding:5px; width:6%;">#</th>
                <th style="border:1px solid #222; padding:5px; width:22%; text-align:left;">Control Parameter</th>
                <th style="border:1px solid #222; padding:5px; width:26%;">Specification (FG Std)</th>
                <th style="border:1px solid #222; padding:5px; width:14%;">Method</th>
                <th style="border:1px solid #222; padding:5px; width:5%;">1</th>
                <th style="border:1px solid #222; padding:5px; width:5%;">2</th>
                <th style="border:1px solid #222; padding:5px; width:5%;">3</th>
                <th style="border:1px solid #222; padding:5px; width:5%;">4</th>
                <th style="border:1px solid #222; padding:5px; width:5%;">5</th>
                <th style="border:1px solid #222; padding:5px; width:7%;">Status</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $pdir_od_min = (!empty($pdir_spec['size'])) ? round(floatval($pdir_spec['size']) - floatval($pdir_spec['min_tole'] ?? 0), 3) : '';
            $pdir_od_max = (!empty($pdir_spec['size'])) ? round(floatval($pdir_spec['size']) + floatval($pdir_spec['max_tole'] ?? 0), 3) : '';
            $pdir_bl_min = (!empty($pdir_spec['bl_min_kgf']) && floatval($pdir_spec['bl_min_kgf']) > 0) ? floatval($pdir_spec['bl_min_kgf']) : '';
            $pdir_sa_od  = ($pdir_od_min !== '' || $pdir_od_max !== '') ? ' data-spec-label="PDIR Final Dia (mm)" data-spec-min="' . $pdir_od_min . '" data-spec-max="' . $pdir_od_max . '" data-spec-sec="PDIR"' : '';
            $pdir_sa_bl  = ($pdir_bl_min !== '') ? ' data-spec-label="PDIR Breaking Load (kgf)" data-spec-min="' . $pdir_bl_min . '" data-spec-max="" data-spec-sec="PDIR"' : '';
            ?>
            <tr><td style="border:1px solid #222;padding:5px;text-align:center;">1</td><td style="border:1px solid #222;padding:5px;"><strong>Final Diameter (O.D.)</strong></td><td style="border:1px solid #222;padding:5px;text-align:center;"><?php echo htmlspecialchars($pdir_sp_od); ?></td><td style="border:1px solid #222;padding:5px;text-align:center;">Micrometer</td>
                <?php for ($k=0;$k<5;$k++): $sp_p = isset($dispatched_spools[$k]) ? $dispatched_spools[$k] : null; $v = $sp_p ? ($sp_p['finish_size'] ?? '') : ''; $p_sid = $sp_p ? intval($sp_p['id'] ?? 0) : 0; ?><td style="border:1px solid #222;padding:5px;text-align:center;"<?php echo $pdir_sa_od; ?><?php if ($p_sid > 0 && !$is_email_mode) echo ' contenteditable="true" data-inline-tbl="qc_test1" data-inline-id="' . $p_sid . '" data-inline-field="finish_size" title="Type to save Dia"'; ?>><?php echo htmlspecialchars((string)$v); ?></td><?php endfor; ?>
                <td style="border:1px solid #222;padding:5px;text-align:center;font-weight:700;color:#15803d;">OK</td></tr>
            <tr><td style="border:1px solid #222;padding:5px;text-align:center;">2</td><td style="border:1px solid #222;padding:5px;"><strong>Material / Grade</strong></td><td style="border:1px solid #222;padding:5px;text-align:center;"><?php echo htmlspecialchars($pdir_mat); ?></td><td style="border:1px solid #222;padding:5px;text-align:center;">As Per TC</td>
                <td colspan="5" style="border:1px solid #222;padding:5px;text-align:center;">Conforms to Standard</td><td style="border:1px solid #222;padding:5px;text-align:center;font-weight:700;color:#15803d;">OK</td></tr>
            <tr><td style="border:1px solid #222;padding:5px;text-align:center;">3</td><td style="border:1px solid #222;padding:5px;"><strong>Construction</strong></td><td style="border:1px solid #222;padding:5px;text-align:center;"<?php if (!empty($pdir_spec['id']) && !$is_email_mode) echo ' contenteditable="true" data-inline-tbl="qc_spec1" data-inline-id="' . intval($pdir_spec['id']) . '" data-inline-field="construction" title="Type to save Construction"'; ?>><?php echo htmlspecialchars($pdir_cons); ?></td><td style="border:1px solid #222;padding:5px;text-align:center;">Count</td>
                <td colspan="5" style="border:1px solid #222;padding:5px;text-align:center;"><?php echo htmlspecialchars($pdir_cons); ?> Verified</td><td style="border:1px solid #222;padding:5px;text-align:center;font-weight:700;color:#15803d;">OK</td></tr>
            <tr><td style="border:1px solid #222;padding:5px;text-align:center;">4</td><td style="border:1px solid #222;padding:5px;"><strong>Lay Direction</strong></td><td style="border:1px solid #222;padding:5px;text-align:center;"<?php if (!empty($pdir_spec['id']) && !$is_email_mode) echo ' contenteditable="true" data-inline-tbl="qc_spec1" data-inline-id="' . intval($pdir_spec['id']) . '" data-inline-field="lay_direction" title="Type to save Lay Direction"'; ?>><?php echo htmlspecialchars($pdir_lay); ?></td><td style="border:1px solid #222;padding:5px;text-align:center;">Visual</td>
                <td colspan="5" style="border:1px solid #222;padding:5px;text-align:center;"><?php echo htmlspecialchars($pdir_lay); ?> Verified</td><td style="border:1px solid #222;padding:5px;text-align:center;font-weight:700;color:#15803d;">OK</td></tr>
            <tr><td style="border:1px solid #222;padding:5px;text-align:center;">5</td><td style="border:1px solid #222;padding:5px;"><strong>Breaking Load (kgf)</strong></td><td style="border:1px solid #222;padding:5px;text-align:center;"<?php echo (empty($pdir_spec) || empty($pdir_spec['bl_min_kgf']) || floatval($pdir_spec['bl_min_kgf']) <= 0) ? ' data-pv-sec="PDIR" data-pv-warn="FG spec BL Min missing in qc_spec1 for ' . htmlspecialchars($pdir_item_mat . ' ' . $pdir_size) . 'mm"' : ''; ?><?php if (!empty($pdir_spec['id']) && !$is_email_mode) echo ' contenteditable="true" data-inline-tbl="qc_spec1" data-inline-id="' . intval($pdir_spec['id']) . '" data-inline-field="bl_min_kgf" title="Type to save BL Min (kgf)"'; ?>><?php echo htmlspecialchars($pdir_bl); ?></td><td style="border:1px solid #222;padding:5px;text-align:center;">T.T.M.</td>
                <?php for ($k=0;$k<5;$k++): $sp_p = isset($dispatched_spools[$k]) ? $dispatched_spools[$k] : null; $v = $sp_p ? ($sp_p['breaking_load'] ?? '') : ''; $p_sid = $sp_p ? intval($sp_p['id'] ?? 0) : 0; $bl_miss = ($sp_p && floatval($v) <= 0); ?><td style="border:1px solid #222;padding:5px;text-align:center;"<?php echo $pdir_sa_bl; ?><?php echo $bl_miss ? ' data-pv-sec="PDIR" data-pv-err="Spool #' . ($k+1) . ': Breaking Load reading is 0 / missing"' : ''; ?><?php if ($p_sid > 0 && !$is_email_mode) echo ' contenteditable="true" data-inline-tbl="qc_test1" data-inline-id="' . $p_sid . '" data-inline-field="breaking_load" title="Type to save Breaking Load (kgf)"'; ?>><?php echo htmlspecialchars((string)$v); ?></td><?php endfor; ?>
                <td style="border:1px solid #222;padding:5px;text-align:center;font-weight:700;color:#15803d;">OK</td></tr>
            <tr><td style="border:1px solid #222;padding:5px;text-align:center;">6</td><td style="border:1px solid #222;padding:5px;"><strong>Waviness &amp; Appearance</strong></td><td style="border:1px solid #222;padding:5px;text-align:center;">1 Bend OK / 2 Bend NG • Smooth</td><td style="border:1px solid #222;padding:5px;text-align:center;">Gauge / Visual</td>
                <td colspan="5" style="border:1px solid #222;padding:5px;text-align:center;">No Crack / Damage / Burr</td><td style="border:1px solid #222;padding:5px;text-align:center;font-weight:700;color:#15803d;">OK</td></tr>
            <tr><td style="border:1px solid #222;padding:5px;text-align:center;">7</td><td style="border:1px solid #222;padding:5px;"><strong>Core / Outer Details</strong></td><td colspan="7" style="border:1px solid #222;padding:5px;font-size:9px;"<?php if (!empty($pdir_spec['id']) && !$is_email_mode) echo ' contenteditable="true" data-inline-tbl="qc_spec1" data-inline-id="' . intval($pdir_spec['id']) . '" data-inline-field="remarks" title="Type to save Remarks"'; ?>><?php echo htmlspecialchars($pdir_rem); ?></td><td style="border:1px solid #222;padding:5px;text-align:center;font-weight:700;color:#15803d;">OK</td></tr>
        </tbody>
    </table>
    <table style="width:100%; border-collapse:collapse; margin-top:auto; font-size:10px; font-weight:700;">
        <tr>
            <td style="border:1px solid #222; padding:8px; width:50%; height:58px; vertical-align:top;">Checked By (QA / QC Inspector)</td>
            <td style="border:1px solid #222; padding:8px; width:50%; height:58px; vertical-align:top;">Approved By (For <?php echo htmlspecialchars($pdir_comp_name); ?>)</td>
        </tr>
    </table>
    </div>
    <div class="last-note">This is a Computer Generated Pre-Despatch Inspection Report &bull; <?php echo htmlspecialchars($pdir_comp_name); ?></div>
</div>
<?php } ?>
<?php if (!$is_email_mode) { ?>
<div class="erp-inline-toast" id="erpInlineToast"></div>
<div class="erp-spec-pill" id="erpSpecPill"></div>
<script>
(function() {
    var toastTimer = null;
    function showToast(msg, ok) {
        var t = document.getElementById('erpInlineToast');
        if (!t) return;
        t.style.background = ok ? '#15803d' : '#b91c1c';
        t.textContent = msg;
        t.style.display = 'block';
        if (toastTimer) clearTimeout(toastTimer);
        toastTimer = setTimeout(function() { t.style.display = 'none'; }, 1800);
    }

    function specRangeText(minS, maxS) {
        if (minS !== '' && maxS !== '') return minS + ' – ' + maxS;
        if (minS !== '') return '≥ ' + minS;
        if (maxS !== '') return '≤ ' + maxS;
        return '';
    }

    function evaluateSpecCell(el) {
        if (!el || !el.hasAttribute('data-spec-label')) return null;
        var lbl  = el.getAttribute('data-spec-label') || 'Spec';
        var sec  = el.getAttribute('data-spec-sec') || 'SPEC';
        var minS = el.getAttribute('data-spec-min') || '';
        var maxS = el.getAttribute('data-spec-max') || '';
        var raw  = (el.textContent || '').replace(/[^0-9.\-]/g, '').trim();
        var hasMin = (minS !== '' && !isNaN(parseFloat(minS)));
        var hasMax = (maxS !== '' && !isNaN(parseFloat(maxS)));
        var rangeTxt = specRangeText(minS, maxS);

        el.classList.remove('erp-spec-ok', 'erp-spec-fail');
        if (raw === '' || isNaN(parseFloat(raw))) {
            return { state: 'empty', lbl: lbl, range: rangeTxt, val: '' };
        }
        var num = parseFloat(raw);
        var pass = true;
        if (hasMin && num < parseFloat(minS)) pass = false;
        if (hasMax && num > parseFloat(maxS)) pass = false;

        if (pass) {
            el.classList.add('erp-spec-ok');
            el.removeAttribute('data-pv-err');
            el.removeAttribute('data-pv-warn');
            el.classList.remove('erp-pv-err', 'erp-pv-warn');
            return { state: 'ok', lbl: lbl, range: rangeTxt, val: raw };
        } else {
            el.classList.add('erp-spec-fail');
            el.setAttribute('data-pv-sec', sec);
            el.setAttribute('data-pv-err', lbl + ': ' + raw + ' out of spec (' + rangeTxt + ')');
            return { state: 'fail', lbl: lbl, range: rangeTxt, val: raw };
        }
    }

    function showSpecPill(el) {
        var pill = document.getElementById('erpSpecPill');
        if (!pill) return;
        if (!el || !el.hasAttribute('data-spec-label')) {
            pill.style.display = 'none';
            return;
        }
        var res = evaluateSpecCell(el);
        if (!res || !res.range) { pill.style.display = 'none'; return; }
        pill.className = 'erp-spec-pill' + (res.state === 'ok' ? ' ok' : (res.state === 'fail' ? ' fail' : ''));
        var statusTxt = res.state === 'ok' ? '  ✓ PASS' : (res.state === 'fail' ? '  ✗ OUT OF SPEC' : '');
        pill.textContent = 'Spec • ' + res.lbl + ': ' + res.range + (res.val !== '' ? ('  |  Value: ' + res.val) : '') + statusTxt;
        pill.style.display = 'block';
    }

    function evaluateAllSpecs() {
        document.querySelectorAll('[data-spec-label]').forEach(function(el) {
            evaluateSpecCell(el);
        });
    }

    var saveUrl = '<?php echo base_url("index.php/Dispatch/save_print_inline_edit"); ?>';
    var timers = {};
    function saveCell(el) {
        var tbl = el.getAttribute('data-inline-tbl');
        var id  = el.getAttribute('data-inline-id');
        var fld = el.getAttribute('data-inline-field');
        var val = (el.textContent || '').replace(/\s+/g, ' ').trim();
        var fd = new FormData();
        fd.append('table', tbl);
        fd.append('id', id);
        fd.append('field', fld);
        fd.append('value', val);
        fetch(saveUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
            .then(function(r) { return r.json(); })
            .then(function(res) {
                if (res && res.status === 'ok') {
                    showToast('✓ Saved', true);
                    if (el.hasAttribute('data-spec-label')) {
                        evaluateSpecCell(el);
                    } else {
                        var numV = parseFloat((val || '').replace(/[^0-9.\-]/g, ''));
                        if ((val !== '' && val !== '-') && (!isNaN(numV) ? numV > 0 : true)) {
                            el.removeAttribute('data-pv-err');
                            el.removeAttribute('data-pv-warn');
                            el.classList.remove('erp-pv-err', 'erp-pv-warn');
                        }
                    }
                    if (window.erpRunPrintValidation) window.erpRunPrintValidation();
                } else {
                    showToast((res && res.message) ? res.message : 'Save failed', false);
                }
            })
            .catch(function() { showToast('Network error', false); });
    }

    document.querySelectorAll('[data-inline-tbl]').forEach(function(el) {
        var key = el.getAttribute('data-inline-tbl') + '_' + el.getAttribute('data-inline-id') + '_' + el.getAttribute('data-inline-field');
        el.addEventListener('focus', function() { showSpecPill(el); });
        el.addEventListener('input', function() {
            if (el.hasAttribute('data-spec-label')) {
                evaluateSpecCell(el);
                showSpecPill(el);
            }
            if (timers[key]) clearTimeout(timers[key]);
            timers[key] = setTimeout(function() { saveCell(el); }, 650);
        });
        el.addEventListener('blur', function() {
            var pill = document.getElementById('erpSpecPill');
            if (pill) pill.style.display = 'none';
            if (timers[key]) { clearTimeout(timers[key]); delete timers[key]; }
            saveCell(el);
        });
        el.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') { e.preventDefault(); el.blur(); }
        });
    });

    evaluateAllSpecs();
    if (window.erpRunPrintValidation) window.erpRunPrintValidation();
})();
</script>
<?php $this->load->view('main/print_validator'); } ?>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
