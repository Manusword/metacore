<?php
/**
 * Metalcore ERP — Complete End-to-End Connected Wire Rope & Strand Test Dataset Seeder
 * Covers ALL 16 Departments & 80+ Transactional Tables with 100% Finish-to-RM Traceability!
 * Safe & idempotent: wipes transactional tables first, preserves all Masters/BOMs/Specs/Menus/AI settings,
 * then inserts a fully linked factory cycle:
 *   Quotation -> PI -> Customer Schedule -> Production Plan -> Indent -> PO -> Gate Vehicle -> GRN Invoice
 *   -> Incoming RM QC -> Store Stock -> Store Issue to WIP -> RGP/NRGP -> Production Entry -> Rewinding
 *   -> Scrap & Scrap Sale -> Spool QC -> Red Bin + 5-Why -> Dispatch Invoice + E-Way/IRN + Reels
 *   -> Sales Return -> CAPA + 6M Fishbone + 5-Why -> Breakdown + 5-Why -> PM -> Energy Meter -> AMC
 *   -> Tooling -> Calibration MSA -> HR Attendance & Applications -> Skill Matrix & Training
 *   -> Double-Entry Accounts & Cashbook & Costing -> ISO 5S/Safety/Fire/Kaizen/Audits/Risks/Feedback
 *   -> MOM/Tasks/Reminders -> DWM Checklist Logs -> IoT Scale & PLC Shift Telemetry.
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');
date_default_timezone_set('Asia/Kolkata');

$db = new mysqli('localhost', 'root', '', 'metalcore');
if ($db->connect_error) {
    die("DB Connection failed: " . $db->connect_error . "\n");
}
$db->set_charset('utf8mb4');

// Ensure erp_fishbone & erp_why_why exist
$db->query("
    CREATE TABLE IF NOT EXISTS `erp_why_why` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `company_id` INT(11) NOT NULL DEFAULT 1,
        `source_type` VARCHAR(30) NOT NULL DEFAULT 'general',
        `source_id` INT(11) NOT NULL DEFAULT 0,
        `problem_title` VARCHAR(255) NOT NULL DEFAULT '',
        `entry_date` DATE NULL,
        `dept` VARCHAR(60) NOT NULL DEFAULT 'Quality',
        `mc_or_item` VARCHAR(180) NOT NULL DEFAULT '',
        `why1` TEXT NULL, `why2` TEXT NULL, `why3` TEXT NULL, `why4` TEXT NULL, `why5` TEXT NULL,
        `root_cause` TEXT NULL, `countermeasure` TEXT NULL,
        `responsibility` VARCHAR(100) NOT NULL DEFAULT '',
        `target_date` DATE NULL,
        `status` VARCHAR(20) NOT NULL DEFAULT 'Open',
        `updated_by` VARCHAR(100) NOT NULL DEFAULT '',
        `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uniq_ww` (`company_id`, `source_type`, `source_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

$db->query("
    CREATE TABLE IF NOT EXISTS `erp_fishbone` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `company_id` INT(11) NOT NULL DEFAULT 1,
        `capa_id` INT(11) NOT NULL DEFAULT 0,
        `effect_title` VARCHAR(255) NOT NULL DEFAULT '',
        `entry_date` DATE NULL,
        `mc_or_item` VARCHAR(180) NOT NULL DEFAULT '',
        `man_causes` TEXT NULL, `machine_causes` TEXT NULL, `material_causes` TEXT NULL,
        `method_causes` TEXT NULL, `measurement_causes` TEXT NULL, `env_causes` TEXT NULL,
        `suspected_root` TEXT NULL,
        `updated_by` VARCHAR(100) NOT NULL DEFAULT '',
        `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uniq_fb` (`company_id`, `capa_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

// 1. Run clean transactional wipe first so IDs & balances are deterministic
$wipe_sql = file_get_contents(__DIR__ . '/wipe_transactional_data.sql');
foreach (explode(';', $wipe_sql) as $stmt) {
    $stmt = trim(preg_replace('/^\s*--.*$/m', '', $stmt));
    if ($stmt !== '') {
        if (!$db->query($stmt)) {
            echo "[WARN wipe] " . $db->error . " | $stmt\n";
        }
    }
}

// Helper: insert associative array into table and return insert_id
function ins(mysqli $db, string $table, array $row): int {
    $cols = [];
    $vals = [];
    foreach ($row as $k => $v) {
        $cols[] = "`$k`";
        if ($v === null) {
            $vals[] = "NULL";
        } else {
            $vals[] = "'" . $db->real_escape_string((string)$v) . "'";
        }
    }
    $sql = "INSERT INTO `$table` (" . implode(',', $cols) . ") VALUES (" . implode(',', $vals) . ")";
    if (!$db->query($sql)) {
        throw new RuntimeException("SQL Error on `$table`: " . $db->error . "\nSQL: $sql");
    }
    return (int)$db->insert_id;
}

$cid   = 1;
$today = date('Y-m-d');
$d_m5  = date('Y-m-d', strtotime('-5 days'));
$d_m4  = date('Y-m-d', strtotime('-4 days'));
$d_m3  = date('Y-m-d', strtotime('-3 days'));
$d_m2  = date('Y-m-d', strtotime('-2 days'));
$d_m1  = date('Y-m-d', strtotime('-1 day'));
$d_p5  = date('Y-m-d', strtotime('+5 days'));
$d_p15 = date('Y-m-d', strtotime('+15 days'));
$d_p30 = date('Y-m-d', strtotime('+30 days'));
$d_p90 = date('Y-m-d', strtotime('+90 days'));
$d_p365= date('Y-m-d', strtotime('+365 days'));
$now   = date('Y-m-d H:i:s');

// Ensure friendly names on auto-created customer/supplier ledgers if NULL
$db->query("UPDATE acc_ledgers SET name='KEEPCODING (Supplier)' WHERE id=304 AND (name IS NULL OR name='')");
$db->query("UPDATE acc_ledgers SET name='Abc Industrial Ropes (Customer)' WHERE id=306 AND (name IS NULL OR name='')");
$db->query("UPDATE acc_ledgers SET name='XYZ Engineering (Customer)' WHERE id=307 AND (name IS NULL OR name='')");
$db->query("UPDATE acc_ledgers SET name='Shree Balaji Fine Wires Pvt. Ltd.' WHERE id=308 AND (name IS NULL OR name='')");

/* =========================================================================
 * A. CRM QUOTATION, PROFORMA INVOICE & CUSTOMER ORDER SCHEDULES
 * ========================================================================= */
$qt_id = ins($db, 'erp_quotations', [
    'company_id'     => $cid,
    'quote_no'       => 'QT-2026-001',
    'quote_date'     => $d_m5,
    'valid_until'    => $d_p15,
    'customer_id'    => 1,
    'customer_name'  => 'Abc',
    'customer_gst'   => '07AABCA1234D1Z5',
    'contact_person' => 'Rakesh Gupta',
    'contact_phone'  => '9929947074',
    'enquiry_ref'    => 'ENQ-WR-108',
    'payment_terms'  => '30 Days Net',
    'delivery_terms' => 'Ex-Works Khushkhera',
    'freight_terms'  => 'To Pay',
    'subtotal'       => 271500.00,
    'gst_pct'        => 18.00,
    'gst_amount'     => 48870.00,
    'grand_total'    => 320370.00,
    'status'         => 'Converted',
    'followup_date'  => $d_m4,
    'converted_schedule_ids' => '1',
    'remarks'        => 'Approved quotation for 3.00mm 7x7 GI Rope & 1.50mm 1x19 SS Strand',
    'created_by'     => 'admin',
    'created_at'     => $now,
]);
ins($db, 'erp_quotation_items', [
    'quotation_id' => $qt_id,
    'product_id'   => 15,
    'product_name' => '3.00 mm Rope (7x7) GI',
    'grade_name'   => '62A',
    'construction' => '7x7',
    'qty_kg'       => 1000.00,
    'cost_per_kg'  => 128.50,
    'rate_per_kg'  => 168.00,
    'line_total'   => 168000.00,
    'margin_pct'   => 23.51,
    'item_notes'   => 'RHRL Lay, Wooden Spools 250 Kg each',
]);
ins($db, 'erp_quotation_items', [
    'quotation_id' => $qt_id,
    'product_id'   => 6,
    'product_name' => '1.50 mm Strand (1x19) SS',
    'grade_name'   => 'G304',
    'construction' => '1x19',
    'qty_kg'       => 300.00,
    'cost_per_kg'  => 262.00,
    'rate_per_kg'  => 345.00,
    'line_total'   => 103500.00,
    'margin_pct'   => 24.06,
    'item_notes'   => 'Bright finish G304',
]);

$pi_id = ins($db, 'erp_proforma_invoices', [
    'company_id'       => $cid,
    'pi_no'            => 'PI-2026-001',
    'pi_date'          => $d_m4,
    'valid_until'      => $d_p15,
    'quotation_id'     => $qt_id,
    'quotation_no'     => 'QT-2026-001',
    'customer_id'      => 1,
    'customer_name'    => 'Abc',
    'customer_gst'     => '07AABCA1234D1Z5',
    'customer_address' => 'Plot No 123, Industrial Area, Delhi',
    'customer_po_ref'  => 'CPO-ABC-2601',
    'payment_terms'    => '25% Advance, Balance 30 Days',
    'delivery_terms'   => 'Within 7 Days',
    'subtotal'         => 271500.00,
    'gst_pct'          => 18.00,
    'gst_amount'       => 48870.00,
    'grand_total'      => 320370.00,
    'advance_received' => 80000.00,
    'advance_date'     => $d_m4,
    'advance_mode'     => 'NEFT',
    'advance_ref'      => 'UTR202612269912',
    'status'           => 'Advance Received',
    'remarks'          => 'Advance confirmed in SBI A/c',
    'created_by'       => 'admin',
    'created_at'       => $now,
]);
ins($db, 'erp_proforma_items', [
    'pi_id'        => $pi_id,
    'product_id'   => 15,
    'product_name' => '3.00 mm Rope (7x7) GI',
    'grade_name'   => '62A',
    'hsn_code'     => '7312',
    'qty_kg'       => 1000.00,
    'rate_per_kg'  => 168.00,
    'line_total'   => 168000.00,
]);
ins($db, 'erp_proforma_items', [
    'pi_id'        => $pi_id,
    'product_id'   => 6,
    'product_name' => '1.50 mm Strand (1x19) SS',
    'grade_name'   => 'G304',
    'hsn_code'     => '7312',
    'qty_kg'       => 300.00,
    'rate_per_kg'  => 345.00,
    'line_total'   => 103500.00,
]);

// Customer Order Schedule #1 (partially dispatched 500 Kg, 500 Kg ready/remaining + 300 Kg SS strand)
$sch1_id = ins($db, 'customer_schedule', [
    'schedule_save_date' => $d_m4,
    'customer_id'        => 1,
    'customer_po'        => 'CPO-ABC-2601',
    'actual_month'       => date('F Y'),
    'customer_po_date'   => $d_m4,
    'type_of_bill'       => 'GST Invoice',
    'discount_offer'     => '0',
    'remarks'            => 'Priority Wire Rope & SS Strand Order',
    'stage'              => 1,
    'sch_edit'           => 0,
    'total_amt'          => '271500',
    'status'             => 'Active',
    'plan_remarks'       => 'Linked to PLN-2026-001 & PLN-2026-002',
    'save_by'            => '1',
    'save_date'          => $now,
    'update_by'          => '1',
    'update_date'        => $now,
    'supply'             => 0,
    'priority'           => 'High',
]);
$sch1_d1 = ins($db, 'customer_schedule_details', [
    'schedule_id'   => $sch1_id,
    'customer_id'   => 1,
    'product_id'    => 15,
    'product_grade' => '1', // 62A
    'rate'          => '168.00',
    'forecast_qty'  => '1000.00',
    'order_qty'     => '1000.00',
    'order_mtr'     => 28167.00,
    'unit'          => 'Kg',
    'amt'           => '168000.00',
    'from_date'     => $d_m4,
    'to_date'       => $d_p5,
    'send_qty'      => '500.00', // 500 Kg dispatched below, 500 Kg balance
    'send_amt'      => '84000.00',
    'stage'         => 1,
    'oil'           => 'Light Oil',
    'proremarks'    => '7x7 RHRL 3.00mm GI 62A on Wooden Reels',
    'plan_remarks'  => 'PLN-2026-001',
    'save_by'       => '1',
    'save_date'     => $now,
    'update_by'     => '1',
    'update_date'   => $now,
    'priority'      => 'High',
    'packing_type'  => 'Wooden Reel',
]);
$sch1_d2 = ins($db, 'customer_schedule_details', [
    'schedule_id'   => $sch1_id,
    'customer_id'   => 1,
    'product_id'    => 6,
    'product_grade' => '103', // G304
    'rate'          => '345.00',
    'forecast_qty'  => '300.00',
    'order_qty'     => '300.00',
    'order_mtr'     => 27308.00,
    'unit'          => 'Kg',
    'amt'           => '103500.00',
    'from_date'     => $d_m4,
    'to_date'       => $d_p15,
    'send_qty'      => '0.00',
    'send_amt'      => '0.00',
    'stage'         => 1,
    'oil'           => 'Dry Bright',
    'proremarks'    => '1x19 SS G304 1.50mm Strand',
    'plan_remarks'  => 'PLN-2026-002',
    'save_by'       => '1',
    'save_date'     => $now,
    'update_by'     => '1',
    'update_date'   => $now,
    'priority'      => 'Normal',
    'packing_type'  => 'Plastic Spool',
]);

/* =========================================================================
 * B. PRODUCTION PLANS & PLAN-ORDER MAP
 * ========================================================================= */
$plan1_id = ins($db, 'production_plan', [
    'plan_code'            => 'PLN-2026-001',
    'order_ref'            => 'CPO-ABC-2601',
    'mc_id'                => '14', // 250/6 TS-01 Rope Closer
    'in_product_id'        => 66,
    'out_product_id'       => 15,   // 3.00 mm Rope (7x7) GI
    'design_id'            => 29,   // BOM-300-7X7-GI
    'size'                 => '3.00',
    'tolerance'            => '0.10',
    'min_size'             => '2.95',
    'max_size'             => '3.10',
    'grade_id'             => 1,    // 62A
    'target_qty'           => 1000.00,
    'qty_unit'             => 'Kg',
    'target_mtrs'          => 28167.00,
    'produced_qty'         => 768.00,
    'produced_mtrs'        => 21632.00,
    'target_speed'         => 22.00,
    'customer_name'        => 'Abc',
    'customer_id'          => 1,
    'due_date'             => $d_p5,
    'plan_shift'           => 'Shift A',
    'priority'             => 'High',
    'item_category'        => 'Wire Rope',
    'operation'            => 'Rope Closing',
    'material_grade'       => '62A',
    'construction'         => '7x7',
    'spec_label'           => '3.00 mm Rope (7x7) GI 62A',
    'input_wire_dia'       => '0.370 / 0.325',
    'wire_count'           => 49,
    'wt_mt'                => 35.503,
    'mc_speed'             => 650.00,
    'pitch'                => 22.00,
    'line_speed'           => 14.30,
    'mc_capacity'          => 380.00,
    'shift_hours'          => 12.00,
    'shift_target_100'     => 380.00,
    'lay_length'           => '22 mm',
    'lay_direction'        => 'RHRL',
    'uts_req'              => '1770 N/mm2',
    'breaking_load_req'    => '5.90 kN Min',
    'other_demand'         => '250 Kg per Wooden Reel',
    'plan_order'           => 1,
    'status'               => 'In Progress',
    'save_by'              => '1',
    'save_date'            => $now,
    'update_by'            => '1',
    'update_date'          => $now,
    'dia'                  => '3.00',
    'spool_coil'           => 'Wooden Reel',
    'spool_length'         => '7000 Mtr',
    'process_stage'        => 'Rope Closing',
    'stage_spooling'       => 'Done',
    'stage_stranding'      => 'Done',
    'stage_closing'        => 'Running',
    'stage_rewinding'      => 'Running',
    'stage_qc'             => 'Running',
    'plan_source'          => 'Customer Order',
    'schedule_detail_ids'  => (string)$sch1_d1,
    'lot_no'               => 'HEAT-GI370-26A,HEAT-GI325-26A',
    'zinc_req'             => 60.00,
    'rm_stock_kg'          => 1500.00,
    'sample_test_date'     => $d_m2,
    'sample_test_status'   => 'OK',
]);
ins($db, 'plan_order_map', [
    'plan_id'             => $plan1_id,
    'schedule_id'         => $sch1_id,
    'schedule_details_id' => $sch1_d1,
    'allocated_qty'       => 1000.00,
    'save_date'           => $now,
]);

$plan2_id = ins($db, 'production_plan', [
    'plan_code'            => 'PLN-2026-002',
    'order_ref'            => 'CPO-ABC-2601',
    'mc_id'                => '12', // 165/12 TS-01 Stranding
    'in_product_id'        => 17,   // SS 0.30 G304
    'out_product_id'       => 6,    // 1.50 mm Strand (1x19) SS
    'design_id'            => 53,   // BOM-150-1X19-SS
    'size'                 => '1.50',
    'tolerance'            => '0.05',
    'min_size'             => '1.47',
    'max_size'             => '1.55',
    'grade_id'             => 103,  // G304
    'target_qty'           => 300.00,
    'qty_unit'             => 'Kg',
    'target_mtrs'          => 27308.00,
    'produced_qty'         => 220.00,
    'produced_mtrs'        => 20025.00,
    'target_speed'         => 14.00,
    'customer_name'        => 'Abc',
    'customer_id'          => 1,
    'due_date'             => $d_p15,
    'plan_shift'           => 'Shift A',
    'priority'             => 'Normal',
    'item_category'        => 'Wire Strand',
    'operation'            => 'Stranding',
    'material_grade'       => 'G304',
    'construction'         => '1x19',
    'spec_label'           => '1.50 mm Strand (1x19) SS G304',
    'input_wire_dia'       => '0.300',
    'wire_count'           => 19,
    'wt_mt'                => 10.986,
    'mc_speed'             => 800.00,
    'pitch'                => 14.00,
    'line_speed'           => 11.20,
    'mc_capacity'          => 145.00,
    'shift_hours'          => 12.00,
    'shift_target_100'     => 145.00,
    'lay_length'           => '14 mm',
    'lay_direction'        => 'RH',
    'uts_req'              => '1960 N/mm2',
    'breaking_load_req'    => '2.25 kN Min',
    'plan_order'           => 2,
    'status'               => 'In Progress',
    'save_by'              => '1',
    'save_date'            => $now,
    'update_by'            => '1',
    'update_date'          => $now,
    'dia'                  => '1.50',
    'spool_coil'           => 'Plastic Spool',
    'spool_length'         => '10000 Mtr',
    'process_stage'        => 'Stranding',
    'stage_spooling'       => 'Done',
    'stage_stranding'      => 'Running',
    'stage_closing'        => 'N/A',
    'stage_rewinding'      => 'Pending',
    'stage_qc'             => 'Running',
    'plan_source'          => 'Customer Order',
    'schedule_detail_ids'  => (string)$sch1_d2,
    'lot_no'               => 'HEAT-SS304-26A',
    'rm_stock_kg'          => 500.00,
    'sample_test_date'     => $d_m1,
    'sample_test_status'   => 'OK',
]);
ins($db, 'plan_order_map', [
    'plan_id'             => $plan2_id,
    'schedule_id'         => $sch1_id,
    'schedule_details_id' => $sch1_d2,
    'allocated_qty'       => 300.00,
    'save_date'           => $now,
]);

/* =========================================================================
 * C. PURCHASE INDENT, PO (STAGE 4 DIRECT APPROVED + STAGE 1 PENDING), GATE & GRN
 * ========================================================================= */
ins($db, 'erp_purchase_indents', [
    'company_id'   => $cid,
    'indent_no'    => 'IND-2026-001',
    'indent_date'  => $d_m5,
    'department'   => 'Production',
    'requested_by' => 'Manu Sharma',
    'product_id'   => 66,
    'product_name' => 'GI 0.325 62A',
    'grade_name'   => '62A',
    'req_qty'      => 1200.00,
    'unit_name'    => 'Kg',
    'needed_by'    => $d_m3,
    'priority'     => 'Urgent',
    'status'       => 'PO Created',
    'linked_po_no' => 'PO/25-26/0001',
    'remarks'      => 'Required for PLN-2026-001 (3.00mm 7x7 GI Rope)',
    'created_at'   => $now,
]);

// PO #1: Approved Stage 4 (bypassed Stage 11 per project rules!)
// 600 Kg GI 0.370 62A @ 96 = 57,600 | 1,200 Kg GI 0.325 62A @ 100 = 1,20,000 | 500 Kg SS 0.30 G304 @ 235 = 1,17,500 => Subtotal 2,95,100 + 18% IGST 53,118 = 3,48,218
$po1_id = ins($db, 'po_entry', [
    'po_no'                  => 'PO/25-26/0001',
    'po_type'                => 'Raw Material',
    'po_date'                => $d_m5,
    'po_validity'            => $d_p15,
    'quotation_ref'          => 'SBFW-QT-88',
    'quotation_date'         => $d_m5,
    'indent_ref'             => 'IND-2026-001',
    'com_gst'                => '08EQPPS1250F1ZL',
    'com_email'              => 'purchase@metalcore.in',
    'supplier_id'            => 2,
    's_name'                 => 'Shree Balaji Fine Wires Pvt. Ltd.',
    's_address'              => 'Plot 42, Sector 24 Industrial Area',
    's_city'                 => 'Faridabad, Haryana',
    's_person_name'          => 'Suresh Agarwal',
    's_person_mob'           => '0129-4028810',
    's_email'                => 'sales@shreebalajifinewires.in',
    'total_old'              => '295100.00',
    'dis_per'                => '0',
    'dis_amt'                => '0.00',
    'total'                  => '295100.00',
    'ffc_charge'             => '0',
    'ffc_gst_per'            => '0',
    'ffc_gst_amt'            => '0',
    'ffc_amt'                => '0',
    'gst_type'               => 'IGST',
    'gstval'                 => '18',
    'gstcharge'              => '53118.00',
    'sgst_total'             => 0.00,
    'cgst_total'             => 0.00,
    'igst_total'             => 53118.00,
    'gstval2'                => '0',
    'gstcharge2'             => '0',
    'gstval3'                => '0',
    'gstcharge3'             => '0',
    'roundoff'               => '0.00',
    'amount_word'            => 'Three Lakh Forty Eight Thousand Two Hundred Eighteen Rupees Only',
    'grandtotal'             => '348218.00',
    'del_schedule'           => 'Immediate within 2 days',
    'expected_delivery_date' => $d_m3,
    'payment_terms'          => '30 Days Credit',
    'del_place'              => 'Metalcore Industries, RIICO Khushkhera',
    'mod_of_dis'             => 'By Road Tempo',
    'remarks'                => 'Mill TC & Heat No tag mandatory on every coil',
    'terms_conditions'       => 'IS-4454 standard wire tolerance & zinc coating required.',
    'loading_charge'         => '0',
    'mtc_required'           => 'Yes',
    'stage'                  => '4', // Direct Approved Stage 4 (never 11)
    'created_by'             => '1',
    'created_date'           => $d_m5,
    'dept_aproved_by'        => '1',
    'dept_aproved_date'      => $now,
    'aproved_by'             => '1',
    'aproved_date'           => $now,
    'reject_by'              => '',
    'reject_date'            => '0000-00-00',
    'mail_send_by'           => '1',
    'mail_send_date'         => $d_m5,
    'comment'                => 'Approved directly to Stage 4',
    'text_edited'            => 0,
    'out_print_option_set'   => 0,
    'no_of_page'             => '1',
    'status'                 => 'Active',
    'save_by'                => '1',
    'save_date'              => $d_m5,
    'update_by'              => '1',
    'update_date'            => $d_m5,
    'order_by'               => 'Manu Sharma',
    'department'             => 'Purchase',
    'mc_no'                  => '0',
    'pcc_img_status'         => 0,
    'pcc_img'                => '',
    'invoice_entry_disable'  => 0,
]);
$po1_d1 = ins($db, 'po_entry_details', [
    'po_entry_id'  => $po1_id,
    'po_no'        => 'PO/25-26/0001',
    'po_date'      => $d_m5,
    'supplier_id'  => 2,
    'category_id'  => 111,
    'product_id'   => 67, // GI 0.370 62A
    'goodsdetails' => 'GI Fine Wire 0.370 mm Grade 62A (HSN 7217)',
    'hsn'          => '7217',
    'qunt'         => '600.00',
    'rate'         => '96.00',
    'disc'         => '0',
    'unitname_id'  => 'Kg',
    'net'          => '600.00',
    'amount'       => '57600.00',
    'save_date'    => $d_m5,
    'save_by'      => '1',
    'rev_qunt'     => '600.00',
    'rev_amount'   => '57600.00',
    'update_by'    => '1',
    'update_date'  => $d_m3,
    'stage'        => 1,
    'itemsgst'     => '0',
    'itemcgst'     => '0',
    'itemigst'     => '18',
    'itemgstrs'    => '10368.00',
]);
$po1_d2 = ins($db, 'po_entry_details', [
    'po_entry_id'  => $po1_id,
    'po_no'        => 'PO/25-26/0001',
    'po_date'      => $d_m5,
    'supplier_id'  => 2,
    'category_id'  => 111,
    'product_id'   => 66, // GI 0.325 62A
    'goodsdetails' => 'GI Fine Wire 0.325 mm Grade 62A (HSN 7217)',
    'hsn'          => '7217',
    'qunt'         => '1200.00',
    'rate'         => '100.00',
    'disc'         => '0',
    'unitname_id'  => 'Kg',
    'net'          => '1200.00',
    'amount'       => '120000.00',
    'save_date'    => $d_m5,
    'save_by'      => '1',
    'rev_qunt'     => '1200.00',
    'rev_amount'   => '120000.00',
    'update_by'    => '1',
    'update_date'  => $d_m3,
    'stage'        => 1,
    'itemsgst'     => '0',
    'itemcgst'     => '0',
    'itemigst'     => '18',
    'itemgstrs'    => '21600.00',
]);
$po1_d3 = ins($db, 'po_entry_details', [
    'po_entry_id'  => $po1_id,
    'po_no'        => 'PO/25-26/0001',
    'po_date'      => $d_m5,
    'supplier_id'  => 2,
    'category_id'  => 111,
    'product_id'   => 17, // SS 0.30 G304
    'goodsdetails' => 'SS Fine Wire 0.300 mm Grade G304 (HSN 7223)',
    'hsn'          => '7223',
    'qunt'         => '500.00',
    'rate'         => '235.00',
    'disc'         => '0',
    'unitname_id'  => 'Kg',
    'net'          => '500.00',
    'amount'       => '117500.00',
    'save_date'    => $d_m5,
    'save_by'      => '1',
    'rev_qunt'     => '500.00',
    'rev_amount'   => '117500.00',
    'update_by'    => '1',
    'update_date'  => $d_m3,
    'stage'        => 1,
    'itemsgst'     => '0',
    'itemcgst'     => '0',
    'itemigst'     => '18',
    'itemgstrs'    => '21150.00',
]);

// PO #2: Stage 2 (Pending GM -> Owner Direct Stage 4 Approval test)
$po2_id = ins($db, 'po_entry', [
    'po_no'                  => 'PO/25-26/0002',
    'po_type'                => 'Raw Material',
    'po_date'                => $today,
    'po_validity'            => $d_p30,
    'quotation_ref'          => 'SBFW-QT-94',
    'quotation_date'         => $today,
    'indent_ref'             => 'REPLENISH-GI35',
    'com_gst'                => '08EQPPS1250F1ZL',
    'com_email'              => 'purchase@metalcore.in',
    'supplier_id'            => 2,
    's_name'                 => 'Shree Balaji Fine Wires Pvt. Ltd.',
    's_address'              => 'Plot 42, Sector 24 Industrial Area',
    's_city'                 => 'Faridabad, Haryana',
    's_person_name'          => 'Suresh Agarwal',
    's_person_mob'           => '0129-4028810',
    's_email'                => 'sales@shreebalajifinewires.in',
    'total_old'              => '49000.00',
    'dis_per'                => '0',
    'dis_amt'                => '0.00',
    'total'                  => '49000.00',
    'ffc_charge'             => '0',
    'ffc_gst_per'            => '0',
    'ffc_gst_amt'            => '0',
    'ffc_amt'                => '0',
    'gst_type'               => 'IGST',
    'gstval'                 => '18',
    'gstcharge'              => '8820.00',
    'sgst_total'             => 0.00,
    'cgst_total'             => 0.00,
    'igst_total'             => 8820.00,
    'gstval2'                => '0',
    'gstcharge2'             => '0',
    'gstval3'                => '0',
    'gstcharge3'             => '0',
    'roundoff'               => '0.00',
    'amount_word'            => 'Fifty Seven Thousand Eight Hundred Twenty Rupees Only',
    'grandtotal'             => '57820.00',
    'del_schedule'           => 'Within 5 days',
    'expected_delivery_date' => $d_p5,
    'payment_terms'          => '30 Days Credit',
    'del_place'              => 'Metalcore Industries, RIICO Khushkhera',
    'mod_of_dis'             => 'By Road',
    'remarks'                => 'Buffer stock GI 0.35 51A',
    'loading_charge'         => '0',
    'mtc_required'           => 'Yes',
    'stage'                  => '2', // Pending Stage 2 -> ready for 1-click approve to Stage 4!
    'created_by'             => '1',
    'created_date'           => $today,
    'dept_aproved_by'        => '1',
    'dept_aproved_date'      => $now,
    'aproved_by'             => '',
    'aproved_date'           => '0000-00-00 00:00:00',
    'reject_by'              => '',
    'reject_date'            => '0000-00-00',
    'mail_send_by'           => '',
    'mail_send_date'         => '0000-00-00',
    'comment'                => 'Awaiting GM/Owner direct approval',
    'text_edited'            => 0,
    'out_print_option_set'   => 0,
    'no_of_page'             => '1',
    'status'                 => 'Active',
    'save_by'                => '1',
    'save_date'              => $today,
    'update_by'              => '1',
    'update_date'            => $today,
    'order_by'               => 'Manu Sharma',
    'department'             => 'Purchase',
    'mc_no'                  => '0',
    'pcc_img_status'         => 0,
    'pcc_img'                => '',
    'invoice_entry_disable'  => 0,
]);
ins($db, 'po_entry_details', [
    'po_entry_id'  => $po2_id,
    'po_no'        => 'PO/25-26/0002',
    'po_date'      => $today,
    'supplier_id'  => 2,
    'category_id'  => 111,
    'product_id'   => 37, // GI 0.35 51A
    'goodsdetails' => 'GI Fine Wire 0.350 mm Grade 51A (HSN 7217)',
    'hsn'          => '7217',
    'qunt'         => '500.00',
    'rate'         => '98.00',
    'disc'         => '0',
    'unitname_id'  => 'Kg',
    'net'          => '500.00',
    'amount'       => '49000.00',
    'save_date'    => $today,
    'save_by'      => '1',
    'rev_qunt'     => '0',
    'rev_amount'   => '0',
    'update_by'    => '1',
    'update_date'  => $today,
    'stage'        => 0,
    'itemsgst'     => '0',
    'itemcgst'     => '0',
    'itemigst'     => '18',
    'itemgstrs'    => '8820.00',
]);

// Security Gate Vehicle & Visitor Logs
ins($db, 'erp_gate_vehicles', [
    'company_id'       => $cid,
    'gate_entry_no'    => 'GE-2026-001',
    'entry_date'       => $d_m3,
    'direction'        => 'Incoming RM',
    'vehicle_no'       => 'HR38AB4590',
    'driver_name'      => 'Mahesh Yadav',
    'driver_mobile'    => '9811223344',
    'driver_dl'        => 'HR38-2019004512',
    'party_name'       => 'Shree Balaji Fine Wires Pvt. Ltd.',
    'challan_inv_no'   => 'SBFW/26-27/114',
    'material_summary' => 'GI 0.370 62A (600Kg), GI 0.325 62A (1200Kg), SS 0.30 G304 (500Kg)',
    'gross_wt_kg'      => 4850.00,
    'tare_wt_kg'       => 2550.00,
    'net_wt_kg'        => 2300.00,
    'in_time'          => $d_m3 . ' 10:15:00',
    'out_time'         => $d_m3 . ' 12:05:00',
    'status'           => 'Exited',
    'guard_name'       => 'Ramesh Guard',
    'remarks'          => 'Weighbridge slip verified',
]);
ins($db, 'erp_gate_visitors', [
    'company_id'      => $cid,
    'pass_no'         => 'VIS-2026-001',
    'visit_date'      => $today,
    'visitor_name'    => 'Anिल Mehra',
    'visitor_company' => 'NABL Calibration Lab',
    'mobile'          => '9829011223',
    'id_proof'        => 'Aadhar 4821',
    'whom_to_meet'    => 'Manu Sharma',
    'purpose'         => 'UTM & Micrometer Annual Calibration Check',
    'badge_no'        => 'V-04',
    'in_time'         => $today . ' 11:00:00',
    'status'          => 'Inside',
]);

/* =========================================================================
 * D. DOUBLE-ENTRY PURCHASE VOUCHER + PURCHASE GRN INVOICE
 * ========================================================================= */
// Voucher #1: Owner Capital Introduction (₹10,00,000 into SBI + ₹50,000 Cash)
$v_cap = ins($db, 'acc_vouchers', [
    'voucher_no'   => 'JV-2026-001',
    'date'         => $d_m5,
    'type'         => 'Journal',
    'narration'    => 'Initial working capital introduced into SBI Bank & Factory Cash',
    'total_amount' => 1050000.00,
    'status'       => 'Active',
]);
ins($db, 'acc_voucher_entries', ['voucher_id' => $v_cap, 'ledger_id' => 2, 'entry_type' => 'Dr', 'amount' => 1000000.00, 'clearance_date' => $d_m5]);
ins($db, 'acc_voucher_entries', ['voucher_id' => $v_cap, 'ledger_id' => 1, 'entry_type' => 'Dr', 'amount' => 50000.00]);
ins($db, 'acc_voucher_entries', ['voucher_id' => $v_cap, 'ledger_id' => 3, 'entry_type' => 'Cr', 'amount' => 1050000.00]);

// Voucher #2: Purchase GRN Invoice SBFW/26-27/114 (₹3,48,218)
$v_pur = ins($db, 'acc_vouchers', [
    'voucher_no'   => 'PUR-2026-001',
    'date'         => $d_m3,
    'type'         => 'Purchase',
    'narration'    => 'RM Fine Wire Purchase Inv SBFW/26-27/114 against PO/25-26/0001 (GI 0.370, GI 0.325, SS 0.30)',
    'total_amount' => 348218.00,
    'status'       => 'Active',
]);
ins($db, 'acc_voucher_entries', ['voucher_id' => $v_pur, 'ledger_id' => 5,   'entry_type' => 'Dr', 'amount' => 348218.00]);
ins($db, 'acc_voucher_entries', ['voucher_id' => $v_pur, 'ledger_id' => 308, 'entry_type' => 'Cr', 'amount' => 348218.00]);

$grn1_id = ins($db, 'product_invoice_entry', [
    'supplier_id'               => 2,
    'type'                      => 'With PO',
    'invoice_no'                => 'SBFW/26-27/114',
    'invoice_date'              => $d_m3,
    'due_date'                  => $d_p30,
    'transport_mode'            => 'By Road',
    'vehicle_no'                => 'HR38AB4590',
    'gate_pass_no'              => 'GE-2026-001',
    'eway_bill_no'              => '181499203812',
    'lr_no'                     => 'LR-8821',
    'po_ref_no'                 => 'PO/25-26/0001',
    'raw_material_from'         => 'Shree Balaji Fine Wires Pvt. Ltd.',
    'purchase_dept'             => 'RM Store',
    'product_invoice_save_date' => $d_m3,
    'product_invoice_save_no'   => 'GRN-26-001',
    'total_old'                 => '295100.00',
    'dis_per'                   => '0',
    'dis_amt'                   => '0.00',
    'total'                     => '295100.00',
    'ffc_charge'                => '0',
    'ffc_gst_per'               => '0',
    'ffc_gst_amt'               => '0',
    'ffc_amt'                   => '0',
    'gstval'                    => '18',
    'gstcharge'                 => '53118.00',
    'sgst_total'                => 0.00,
    'cgst_total'                => 0.00,
    'igst_total'                => 53118.00,
    'gstval2'                   => '0',
    'gstcharge2'                => '0',
    'gstval3'                   => '0',
    'gstcharge3'                => '0',
    'gst_type'                  => 'IGST',
    'roundoff'                  => '0.00',
    'amount_weight_sum'         => '2300.00',
    'grandtotal'                => '348218.00',
    'status'                    => 'Active',
    'ext_weight_bridge'         => '2300',
    'int_weight_bridge'         => '2300',
    'diff_weight_bridge'        => '0',
    'coil_wise_details'         => 'GI 0.370 (6 coils), GI 0.325 (12 coils), SS 0.30 (5 coils)',
    'remarks'                   => 'Received with Mill TC #MTC-SBFW-114',
    'print_status'              => 1,
    'same_company'              => 'No',
    'save_by'                   => '1',
    'save_date'                 => $now,
    'update_by'                 => '1',
    'update_date'               => $now,
    'voucher_id'                => $v_pur,
]);
$grn1_d1 = ins($db, 'product_invoice_entry_details', [
    'product_invoice_entry_id' => $grn1_id,
    'product_invoice_save_no'  => 'GRN-26-001',
    'invoice_no'               => 'SBFW/26-27/114',
    'invoice_date'             => $d_m3,
    'supplier_id'              => 2,
    'product_id'               => 67, // GI 0.370 62A
    'product_grade_id'         => '1',
    'lotno'                    => 'HEAT-GI370-26A',
    'hsn'                      => '7217',
    'package'                  => '6',
    'net'                      => '600.00',
    'unitname_id'              => 1,
    'prePrice'                 => '96.00',
    'discount'                 => '0',
    'price'                    => '96.00',
    'amount'                   => '57600.00',
    'itemsgst'                 => '0',
    'itemcgst'                 => '0',
    'itemigst'                 => '18',
    'itemgstrs'                => '10368.00',
    'poid'                     => (string)$po1_id,
    'total_po_qty'             => '600.00',
    'total_rec'                => '600.00',
    'stage'                    => '1',
    'notrepeat'                => 0,
    'qc_check'                 => 1, // Inspected in RM QC
    'details_save_date'        => $d_m3,
    'place'                    => 'RM Rack A1',
    'save_by'                  => '1',
    'save_date'                => $d_m3,
    'update_by'                => '1',
    'update_date'              => $d_m3,
    'if_316'                   => 0,
]);
$grn1_d2 = ins($db, 'product_invoice_entry_details', [
    'product_invoice_entry_id' => $grn1_id,
    'product_invoice_save_no'  => 'GRN-26-001',
    'invoice_no'               => 'SBFW/26-27/114',
    'invoice_date'             => $d_m3,
    'supplier_id'              => 2,
    'product_id'               => 66, // GI 0.325 62A
    'product_grade_id'         => '1',
    'lotno'                    => 'HEAT-GI325-26A',
    'hsn'                      => '7217',
    'package'                  => '12',
    'net'                      => '1200.00',
    'unitname_id'              => 1,
    'prePrice'                 => '100.00',
    'discount'                 => '0',
    'price'                    => '100.00',
    'amount'                   => '120000.00',
    'itemsgst'                 => '0',
    'itemcgst'                 => '0',
    'itemigst'                 => '18',
    'itemgstrs'                => '21600.00',
    'poid'                     => (string)$po1_id,
    'total_po_qty'             => '1200.00',
    'total_rec'                => '1200.00',
    'stage'                    => '1',
    'notrepeat'                => 0,
    'qc_check'                 => 1, // Inspected in RM QC (1150 Pass + 50 Reject coil!)
    'details_save_date'        => $d_m3,
    'place'                    => 'RM Rack A2',
    'save_by'                  => '1',
    'save_date'                => $d_m3,
    'update_by'                => '1',
    'update_date'              => $d_m3,
    'if_316'                   => 0,
]);
$grn1_d3 = ins($db, 'product_invoice_entry_details', [
    'product_invoice_entry_id' => $grn1_id,
    'product_invoice_save_no'  => 'GRN-26-001',
    'invoice_no'               => 'SBFW/26-27/114',
    'invoice_date'             => $d_m3,
    'supplier_id'              => 2,
    'product_id'               => 17, // SS 0.30 G304
    'product_grade_id'         => '103',
    'lotno'                    => 'HEAT-SS304-26A',
    'hsn'                      => '7223',
    'package'                  => '5',
    'net'                      => '500.00',
    'unitname_id'              => 1,
    'prePrice'                 => '235.00',
    'discount'                 => '0',
    'price'                    => '235.00',
    'amount'                   => '117500.00',
    'itemsgst'                 => '0',
    'itemcgst'                 => '0',
    'itemigst'                 => '18',
    'itemgstrs'                => '21150.00',
    'poid'                     => (string)$po1_id,
    'total_po_qty'             => '500.00',
    'total_rec'                => '500.00',
    'stage'                    => '1',
    'notrepeat'                => 0,
    'qc_check'                 => 1,
    'details_save_date'        => $d_m3,
    'place'                    => 'RM Rack SS-1',
    'save_by'                  => '1',
    'save_date'                => $d_m3,
    'update_by'                => '1',
    'update_date'              => $d_m3,
    'if_316'                   => 0,
]);

/* =========================================================================
 * E. INCOMING RM QC (3 LOTS, INCLUDING 1 REJECT COIL FOR RM REJECT REGISTER) + STORE STOCK
 * ========================================================================= */
$rmqc1 = ins($db, 'qc_rm_inspection', [
    'rm_qc_no'           => 'RMQC-26-001',
    'invoice_id'         => $grn1_id,
    'invoice_details_id' => $grn1_d1,
    'supplier_id'        => 2,
    'po_id'              => $po1_id,
    'product_id'         => 67,
    'grade_id'           => 1,
    'material_type'      => 'GI',
    'nominal_dia'        => 0.370,
    'invoice_no'         => 'SBFW/26-27/114',
    'invoice_date'       => $d_m3,
    'vehicle_no'         => 'HR38AB4590',
    'inspection_date'    => $d_m3,
    'inspector_name'     => 'Priya Verma',
    'tc_no'              => 'MTC-SBFW-114A',
    'tc_date'            => $d_m4,
    'heat_no'            => 'HEAT-GI370-26A',
    'c_min' => 0.55, 'c_max' => 0.65, 'c_obs' => 0.61,
    'mn_min'=> 0.50, 'mn_max'=> 0.80, 'mn_obs'=> 0.64,
    'si_min'=> 0.15, 'si_max'=> 0.35, 'si_obs'=> 0.22,
    'p_min' => 0.00, 'p_max' => 0.035,'p_obs' => 0.018,
    's_min' => 0.00, 's_max' => 0.035,'s_obs' => 0.015,
    'chem_status'        => 'Pass',
    'dia_min'            => 0.364,
    'dia_max'            => 0.376,
    'uts_min_kgf'        => 165.00,
    'uts_max_kgf'        => 195.00,
    'torsion_min'        => 28,
    'zinc_min'           => 60.00,
    'invoiced_qty'       => 600.00,
    'total_coils'        => 2,
    'pass_coils'         => 2,
    'pass_qty'           => 600.00,
    'deviation_coils'    => 0,
    'deviation_qty'      => 0.00,
    'reject_coils'       => 0,
    'reject_qty'         => 0.00,
    'posted_store_qty'   => 600.00,
    'posted_store_amt'   => 57600.00,
    'unit_rate'          => 96.00,
    'overall_status'     => 'Pass',
    'remarks'            => 'All coils passed IS-4454 GI wire check',
    'status'             => 'Active',
    'save_by'            => '1',
    'save_date'          => $now,
]);
ins($db, 'qc_rm_inspection_coils', [
    'rm_qc_id' => $rmqc1, 'coil_no' => 'C-370-01', 'heat_no' => 'HEAT-GI370-26A', 'coil_weight' => 300.00,
    'obs_dia' => 0.370, 'ovality' => 0.002, 'breaking_load_kgf' => 19.20, 'uts_kgf_mm2' => 178.50, 'uts_mpa' => 1750.00,
    'torsion_turns' => 34, 'zinc_coating' => 68.50, 'bend_test' => 14, 'wrap_test' => 'OK', 'surface' => 'Smooth Bright GI',
    'qc_decision' => 'Pass', 'return_status' => 'None',
]);
ins($db, 'qc_rm_inspection_coils', [
    'rm_qc_id' => $rmqc1, 'coil_no' => 'C-370-02', 'heat_no' => 'HEAT-GI370-26A', 'coil_weight' => 300.00,
    'obs_dia' => 0.369, 'ovality' => 0.002, 'breaking_load_kgf' => 19.10, 'uts_kgf_mm2' => 177.90, 'uts_mpa' => 1745.00,
    'torsion_turns' => 33, 'zinc_coating' => 67.00, 'bend_test' => 14, 'wrap_test' => 'OK', 'surface' => 'Smooth Bright GI',
    'qc_decision' => 'Pass', 'return_status' => 'None',
]);

$rmqc2 = ins($db, 'qc_rm_inspection', [
    'rm_qc_no'           => 'RMQC-26-002',
    'invoice_id'         => $grn1_id,
    'invoice_details_id' => $grn1_d2,
    'supplier_id'        => 2,
    'po_id'              => $po1_id,
    'product_id'         => 66,
    'grade_id'           => 1,
    'material_type'      => 'GI',
    'nominal_dia'        => 0.325,
    'invoice_no'         => 'SBFW/26-27/114',
    'invoice_date'       => $d_m3,
    'vehicle_no'         => 'HR38AB4590',
    'inspection_date'    => $d_m3,
    'inspector_name'     => 'Priya Verma',
    'tc_no'              => 'MTC-SBFW-114B',
    'tc_date'            => $d_m4,
    'heat_no'            => 'HEAT-GI325-26A',
    'c_min' => 0.55, 'c_max' => 0.65, 'c_obs' => 0.60,
    'chem_status'        => 'Pass',
    'dia_min'            => 0.319,
    'dia_max'            => 0.331,
    'uts_min_kgf'        => 165.00,
    'uts_max_kgf'        => 198.00,
    'torsion_min'        => 30,
    'zinc_min'           => 55.00,
    'invoiced_qty'       => 1200.00,
    'total_coils'        => 3,
    'pass_coils'         => 2,
    'pass_qty'           => 1150.00,
    'deviation_coils'    => 0,
    'deviation_qty'      => 0.00,
    'reject_coils'       => 1,
    'reject_qty'         => 50.00,
    'posted_store_qty'   => 1150.00,
    'posted_store_amt'   => 115000.00,
    'unit_rate'          => 100.00,
    'overall_status'     => 'Partial',
    'remarks'            => '1150 Kg Passed; 1 Coil (50 Kg) rejected for low zinc & surface rust spot',
    'status'             => 'Active',
    'save_by'            => '1',
    'save_date'          => $now,
]);
ins($db, 'qc_rm_inspection_coils', [
    'rm_qc_id' => $rmqc2, 'coil_no' => 'C-325-01', 'heat_no' => 'HEAT-GI325-26A', 'coil_weight' => 600.00,
    'obs_dia' => 0.325, 'ovality' => 0.002, 'breaking_load_kgf' => 15.10, 'uts_kgf_mm2' => 182.00, 'uts_mpa' => 1785.00,
    'torsion_turns' => 36, 'zinc_coating' => 63.00, 'bend_test' => 15, 'wrap_test' => 'OK', 'surface' => 'Bright GI',
    'qc_decision' => 'Pass', 'return_status' => 'None',
]);
ins($db, 'qc_rm_inspection_coils', [
    'rm_qc_id' => $rmqc2, 'coil_no' => 'C-325-02', 'heat_no' => 'HEAT-GI325-26A', 'coil_weight' => 550.00,
    'obs_dia' => 0.324, 'ovality' => 0.002, 'breaking_load_kgf' => 15.00, 'uts_kgf_mm2' => 181.20, 'uts_mpa' => 1777.00,
    'torsion_turns' => 35, 'zinc_coating' => 62.40, 'bend_test' => 15, 'wrap_test' => 'OK', 'surface' => 'Bright GI',
    'qc_decision' => 'Pass', 'return_status' => 'None',
]);
ins($db, 'qc_rm_inspection_coils', [
    'rm_qc_id' => $rmqc2, 'coil_no' => 'C-325-03-REJ', 'heat_no' => 'HEAT-GI325-26A', 'coil_weight' => 50.00,
    'obs_dia' => 0.334, 'ovality' => 0.006, 'breaking_load_kgf' => 13.10, 'uts_kgf_mm2' => 152.00, 'uts_mpa' => 1490.00,
    'torsion_turns' => 19, 'zinc_coating' => 38.00, 'bend_test' => 8, 'wrap_test' => 'Cracked', 'surface' => 'White Rust Patch',
    'qc_decision' => 'Reject', 'reject_reason' => 'Low Zinc (38 gsm < 55) & oversize dia 0.334mm',
    'return_status' => 'Pending Return', 'supplier_resolution' => 'Debit Note / Adjust Payable',
    'supplier_payment_status' => 'Unpaid', 'settlement_status' => 'Pending',
    'return_taxable_amt' => 5000.00, 'return_gst_per' => 18.00, 'return_gst_amt' => 900.00, 'return_total_amt' => 5900.00,
]);

$rmqc3 = ins($db, 'qc_rm_inspection', [
    'rm_qc_no'           => 'RMQC-26-003',
    'invoice_id'         => $grn1_id,
    'invoice_details_id' => $grn1_d3,
    'supplier_id'        => 2,
    'po_id'              => $po1_id,
    'product_id'         => 17,
    'grade_id'           => 103,
    'material_type'      => 'SS',
    'nominal_dia'        => 0.300,
    'invoice_no'         => 'SBFW/26-27/114',
    'invoice_date'       => $d_m3,
    'vehicle_no'         => 'HR38AB4590',
    'inspection_date'    => $d_m3,
    'inspector_name'     => 'Priya Verma',
    'tc_no'              => 'MTC-SBFW-114C',
    'tc_date'            => $d_m4,
    'heat_no'            => 'HEAT-SS304-26A',
    'c_min' => 0.00, 'c_max' => 0.08, 'c_obs' => 0.045,
    'cr_min'=> 17.0, 'cr_max'=> 20.0, 'cr_obs'=> 18.40,
    'ni_min'=> 8.0,  'ni_max'=> 10.0, 'ni_obs'=> 8.65,
    'chem_status'        => 'Pass',
    'dia_min'            => 0.294,
    'dia_max'            => 0.306,
    'uts_min_kgf'        => 219.00,
    'uts_max_kgf'        => 234.00,
    'invoiced_qty'       => 500.00,
    'total_coils'        => 2,
    'pass_coils'         => 2,
    'pass_qty'           => 500.00,
    'posted_store_qty'   => 500.00,
    'posted_store_amt'   => 117500.00,
    'unit_rate'          => 235.00,
    'overall_status'     => 'Pass',
    'remarks'            => 'SS 304 chemistry Cr 18.4% / Ni 8.65% verified',
    'status'             => 'Active',
    'save_by'            => '1',
    'save_date'          => $now,
]);
ins($db, 'qc_rm_inspection_coils', [
    'rm_qc_id' => $rmqc3, 'coil_no' => 'C-SS30-01', 'heat_no' => 'HEAT-SS304-26A', 'coil_weight' => 250.00,
    'obs_dia' => 0.300, 'ovality' => 0.001, 'breaking_load_kgf' => 15.90, 'uts_kgf_mm2' => 225.00, 'uts_mpa' => 2206.00,
    'torsion_turns' => 40, 'bend_test' => 16, 'wrap_test' => 'OK', 'surface' => 'Mirror Bright SS304',
    'qc_decision' => 'Pass', 'return_status' => 'None',
]);
ins($db, 'qc_rm_inspection_coils', [
    'rm_qc_id' => $rmqc3, 'coil_no' => 'C-SS30-02', 'heat_no' => 'HEAT-SS304-26A', 'coil_weight' => 250.00,
    'obs_dia' => 0.300, 'ovality' => 0.001, 'breaking_load_kgf' => 15.85, 'uts_kgf_mm2' => 224.20, 'uts_mpa' => 2198.00,
    'torsion_turns' => 41, 'bend_test' => 16, 'wrap_test' => 'OK', 'surface' => 'Mirror Bright SS304',
    'qc_decision' => 'Pass', 'return_status' => 'None',
]);

// ISO Incoming Inspection Sheet Log
ins($db, 'iso_incoming_inspections', [
    'company_id'      => $cid,
    'supplier_id'     => 2,
    'supplier_name'   => 'Shree Balaji Fine Wires Pvt. Ltd.',
    'inspection_date' => $d_m3,
    'report_no'       => 'IIR-2026-001',
    'invoice_no'      => 'SBFW/26-27/114',
    'invoice_date'    => $d_m3,
    'po_no_date'      => 'PO/25-26/0001 (' . $d_m5 . ')',
    'grn_no'          => 'GRN-26-001',
    'material_grade'  => 'GI 62A & SS G304',
    'wire_size'       => '0.370mm / 0.325mm / 0.300mm',
    'lot_no'          => 'HEAT-GI370-26A, HEAT-GI325-26A, HEAT-SS304-26A',
    'received_qty'    => '2300.00 Kg',
    'checks_json'     => json_encode(['dia' => 'OK', 'uts' => 'OK', 'zinc' => '1 Coil Low Zinc Rejected', 'tc' => 'Verified']),
    'decision'        => 'Accepted (2250 Kg Pass / 50 Kg Reject)',
    'remarks'         => 'Synced with RMQC-26-001..003',
    'updated_by'      => 'Priya Verma',
]);

// Store Stock (Net remaining in Store AFTER issuing 250 Kg GI 0.370, 650 Kg GI 0.325, and 260 Kg SS 0.30 to WIP below!)
// Received: GI 0.370 = 600 -> Issue 250 -> Balance 350 Kg (@96 = 33,600)
// Received: GI 0.325 = 1150 -> Issue 650 -> Balance 500 Kg (@100 = 50,000)
// Received: SS 0.30  = 500 -> Issue 260 -> Balance 240 Kg (@235 = 56,400)
$ps1 = ins($db, 'product_stock', [
    'product_id'              => 67,
    'lotno'                   => 'HEAT-GI370-26A',
    'product_grade_id'        => '1',
    'recive_stock_level'      => 350.00,
    'recive_stock_level_cost' => 33600.00,
    'pkg'                     => '4',
    'status'                  => 1,
    'save_by'                 => '1',
    'save_date'               => $d_m3,
    'update_by'               => '1',
    'update_date'             => $now,
]);
ins($db, 'product_stock_his', [
    'product_stock_id' => $ps1, 'task_status' => 'RM QC Pass Inward', 'comment_status' => 'RMQC-26-001 (+600 Kg) & Store Issue (-250 Kg)',
    'product_id' => 67, 'lotno' => 'HEAT-GI370-26A', 'product_grade_id' => '1',
    'recive_stock_level' => 350.00, 'recive_stock_level_cost' => 33600.00, 'pkg' => '4', 'status' => 1,
    'save_by' => '1', 'save_date' => $d_m3, 'update_by' => '1', 'update_date' => $now,
]);

$ps2 = ins($db, 'product_stock', [
    'product_id'              => 66,
    'lotno'                   => 'HEAT-GI325-26A',
    'product_grade_id'        => '1',
    'recive_stock_level'      => 500.00,
    'recive_stock_level_cost' => 50000.00,
    'pkg'                     => '5',
    'status'                  => 1,
    'save_by'                 => '1',
    'save_date'               => $d_m3,
    'update_by'               => '1',
    'update_date'             => $now,
]);
ins($db, 'product_stock_his', [
    'product_stock_id' => $ps2, 'task_status' => 'RM QC Pass Inward', 'comment_status' => 'RMQC-26-002 (+1150 Kg) & Store Issue (-650 Kg)',
    'product_id' => 66, 'lotno' => 'HEAT-GI325-26A', 'product_grade_id' => '1',
    'recive_stock_level' => 500.00, 'recive_stock_level_cost' => 50000.00, 'pkg' => '5', 'status' => 1,
    'save_by' => '1', 'save_date' => $d_m3, 'update_by' => '1', 'update_date' => $now,
]);

$ps3 = ins($db, 'product_stock', [
    'product_id'              => 17,
    'lotno'                   => 'HEAT-SS304-26A',
    'product_grade_id'        => '103',
    'recive_stock_level'      => 240.00,
    'recive_stock_level_cost' => 56400.00,
    'pkg'                     => '3',
    'status'                  => 1,
    'save_by'                 => '1',
    'save_date'               => $d_m3,
    'update_by'               => '1',
    'update_date'             => $now,
]);
ins($db, 'product_stock_his', [
    'product_stock_id' => $ps3, 'task_status' => 'RM QC Pass Inward', 'comment_status' => 'RMQC-26-003 (+500 Kg) & Store Issue (-260 Kg)',
    'product_id' => 17, 'lotno' => 'HEAT-SS304-26A', 'product_grade_id' => '103',
    'recive_stock_level' => 240.00, 'recive_stock_level_cost' => 56400.00, 'pkg' => '3', 'status' => 1,
    'save_by' => '1', 'save_date' => $d_m3, 'update_by' => '1', 'update_date' => $now,
]);

/* =========================================================================
 * F. STORE ISSUE TO WIP + PHYSICAL STOCK AUDIT + RGP / NRGP GATE PASSES
 * ========================================================================= */
$iss1 = ins($db, 'indent_store_req', [
    'indent_no'     => 'ISS-26-001',
    'entry_date'    => $d_m2,
    'dept'          => 'Production',
    'mc_no'         => 14,
    'comment'       => 'Issued RM fine wire lots to Stranding & Rope Closing floor',
    'indentor'      => 'Rajesh Kumar',
    'request_by'    => 'Manu Sharma',
    'stage'         => 1,
    'save_by'       => '1',
    'save_date'     => $d_m2,
    'update_by'     => '1',
    'update_date'   => $d_m2,
    'issue_type'    => 'Production WIP',
    'purpose'       => 'PLN-2026-001 & PLN-2026-002',
    'shift'         => 'Shift A',
    'work_order_no' => 'PLN-2026-001',
]);
ins($db, 'indent_store_req_details', [
    'indent_store_req_id' => $iss1, 'product_id' => 67, 'qunt' => '250.00', 'issuequnt' => '250.00',
    'grade' => '1', 'lotno' => 'HEAT-GI370-26A', 'receivedby' => 'Rajesh Kumar', 'amt' => 24000,
    'pkg' => '2', 'rowremrks' => 'Core wire for 3.00mm 7x7 GI', 'notfound' => '', 'new_product_name' => '',
    'save_by' => '1', 'save_date' => $d_m2,
]);
ins($db, 'indent_store_req_details', [
    'indent_store_req_id' => $iss1, 'product_id' => 66, 'qunt' => '650.00', 'issuequnt' => '650.00',
    'grade' => '1', 'lotno' => 'HEAT-GI325-26A', 'receivedby' => 'Rajesh Kumar', 'amt' => 65000,
    'pkg' => '6', 'rowremrks' => 'Outer wire for 3.00mm 7x7 GI', 'notfound' => '', 'new_product_name' => '',
    'save_by' => '1', 'save_date' => $d_m2,
]);
ins($db, 'indent_store_req_details', [
    'indent_store_req_id' => $iss1, 'product_id' => 17, 'qunt' => '260.00', 'issuequnt' => '260.00',
    'grade' => '103', 'lotno' => 'HEAT-SS304-26A', 'receivedby' => 'Vikram Singh', 'amt' => 61100,
    'pkg' => '2', 'rowremrks' => 'SS 0.30 wire for 1.50mm 1x19 SS', 'notfound' => '', 'new_product_name' => '',
    'save_by' => '1', 'save_date' => $d_m2,
]);

// WIP Floor Stock remaining after production consumption:
// GI 0.370: Issued 250 - Consumed 135 = 115 Kg WIP
// GI 0.325: Issued 650 - Consumed 651.5 -> let's keep 85 Kg WIP (Issued 650, Consumed 565) -> clean positive WIP!
// SS 0.30:  Issued 260 - Consumed 224.5 = 35.5 Kg WIP
ins($db, 'stock', [
    'product_id' => 67, 'spec_label' => 'GI 0.370 62A', 'stock_dept' => 'WIP', 'size' => '0.370', 'dia' => '0.370',
    'oil' => 'Dry', 'spool_coil' => 'Bobbin', 'grade_id' => 1, 'product_type_id' => 1,
    'no_of_coils' => '7', 'weight' => '115.00', 'unit' => 1, 'save_by' => 1, 'save_date' => $now,
    'update_by' => 1, 'update_date' => $now, 'lot_no' => 'HEAT-GI370-26A',
]);
ins($db, 'stock', [
    'product_id' => 66, 'spec_label' => 'GI 0.325 62A', 'stock_dept' => 'WIP', 'size' => '0.325', 'dia' => '0.325',
    'oil' => 'Dry', 'spool_coil' => 'Bobbin', 'grade_id' => 1, 'product_type_id' => 1,
    'no_of_coils' => '12', 'weight' => '85.00', 'unit' => 1, 'save_by' => 1, 'save_date' => $now,
    'update_by' => 1, 'update_date' => $now, 'lot_no' => 'HEAT-GI325-26A',
]);
ins($db, 'stock', [
    'product_id' => 17, 'spec_label' => 'SS 0.30 G304', 'stock_dept' => 'WIP', 'size' => '0.300', 'dia' => '0.300',
    'oil' => 'Dry', 'spool_coil' => 'Bobbin', 'grade_id' => 103, 'product_type_id' => 1,
    'no_of_coils' => '6', 'weight' => '35.50', 'unit' => 1, 'save_by' => 1, 'save_date' => $now,
    'update_by' => 1, 'update_date' => $now, 'lot_no' => 'HEAT-SS304-26A',
]);

// FG Stock ready on floor (after producing 750 Kg Pass GI Rope & dispatching 500 Kg => 250 Kg Ready GI Rope! + 220 Kg Ready SS Strand!)
ins($db, 'stock', [
    'product_id' => 15, 'spec_label' => '3.00 mm Rope (7x7) GI', 'stock_dept' => 'FG', 'size' => '3.00', 'dia' => '3.00',
    'oil' => 'Light Oil', 'spool_coil' => 'Wooden Reel', 'grade_id' => 1, 'product_type_id' => 2,
    'no_of_coils' => '2', 'weight' => '250.00', 'unit' => 1, 'save_by' => 1, 'save_date' => $now,
    'update_by' => 1, 'update_date' => $now, 'lot_no' => 'HEAT-GI370-26A,HEAT-GI325-26A',
]);
ins($db, 'stock', [
    'product_id' => 6, 'spec_label' => '1.50 mm Strand (1x19) SS', 'stock_dept' => 'FG', 'size' => '1.50', 'dia' => '1.50',
    'oil' => 'Bright', 'spool_coil' => 'Plastic Spool', 'grade_id' => 103, 'product_type_id' => 2,
    'no_of_coils' => '2', 'weight' => '220.00', 'unit' => 1, 'save_by' => 1, 'save_date' => $now,
    'update_by' => 1, 'update_date' => $now, 'lot_no' => 'HEAT-SS304-26A',
]);

ins($db, 'stock_inout', [
    'inout' => 'IN', 'in_from' => 'RM Store Issue ISS-26-001', 'out_to' => 'WIP Floor', 'entry_date' => $d_m2,
    'product_id' => 66, 'spec_label' => 'GI 0.325 62A', 'stock_dept' => 'WIP', 'size' => '0.325', 'dia' => '0.325',
    'grade_id' => 1, 'product_type_id' => 1, 'no_of_coils' => 6, 'weight' => 650.00, 'unit' => 1,
    'remarks' => 'Issued to Stranding/Closing WIP', 'save_by' => '1', 'save_date' => $now, 'lot_no' => 'HEAT-GI325-26A',
]);
ins($db, 'stock_inout', [
    'inout' => 'IN', 'in_from' => 'Production Entry #1', 'out_to' => 'FG Warehouse', 'entry_date' => $d_m1,
    'product_id' => 15, 'spec_label' => '3.00 mm Rope (7x7) GI', 'stock_dept' => 'FG', 'size' => '3.00', 'dia' => '3.00',
    'grade_id' => 1, 'product_type_id' => 2, 'no_of_coils' => 4, 'weight' => 750.00, 'unit' => 1,
    'remarks' => 'QC Passed FG Spools', 'save_by' => '1', 'save_date' => $now, 'lot_no' => 'HEAT-GI370-26A,HEAT-GI325-26A',
]);
ins($db, 'stock_inout', [
    'inout' => 'OUT', 'in_from' => 'FG Warehouse', 'out_to' => 'Customer Dispatch INV #1', 'entry_date' => $today,
    'product_id' => 15, 'spec_label' => '3.00 mm Rope (7x7) GI', 'stock_dept' => 'FG', 'size' => '3.00', 'dia' => '3.00',
    'grade_id' => 1, 'product_type_id' => 2, 'no_of_coils' => 2, 'weight' => 500.00, 'unit' => 1,
    'remarks' => 'Dispatched 2 Wooden Reels to Abc', 'save_by' => '1', 'save_date' => $now, 'lot_no' => 'HEAT-GI370-26A,HEAT-GI325-26A',
]);

// Physical Stock Audit
$aud_st = ins($db, 'erp_stock_audits', [
    'company_id'         => $cid,
    'audit_no'           => 'SA-2026-001',
    'audit_date'         => $today,
    'category'           => 'RM & FG Cycle Count',
    'total_items'        => 3,
    'total_variance_kg'  => -1.50,
    'total_variance_val' => -150.00,
    'status'             => 'Verified',
    'conducted_by'       => 'Manu Sharma',
    'remarks'            => 'Weekly cycle count verified via QR tags',
    'created_at'         => $now,
]);
ins($db, 'erp_stock_audit_items', [
    'audit_id' => $aud_st, 'product_id' => 66, 'product_name' => 'GI 0.325 62A',
    'book_qty' => 500.00, 'physical_qty' => 498.50, 'variance_qty' => -1.50, 'unit_rate' => 100.00, 'variance_val' => -150.00,
    'reason' => 'Minor tare spool scale difference', 'adjusted' => 0,
]);
ins($db, 'erp_stock_audit_items', [
    'audit_id' => $aud_st, 'product_id' => 15, 'product_name' => '3.00 mm Rope (7x7) GI',
    'book_qty' => 250.00, 'physical_qty' => 250.00, 'variance_qty' => 0.00, 'unit_rate' => 168.00, 'variance_val' => 0.00,
    'reason' => 'Exact match (2 Reels)', 'adjusted' => 1,
]);

// RGP & NRGP Gate Passes
$rgp_id = ins($db, 'gate_pass', [
    'company_id'           => $cid,
    'pass_type'            => 'RGP',
    'pass_no'              => 'RGP-2026-001',
    'pass_date'            => $d_m3,
    'out_time'             => '14:20',
    'expected_return_date' => $d_p5,
    'party_type'           => 'Vendor / Other',
    'party_name'           => 'Precision Tungsten Dies Works',
    'party_address'        => 'Bhiwadi Industrial Area',
    'party_contact'        => 'Karan Verma',
    'party_mobile'         => '9828099112',
    'purpose_category'     => 'Die Re-Polishing / Repair',
    'is_machine_related'   => 1,
    'machine_id'           => 14,
    'machine_name'         => '250/6 TS-01',
    'department'           => 'Maintenance',
    'requested_by'         => 'Rajesh Kumar',
    'authorized_by'        => 'Manu Sharma',
    'security_officer'     => 'Ramesh Guard',
    'transport_mode'       => 'Bike Courier',
    'vehicle_no'           => 'RJ40SM1122',
    'total_items'          => 1,
    'total_qty'            => 4.00,
    'total_returned_qty'   => 2.00,
    'total_approx_value'   => 12000.00,
    'return_status'        => 'Partial Returned',
    'last_return_date'     => $d_m1,
    'remarks'              => 'Closing Preforming & Compacting Carbide Dies sent for mirror re-polishing',
    'status'               => 'Active',
    'save_by'              => '1',
    'save_date'            => $now,
]);
$rgp_item1 = ins($db, 'gate_pass_items', [
    'gate_pass_id'      => $rgp_id,
    'item_source'       => 'Tooling',
    'item_name'         => 'Tungsten Carbide Closing Die Set (3.00 mm 7x7)',
    'part_serial_no'    => 'DIE-TC-300',
    'hsn_code'          => '8207',
    'qty'               => 4.00,
    'unit'              => 'Nos',
    'weight_kg'         => 2.40,
    'approx_value'      => 12000.00,
    'returned_qty'      => 2.00,
    'fault_description' => 'Bore wear +0.03mm after 85,000 Mtr run',
    'work_to_be_done'   => 'Bore polishing & resizing',
]);
ins($db, 'gate_pass_returns', [
    'gate_pass_id'      => $rgp_id,
    'gate_pass_item_id' => $rgp_item1,
    'return_date'       => $d_m1,
    'inward_gate_no'    => 'IGP-26-019',
    'returned_qty'      => 2.00,
    'return_condition'  => 'OK - Polished',
    'actual_work_done'  => 'Re-polished & checked with pin gauge',
    'billing_type'      => 'Direct / No Invoice',
    'no_invoice_reason' => 'Covered under annual die servicing',
    'received_by'       => 'Rajesh Kumar',
    'save_by'           => '1',
    'save_date'         => $now,
]);

$nrgp_id = ins($db, 'gate_pass', [
    'company_id'           => $cid,
    'pass_type'            => 'NRGP',
    'pass_no'              => 'NRGP-2026-001',
    'pass_date'            => $d_m1,
    'out_time'             => '16:10',
    'party_type'           => 'Customer',
    'customer_id'          => 2,
    'party_name'           => 'xyz',
    'party_address'        => 'Industrial Estate',
    'purpose_category'     => 'Free Sample',
    'department'           => 'Sales / QC',
    'requested_by'         => 'Manu Sharma',
    'authorized_by'        => 'Manu Sharma',
    'security_officer'     => 'Ramesh Guard',
    'transport_mode'       => 'Courier',
    'total_items'          => 1,
    'total_qty'            => 5.00,
    'total_returned_qty'   => 0.00,
    'total_approx_value'   => 1725.00,
    'return_status'        => 'Not Applicable',
    'remarks'              => '1.50mm 1x19 SS G304 Trial Sample Coil',
    'status'               => 'Active',
    'save_by'              => '1',
    'save_date'            => $now,
]);
ins($db, 'gate_pass_items', [
    'gate_pass_id' => $nrgp_id, 'product_id' => 6, 'item_source' => 'FG Sample',
    'item_name' => '1.50 mm Strand (1x19) SS G304 Sample', 'hsn_code' => '7312',
    'qty' => 5.00, 'unit' => 'Kg', 'weight_kg' => 5.00, 'approx_value' => 1725.00,
]);

/* =========================================================================
 * G. PRODUCTION ENTRIES, REWINDING & SCRAP + SCRAP RECOVERY
 * ========================================================================= */
$bom_json_15 = json_encode([
    ['rm_product_id' => 67, 'name' => 'GI 0.370 62A', 'lot_no' => 'HEAT-GI370-26A', 'consumed_kg' => 135.00],
    ['rm_product_id' => 66, 'name' => 'GI 0.325 62A', 'lot_no' => 'HEAT-GI325-26A', 'consumed_kg' => 651.50],
]);
$pe1_id = ins($db, 'production_entry', [
    'plan_id'                  => $plan1_id,
    'design_id'                => 29,
    'design_stage'             => 3,
    'bom_stock_mode'           => 'WIP',
    'bom_consumption_json'     => $bom_json_15,
    'entry_date'               => $d_m1,
    'shift'                    => 'Shift A',
    'mc_id'                    => 14, // 250/6 TS-01
    'operation'                => 'Rope Closing',
    'item_category'            => 'Wire Rope',
    'construction'             => '7x7',
    'material_grade'           => '62A',
    'size'                     => '3.00',
    'spec_label'               => '3.00 mm Rope (7x7) GI',
    'input_wire_dia'           => '0.370 / 0.325',
    'wt_mt'                    => 35.503,
    'mc_speed'                 => 650.00,
    'pitch'                    => 22.00,
    'line_speed'               => 14.30,
    'mc_capacity'              => 850.00,
    'operator_id'              => 'EMP1001',
    'helper_id'                => 'EMP1002',
    'shift_hours'              => 12.00,
    'down_time'                => 0.75,
    'down_type'                => 'Bobbin Changeover',
    'down_reason'              => 'Payoff bobbin reload & tension check',
    'total_qty'                => 768.00, // 4 Pass spools (750 Kg) + 1 Fail Red-Bin end piece (18 Kg)
    'qty_in_meter'             => 21632.00,
    'scrap_qty'                => 18.50,
    'stock_target'             => 'FG',
    'no_of_spools'             => 5,
    'remarks'                  => 'Smooth closing run on 250/6 TS-01',
    'save_by'                  => '1',
    'save_date'                => $now,
    'update_by'                => '1',
    'update_date'              => $now,
    'current_speed'            => 640.00,
    'total_machine_runing_hrs' => 11.25,
    'production_target'        => 850.00,
    'target_mtrs'              => 23940.00,
    'eff_per'                  => 90.35,
    'rm_heat_nos'              => 'HEAT-GI370-26A, HEAT-GI325-26A',
]);

$bom_json_6 = json_encode([
    ['rm_product_id' => 17, 'name' => 'SS 0.30 G304', 'lot_no' => 'HEAT-SS304-26A', 'consumed_kg' => 224.50],
]);
$pe2_id = ins($db, 'production_entry', [
    'plan_id'                  => $plan2_id,
    'design_id'                => 53,
    'design_stage'             => 2,
    'bom_stock_mode'           => 'WIP',
    'bom_consumption_json'     => $bom_json_6,
    'entry_date'               => $today,
    'shift'                    => 'Shift A',
    'mc_id'                    => 12, // 165/12 TS-01
    'operation'                => 'Stranding',
    'item_category'            => 'Wire Strand',
    'construction'             => '1x19',
    'material_grade'           => 'G304',
    'size'                     => '1.50',
    'spec_label'               => '1.50 mm Strand (1x19) SS',
    'input_wire_dia'           => '0.300',
    'wt_mt'                    => 10.986,
    'mc_speed'                 => 800.00,
    'pitch'                    => 14.00,
    'line_speed'               => 11.20,
    'mc_capacity'              => 250.00,
    'operator_id'              => 'EMP1002',
    'helper_id'                => 'EMP1001',
    'shift_hours'              => 12.00,
    'down_time'                => 0.50,
    'down_type'                => 'Setup',
    'down_reason'              => 'First-off lay pitch verification',
    'total_qty'                => 220.00,
    'qty_in_meter'             => 20025.00,
    'scrap_qty'                => 4.50,
    'stock_target'             => 'FG',
    'no_of_spools'             => 2,
    'remarks'                  => 'SS G304 bright strand run',
    'save_by'                  => '1',
    'save_date'                => $now,
    'update_by'                => '1',
    'update_date'              => $now,
    'current_speed'            => 790.00,
    'total_machine_runing_hrs' => 11.50,
    'production_target'        => 250.00,
    'target_mtrs'              => 22756.00,
    'eff_per'                  => 88.00,
    'rm_heat_nos'              => 'HEAT-SS304-26A',
]);

// Production spool details
for ($sn = 1; $sn <= 4; $sn++) {
    ins($db, 'production_spool_details', [
        'plan_id' => $plan1_id, 'entry_id' => $pe1_id, 'spool_no' => $sn,
        'actual_size' => '3.01', 'weight' => ($sn <= 2 ? 250.00 : 125.00), 'tolerance' => '+0.01',
        'surface' => 'Smooth GI', 'uts' => '1785', 'breaking_load' => '6.18 kN', 'status' => 'Pass',
        'coil_weight' => ($sn <= 2 ? 250.00 : 125.00), 'despatch_to_customer' => ($sn <= 2 ? 1 : 0), 'customer_id' => 1,
    ]);
}

// Rewinding Production & Checksheet
ins($db, 'iso_rewinding_production', [
    'company_id'    => $cid,
    'mc_no'         => 'Rewinding M/C-01',
    'prod_date'     => $d_m1,
    'shift'         => 'Shift A',
    'operator_name' => 'Vikram Singh',
    'size_mm'       => '3.00',
    'construction'  => '7x7',
    'grade'         => '62A',
    'wt_per_mtr'    => 35.503,
    'target_12hr'   => 24000.00,
    'qty_mtr'       => 21125.00,
    'consumed_kg'   => 750.00,
    'eff_pct'       => 88.02,
    'scrap_gi'      => 2.40,
    'scrap_ss'      => 0.00,
    'scrap_blk'     => 0.00,
    'bobbins'       => 4,
    'remarks'       => 'Wound onto 4 Wooden Reels with stretch wrap',
    'created_by'    => 'admin',
    'created_at'    => $now,
]);
ins($db, 'iso_rewinding_checksheet', [
    'company_id'    => $cid,
    'check_date'    => $today,
    'check_time'    => '09:15 AM',
    'traverse_ok'   => 'OK',
    'killing_plate' => 'OK',
    'mc_cleaning'   => 'OK',
    'roll_greasing' => 'OK',
    'checked_by'    => 'Rajesh Kumar',
    'remarks'       => 'Traverse pitch uniform, zero loose turns',
    'created_by'    => 'admin',
    'created_at'    => $now,
]);

// ISO Setup Approval
ins($db, 'iso_setup_approvals', [
    'company_id'    => $cid,
    'mc_no'         => '250/6 TS-01',
    'setup_date'    => $d_m1,
    'shift'         => 'Shift A',
    'product_type'  => 'Wire Rope 7x7',
    'part_name'     => '3.00 mm Rope (7x7) GI 62A',
    'part_no'       => 'BOM-300-7X7-GI',
    'operator_name' => 'Rajesh Kumar',
    'lot_no'        => 'HEAT-GI370-26A / HEAT-GI325-26A',
    'pitch_area'    => '22.0 mm RHRL',
    'gear_set'      => 'Z42 / Z28',
    'data_json'     => json_encode(['obs_dia' => '3.01 mm', 'lay_pitch' => '22.0 mm', 'preform_check' => 'No Flare on Cut', 'decision' => 'Approved']),
    'updated_by'    => 'Priya Verma',
]);

// Scrap Entry & Scrap Recovery Sale
ins($db, 'scrap_entry', [
    'company_id'      => $cid,
    'scrap_no'        => 'SCR-2026-001',
    'entry_date'      => $d_m1,
    'dept'            => 2,
    'mc_no'           => 14,
    'plan_id'         => $plan1_id,
    'product_id'      => 15,
    'material_type'   => 'GI',
    'grade'           => 1,
    'wire_dia'        => '0.325 / 3.00',
    'process_stage'   => 'Rope Closing',
    'scrap_category'  => 'Bobbin Tail & Setup End Trim',
    'scrap_condition' => 'Tangled GI Wire',
    'disposition'     => 'Scrap Yard Sale',
    'qty1'            => 18.50,
    'person1'         => 'Rajesh Kumar',
    'unit1'           => 1,
    'shift_inchage1'  => 'Manu Sharma',
    'qty2'            => 0.00,
    'person2'         => '',
    'unit2'           => 1,
    'shift_inchage2'  => '',
    'total_scrap'     => 18.50,
    'est_rate'        => 34.00,
    'est_value'       => 629.00,
    'remarks'         => 'Bobbin changeover tail ends from PLN-2026-001',
    'save_by'         => '1',
    'save_date'       => $now,
]);
ins($db, 'erp_scrap_recoveries', [
    'company_id'   => $cid,
    'sale_date'    => $today,
    'buyer_name'   => 'Bhiwadi Metal Recyclers',
    'invoice_no'   => 'SCR-INV-01',
    'material_type'=> 'GI Wire Scrap',
    'grade_name'   => 'Mixed GI',
    'qty_kg'       => 15.00,
    'rate_per_kg'  => 35.00,
    'total_amount' => 525.00,
    'payment_mode' => 'Cash',
    'remarks'      => 'Sold bundled GI wire tails',
    'created_by'   => 'admin',
    'created_at'   => $now,
]);

/* =========================================================================
 * H. FG SPOOL QC + RED BIN ANALYSIS + 5-WHY
 * ========================================================================= */
$qclog1 = ins($db, 'qc_log_test', [
    'qc_batch_no'           => 'QCB-2026-001',
    'prod_entry_id'         => $pe1_id,
    'plan_id'               => $plan1_id,
    'spec_id'               => 0,
    'customer_id'           => 1,
    'entry_date'            => $d_m1,
    'shift'                 => 'Shift A',
    'mc_no'                 => 14,
    'product_id'            => 15,
    'product_grade'         => 1,
    'material_type'         => 'GI',
    'construction'          => '7x7',
    'finish_size'           => 3.010,
    'metallic_area'         => 3.9200,
    'operator1'             => 'Rajesh Kumar',
    'inspector_name'        => 'Priya Verma',
    'spool_from'            => 'SP-GI300-01',
    'spool_to'              => 'SP-GI300-05',
    'total_coils'           => 5,
    'total_pass_coils'      => 4,
    'total_deviation_coils' => 0,
    'total_fail_coils'      => 1,
    'total_weight_kg'       => 768.00,
    'remarks'               => '4 Reels Passed for Dispatch; 1 short end coil (18 Kg) sent to Red Bin for loose strand flare',
    'status'                => 'Active',
    'save_by'               => '1',
    'save_date'             => $now,
]);

// Spools 1 & 2 (250 Kg each = 500 Kg -> Dispatched on Invoice #1 below!)
$sp1_id = ins($db, 'qc_test1', [
    'qc_log_test_id' => $qclog1, 'prod_entry_id' => $pe1_id, 'coil_no' => 'SP-GI300-01',
    'coil_weight' => 250.00, 'length_mtr' => 7042.00, 'no_of_joints' => 0, 'finish_size' => 3.010,
    'lay_length' => 22.00, 'breaking_load_kn' => 6.180, 'breaking_load' => 630.20, 'uts' => 181.00,
    'elongation_pct' => 3.20, 'torsion_test' => 32, 'bend_test' => 14, 'zinc_coating' => 65.00,
    'surface_check' => 'Smooth Tight Lay', 'internal_status' => 'Pass', 'external_status' => 'Pass',
    'qc_decision' => 'Pass', 'remarks' => 'OK for Dispatch', 'save_by' => '1', 'save_date' => $now,
]);
$sp2_id = ins($db, 'qc_test1', [
    'qc_log_test_id' => $qclog1, 'prod_entry_id' => $pe1_id, 'coil_no' => 'SP-GI300-02',
    'coil_weight' => 250.00, 'length_mtr' => 7042.00, 'no_of_joints' => 0, 'finish_size' => 3.005,
    'lay_length' => 22.10, 'breaking_load_kn' => 6.150, 'breaking_load' => 627.10, 'uts' => 180.50,
    'elongation_pct' => 3.15, 'torsion_test' => 32, 'bend_test' => 14, 'zinc_coating' => 64.50,
    'surface_check' => 'Smooth Tight Lay', 'internal_status' => 'Pass', 'external_status' => 'Pass',
    'qc_decision' => 'Pass', 'remarks' => 'OK for Dispatch', 'save_by' => '1', 'save_date' => $now,
]);
// Spools 3 & 4 (125 Kg each = 250 Kg -> Ready in FG Stock, not dispatched yet!)
$sp3_id = ins($db, 'qc_test1', [
    'qc_log_test_id' => $qclog1, 'prod_entry_id' => $pe1_id, 'coil_no' => 'SP-GI300-03',
    'coil_weight' => 125.00, 'length_mtr' => 3521.00, 'no_of_joints' => 0, 'finish_size' => 3.010,
    'lay_length' => 22.00, 'breaking_load_kn' => 6.200, 'breaking_load' => 632.20, 'uts' => 181.40,
    'elongation_pct' => 3.25, 'torsion_test' => 33, 'bend_test' => 14, 'zinc_coating' => 65.20,
    'surface_check' => 'Smooth Tight Lay', 'internal_status' => 'Pass', 'external_status' => 'Pass',
    'qc_decision' => 'Pass', 'remarks' => 'Ready in FG Store', 'save_by' => '1', 'save_date' => $now,
    'dispatch_id' => 0, 'dispatch_details_id' => 0,
]);
$sp4_id = ins($db, 'qc_test1', [
    'qc_log_test_id' => $qclog1, 'prod_entry_id' => $pe1_id, 'coil_no' => 'SP-GI300-04',
    'coil_weight' => 125.00, 'length_mtr' => 3521.00, 'no_of_joints' => 0, 'finish_size' => 3.008,
    'lay_length' => 22.05, 'breaking_load_kn' => 6.170, 'breaking_load' => 629.10, 'uts' => 180.80,
    'elongation_pct' => 3.20, 'torsion_test' => 32, 'bend_test' => 14, 'zinc_coating' => 64.80,
    'surface_check' => 'Smooth Tight Lay', 'internal_status' => 'Pass', 'external_status' => 'Pass',
    'qc_decision' => 'Pass', 'remarks' => 'Ready in FG Store', 'save_by' => '1', 'save_date' => $now,
    'dispatch_id' => 0, 'dispatch_details_id' => 0,
]);
// Spool 5 (18 Kg Fail -> Red Bin!)
$sp5_fail_id = ins($db, 'qc_test1', [
    'qc_log_test_id' => $qclog1, 'prod_entry_id' => $pe1_id, 'coil_no' => 'SP-GI300-05-RB',
    'coil_weight' => 18.00, 'length_mtr' => 506.00, 'no_of_joints' => 2, 'finish_size' => 3.160,
    'lay_length' => 24.80, 'breaking_load_kn' => 5.600, 'breaking_load' => 571.00, 'uts' => 168.00,
    'elongation_pct' => 2.50, 'torsion_test' => 24, 'bend_test' => 10, 'zinc_coating' => 62.00,
    'surface_check' => 'Loose Outer Strand / Birdcaging', 'internal_status' => 'Fail', 'external_status' => 'Fail',
    'qc_decision' => 'Fail', 'nc_reason' => 'Loose outer strand & oversize dia 3.16mm at bobbin run-out',
    'remarks' => 'Quarantined in Red Bin', 'save_by' => '1', 'save_date' => $now,
]);

// QC Log #2 for SS 1.50mm Strand
$qclog2 = ins($db, 'qc_log_test', [
    'qc_batch_no'           => 'QCB-2026-002',
    'prod_entry_id'         => $pe2_id,
    'plan_id'               => $plan2_id,
    'customer_id'           => 1,
    'entry_date'            => $today,
    'shift'                 => 'Shift A',
    'mc_no'                 => 12,
    'product_id'            => 6,
    'product_grade'         => 103,
    'material_type'         => 'SS',
    'construction'          => '1x19',
    'finish_size'           => 1.502,
    'metallic_area'         => 1.3430,
    'operator1'             => 'Vikram Singh',
    'inspector_name'        => 'Priya Verma',
    'spool_from'            => 'SP-SS150-01',
    'spool_to'              => 'SP-SS150-02',
    'total_coils'           => 2,
    'total_pass_coils'      => 2,
    'total_deviation_coils' => 0,
    'total_fail_coils'      => 0,
    'total_weight_kg'       => 220.00,
    'remarks'               => 'Both SS 304 1x19 spools passed all tensile & lay checks',
    'status'                => 'Active',
    'save_by'               => '1',
    'save_date'             => $now,
]);
ins($db, 'qc_test1', [
    'qc_log_test_id' => $qclog2, 'prod_entry_id' => $pe2_id, 'coil_no' => 'SP-SS150-01',
    'coil_weight' => 110.00, 'length_mtr' => 10012.00, 'no_of_joints' => 0, 'finish_size' => 1.502,
    'lay_length' => 14.00, 'breaking_load_kn' => 2.480, 'breaking_load' => 252.90, 'uts' => 224.00,
    'elongation_pct' => 2.80, 'torsion_test' => 36, 'bend_test' => 15, 'zinc_coating' => 0.00,
    'surface_check' => 'Bright Clean G304', 'internal_status' => 'Pass', 'external_status' => 'Pass',
    'qc_decision' => 'Pass', 'remarks' => 'Ready for Dispatch', 'save_by' => '1', 'save_date' => $now,
    'dispatch_id' => 0, 'dispatch_details_id' => 0,
]);
ins($db, 'qc_test1', [
    'qc_log_test_id' => $qclog2, 'prod_entry_id' => $pe2_id, 'coil_no' => 'SP-SS150-02',
    'coil_weight' => 110.00, 'length_mtr' => 10013.00, 'no_of_joints' => 0, 'finish_size' => 1.500,
    'lay_length' => 14.05, 'breaking_load_kn' => 2.490, 'breaking_load' => 253.90, 'uts' => 224.50,
    'elongation_pct' => 2.85, 'torsion_test' => 36, 'bend_test' => 15, 'zinc_coating' => 0.00,
    'surface_check' => 'Bright Clean G304', 'internal_status' => 'Pass', 'external_status' => 'Pass',
    'qc_decision' => 'Pass', 'remarks' => 'Ready for Dispatch', 'save_by' => '1', 'save_date' => $now,
    'dispatch_id' => 0, 'dispatch_details_id' => 0,
]);

// Red Bin Log + Linked 5-Why
$rb_id = ins($db, 'erp_red_bin_logs', [
    'company_id'        => $cid,
    'entry_date'        => $d_m1,
    'shift'             => 'Shift A',
    'mc_id'             => 14,
    'mc_name'           => '250/6 TS-01',
    'product_id'        => 15,
    'product_name'      => '3.00 mm Rope (7x7) GI',
    'grade_name'        => '62A',
    'spool_lot_no'      => 'SP-GI300-05-RB (HEAT-GI325-26A)',
    'defect_category'   => 'Loose Strand / Birdcaging',
    'qty_kg'            => 18.00,
    'spool_count'       => 1,
    'disposition'       => 'Scrap',
    'root_cause'        => 'Payoff bobbin #4 brake band glazed causing sudden tension drop near bobbin empty point',
    'corrective_action' => 'Replaced brake friction liner on Cradle #4 & added low-wire optical stop check to CLIT sheet',
    'status'            => 'Open',
    'recorded_by'       => 'Priya Verma',
    'created_at'        => $now,
]);
ins($db, 'erp_why_why', [
    'company_id'     => $cid,
    'source_type'    => 'redbin',
    'source_id'      => $rb_id,
    'problem_title'  => 'Loose Outer Strand / Birdcaging on 3.00 mm Rope (7x7) GI (Spool SP-GI300-05-RB)',
    'entry_date'     => $d_m1,
    'dept'           => 'Quality',
    'mc_or_item'     => '250/6 TS-01 — 3.00 mm Rope (7x7) GI',
    'why1'           => 'Outer strand #4 loosened and flared (dia 3.16mm vs 3.10mm max) during final 500m of run.',
    'why2'           => 'Back-tension on Cradle #4 dropped below 1.8 kgf as bobbin diameter reduced.',
    'why3'           => 'Friction brake liner on Cradle #4 was oil-glazed and slipping.',
    'why4'           => 'Excess grease from cradle bearing seeped onto the brake drum during shift run.',
    'why5'           => 'CLIT Lubrication standard did not specify grease gun shot limit (2 shots max) on cradle bearings.',
    'root_cause'     => 'Over-greasing of cradle bearing glazed Cradle #4 brake liner, causing tension loss at low bobbin level.',
    'countermeasure' => 'Replaced brake liner, cleaned drum, marked 2-shot grease limit on CLIT Sheet MCI-MNT-CLIT-01.',
    'responsibility' => 'Rajesh Kumar',
    'target_date'    => $d_p5,
    'status'         => 'Open',
    'updated_by'     => 'admin',
]);

/* =========================================================================
 * I. DISPATCH TAX INVOICE + DOUBLE-ENTRY SALES VOUCHER + E-WAY/IRN + REELS
 * ========================================================================= */
// 500 Kg @ 168 = 84,000 + 18% IGST 15,120 = 99,120
$v_sal = ins($db, 'acc_vouchers', [
    'voucher_no'   => 'SAL-2026-001',
    'date'         => $today,
    'type'         => 'Sales',
    'narration'    => 'Tax Invoice L0001 to Abc — 500 Kg 3.00 mm Rope (7x7) GI (Spools SP-GI300-01, SP-GI300-02)',
    'total_amount' => 99120.00,
    'status'       => 'Active',
]);
ins($db, 'acc_voucher_entries', ['voucher_id' => $v_sal, 'ledger_id' => 306, 'entry_type' => 'Dr', 'amount' => 99120.00]);
ins($db, 'acc_voucher_entries', ['voucher_id' => $v_sal, 'ledger_id' => 4,   'entry_type' => 'Cr', 'amount' => 99120.00]);

$disp1_id = ins($db, 'dispatch', [
    'customer_id'           => 1,
    'customer_schedule_id'  => $sch1_id,
    'transport_mode'        => 'By Road',
    'transport_id'          => 1,
    'vehicle_no'            => 'RJ40GA7781',
    'place_of_supply'       => 'Delhi (07)',
    'discount_offer'        => '0',
    'total_before_dis'      => '84000.00',
    'other_discount_per'    => '0',
    'discount'              => '0.00',
    'isexport'              => 'No',
    'tod_per'               => '0',
    'tod_cost_val'          => '0',
    'amortisation_cost_per' => '0',
    'amortisation_cost_val' => '0',
    'total'                 => '84000.00',
    'scheme'                => '0',
    'ffc_amt'               => '0',
    'laber_charge'          => '0',
    'sgst_per'              => '0',
    'sgst_val'              => '0.00',
    'cgst_per'              => '0',
    'cgst_val'              => '0.00',
    'igst_per'              => '18',
    'igst_val'              => '15120.00',
    'tds_per'               => '0',
    'tds_val'               => '0.00',
    'roundoff'              => '0.00',
    'grandtotal'            => '99120.00',
    'grandtotal2'           => '99120.00',
    'remarks'               => 'Dispatched 2 Wooden Reels with Mill-Linked Test Certificate TC-2026-001',
    'voucher_id'            => $v_sal,
    'entry_date'            => $today,
    'dispatch_no'           => 1,
    'fin_year'              => 2025,
    'type_of_bill'          => 'GST Invoice',
    'is_it_cancel'          => 0,
    'save_by'               => '1',
    'save_date'             => $now,
    'update_by'             => '1',
    'update_date'           => $today,
    'transporter_name'      => 'Shree Shyam Roadlines',
    'lr_no'                 => 'SSR-4410',
    'lr_date'               => $today,
    'eway_bill_no'          => '741588291044',
    'driver_name'           => 'Sohan Lal',
    'driver_phone'          => '9812345670',
    'freight_type'          => 'To Pay',
    'payment_terms'         => '30 Days Net',
    'tc_no'                 => 'TC-2026-001',
]);
$dd1_id = ins($db, 'dispatch_details', [
    'dispatch_id'                  => $disp1_id,
    'customer_schedule_id'         => $sch1_id,
    'customer_schedule_details_id' => $sch1_d1,
    'product_id'                   => 15,
    'qty'                          => '500.00',
    'unit_name'                    => 'Kg',
    'hsn'                          => '7312',
    'package_no'                   => '2',
    'rate'                         => '168.00',
    'total_amt'                    => '84000.00',
    'save_by'                      => '1',
    'save_date'                    => $today,
    'update_by'                    => '1',
    'update_date'                  => $today,
    'packing_type'                 => 'Wooden Reel',
    'gross_weight'                 => 528.00,
    'spool_batch_no'               => 'QCB-2026-001',
    'spool_ids'                    => $sp1_id . ',' . $sp2_id,
    'spool_nos'                    => 'SP-GI300-01,SP-GI300-02',
]);

// Lock spools 1 & 2 to Dispatch #1 for 100% Forward/Backward Traceability!
$db->query("UPDATE qc_test1 SET dispatch_id=$disp1_id, dispatch_details_id=$dd1_id, dispatched_date='$today' WHERE id IN ($sp1_id, $sp2_id)");

// GST E-Way Bill & E-Invoice Meta
ins($db, 'erp_gst_dispatch_meta', [
    'company_id'        => $cid,
    'dispatch_id'       => $disp1_id,
    'ewb_no'            => '741588291044',
    'ewb_date'          => $today,
    'ewb_valid_till'    => $d_p5,
    'distance_km'       => 82,
    'transporter_gstin' => '08AABCS9911K1Z2',
    'vehicle_no'        => 'RJ40GA7781',
    'irn_no'            => 'a8f392c1b04e8871d2c34901fe7721a90012bc34d99e8f1200ab34cd56ef7890',
    'ack_no'            => '112614890234112',
    'ack_date'          => $today,
    'status'            => 'Generated',
]);

// Returnable Reels Master & Dispatch Movement
$reel1 = ins($db, 'erp_reel_master', [
    'company_id'        => $cid,
    'reel_code'         => 'REEL-WD-500',
    'reel_name'         => 'Heavy Wooden Flange Reel 500mm',
    'reel_type'         => 'Wooden Returnable',
    'flange_dia_mm'     => '500',
    'tare_wt_kg'        => 14.00,
    'capacity_kg'       => 260.00,
    'deposit_value'     => 1200.00,
    'total_owned'       => 20,
    'in_plant_qty'      => 18,
    'with_customer_qty' => 2,
    'damaged_qty'       => 0,
    'status'            => 'Active',
    'created_at'        => $now,
]);
ins($db, 'erp_reel_movements', [
    'company_id'      => $cid,
    'move_date'       => $today,
    'move_type'       => 'Outward with Dispatch',
    'reel_id'         => $reel1,
    'customer_id'     => 1,
    'customer_name'   => 'Abc',
    'ref_invoice_no'  => 'L0001',
    'qty'             => 2,
    'due_return_date' => $d_p30,
    'deposit_amount'  => 2400.00,
    'remarks'         => 'Sent 2 Wooden Reels with SP-GI300-01 & SP-GI300-02',
    'created_by'      => 'admin',
    'created_at'      => $now,
]);

/* =========================================================================
 * J. SALES RETURN + CUSTOMER COMPLAINT CAPA + 6M FISHBONE + 5-WHY
 * ========================================================================= */
$srn_id = ins($db, 'sales_return', [
    'srn_no'            => 'SRN-2026-001',
    'return_date'       => $today,
    'dispatch_id'       => $disp1_id,
    'dispatch_no'       => 'L0001',
    'customer_id'       => 1,
    'return_scope'      => 'Partial Outer Layer Cut',
    'material_status'   => 'Received at Factory',
    'received_date'     => $today,
    'received_gate_pass'=> 'IGP-SRN-01',
    'received_net_wt'   => 12.00,
    'received_remarks'  => 'Transit fork-lift nick damaged outer 2 turns (12 Kg) on Reel #2',
    'resolution_type'   => 'Credit Note / Refund',
    'payment_status'    => 'Unpaid',
    'settlement_mode'   => 'Credit Note',
    'credit_note_no'    => 'CN-2026-001',
    'credit_note_date'  => $today,
    'total_return_qty'  => 12.00,
    'taxable_amount'    => 2016.00,
    'igst_per'          => 18.00,
    'igst_val'          => 362.88,
    'grand_total'       => 2378.88,
    'overall_defect'    => 'Transit Handling Outer Wrap Nick',
    'remarks'           => 'Quarantined & linked to CAPA-2026-001 for Heavy Edge Lagging upgrade',
    'status'            => 'Active',
    'save_by'           => '1',
    'save_date'         => $now,
]);
ins($db, 'sales_return_items', [
    'srn_id'              => $srn_id,
    'dispatch_details_id' => $dd1_id,
    'product_id'          => 15,
    'grade_id'            => 1,
    'product_name'        => '3.00 mm Rope (7x7) GI',
    'grade_name'          => '62A',
    'hsn'                 => '7312',
    'dispatched_qty'      => 500.00,
    'return_qty'          => 12.00,
    'unit_name'           => 'Kg',
    'rate'                => 168.00,
    'amount'              => 2016.00,
    'returned_spool_ids'  => (string)$sp2_id,
    'returned_spool_nos'  => 'SP-GI300-02',
    'defect_category'     => 'Packing / Transit Damage',
    'defect_details'      => 'Outer wrap scratched during customer unloading without wooden lagging battens',
    'rework_qty'          => 10.00,
    'scrap_qty'           => 2.00,
    'scrap_rate'          => 35.00,
    'scrap_value'         => 70.00,
    'disposition_status'  => 'Quarantined',
    'disposition_date'    => $today,
    'disposition_remarks' => '10 Kg good length re-spooled, 2 Kg nicked wire scrapped',
]);

$capa_id = ins($db, 'erp_capa_complaints', [
    'company_id'           => $cid,
    'capa_no'              => 'CAPA-2026-001',
    'complaint_date'       => $today,
    'customer_id'          => 1,
    'customer_name'        => 'Abc',
    'invoice_no'           => 'L0001',
    'product_name'         => '3.00 mm Rope (7x7) GI',
    'grade_name'           => '62A',
    'spool_batch_no'       => 'SP-GI300-02',
    'affected_qty_kg'      => 12.00,
    'severity'             => 'Medium',
    'defect_category'      => 'Packing / Outer Layer Nick',
    'd2_problem_desc'      => 'Outer 2 turns (12 Kg) of 3.00 mm 7x7 GI Rope on Reel SP-GI300-02 sustained handling nick during transit/unloading.',
    'd3_containment'       => 'Issued Credit Note CN-2026-001 for 12 Kg and inspected remaining FG reels SP-GI300-03 & 04.',
    'd4_root_cause'        => 'Reel shipped with stretch film only; missing HDPE corrugated flange guard sheet over outer rope layer.',
    'd5_corrective_action' => 'Added 3mm HDPE protective wrap sheet + dual steel strapping over every wooden reel >= 200 Kg.',
    'd6_preventive_action' => 'Updated Rewinding & Packing SOP (MCI-PROD-SOP-04) & Dispatch PDIR mandatory packing check.',
    'owner_name'           => 'Priya Verma',
    'target_close_date'    => $d_p5,
    'status'               => 'In Progress (8D)',
    'created_by'           => 'admin',
    'created_at'           => $now,
]);
ins($db, 'erp_fishbone', [
    'company_id'         => $cid,
    'capa_id'            => $capa_id,
    'effect_title'       => 'Outer 2 turns nicked on 3.00 mm Rope (7x7) GI Wooden Reel during transit (CAPA-2026-001)',
    'entry_date'         => $today,
    'mc_or_item'         => '3.00 mm Rope (7x7) GI — Reel SP-GI300-02',
    'man_causes'         => "Loader handled reel by fork tine edge instead of centre spindle\nPacking helper skipped outer HDPE buffer wrap",
    'machine_causes'     => "Rewinding M/C-01 filled reel up to 12mm of flange rim (low clearance)",
    'material_causes'    => "Single-layer 23-micron stretch film insufficient against metal contact\nNo HDPE corrugated protective sheet used",
    'method_causes'      => "Packing checklist did not mandate HDPE guard sheet for >=200 Kg wooden reels",
    'measurement_causes' => "Free flange rim clearance (<25mm) not checked during PDIR visual check",
    'env_causes'         => "Mixed cargo truck floor vibration during 82 km road transit",
    'suspected_root'     => 'Insufficient flange rim clearance (<25mm) + absence of 3mm HDPE outer protective sheet on >=200 Kg wooden reels.',
    'updated_by'         => 'admin',
]);
ins($db, 'erp_why_why', [
    'company_id'     => $cid,
    'source_type'    => 'capa',
    'source_id'      => $capa_id,
    'problem_title'  => 'Outer layer transit nick on 3.00 mm Rope (7x7) GI Reel SP-GI300-02 (CAPA-2026-001)',
    'entry_date'     => $today,
    'dept'           => 'Quality',
    'mc_or_item'     => '3.00 mm Rope (7x7) GI',
    'why1'           => 'Customer found outer 2 turns (12 Kg) nicked upon unloading Reel SP-GI300-02.',
    'why2'           => 'Forklift tine brushed against the exposed outer wire layer.',
    'why3'           => 'Only thin stretch film covered the wire rope and flange clearance was just 12mm.',
    'why4'           => '3mm HDPE protective wrap sheet and 25mm minimum flange clearance rule were not specified for 250 Kg reels.',
    'why5'           => 'Packing PDIR checklist lacked a mandatory outer-armor & rim-clearance checkpoint.',
    'root_cause'     => 'Missing mandatory 3mm HDPE outer protective wrap & >=25mm flange clearance check in Packing PDIR.',
    'countermeasure' => 'Enforced 3mm HDPE protective sheet + >=25mm rim clearance on all wooden reels in PDIR.',
    'responsibility' => 'Priya Verma',
    'target_date'    => $d_p5,
    'status'         => 'Open',
    'updated_by'     => 'admin',
]);

/* =========================================================================
 * K. MAINTENANCE BREAKDOWNS + 5-WHY, PM, ENERGY METER, AMC, TOOLING & MSA
 * ========================================================================= */
$bd1_id = ins($db, 'maint_problem', [
    'company_id'                  => $cid,
    'prod_entry_id'               => $pe1_id,
    'entry_date'                  => $d_m2,
    'dept'                        => 'Maintenance',
    'type'                        => 'Mechanical',
    'machine_impact'              => 'Partial Slowdown',
    'type2'                       => 'Breakdown',
    'mc_no'                       => '6', // 165/6 TS-01
    'problem_type_id'             => 1,
    'problem'                     => 'Cradle #3 payoff tension spring broken & guide pulley worn on 165/6 TS-01',
    'break_down_date'             => $d_m2,
    'break_down_time'             => '11:15:00',
    'repair_start_date'           => $d_m2,
    'repair_start_time'           => '11:25:00',
    'person'                      => 'Rajesh Kumar',
    'shift_incharge1'             => 'Manu Sharma',
    'action_taken'                => 'Replaced tension spring & ceramic guide pulley; verified equal 1.8 kgf payoff tension across all 6 bobbins',
    'part_change'                 => 'Tension Spring TS-165-S3 + Ceramic Guide Pulley',
    'parts_cost'                  => 850.00,
    'labour_cost'                 => 0.00,
    'total_cost'                  => 850.00,
    'attend_by'                   => 'Vikram Singh',
    'active'                      => 'Completed',
    'comp_date'                   => $d_m2,
    'comp_time'                   => '12:20:00',
    'next_pm_date'                => $d_p15,
    'breakdown_total_time_in_min' => 65,
    'production_loss_kg'          => 18.00,
    'checked_by'                  => 'Manu Sharma',
    'shift_incharge2'             => 'Manu Sharma',
    'md_review'                   => 'Keep 6 spare ceramic pulleys & springs in store',
    'qc_remarks'                  => 'First-off strand lay checked OK after repair',
    'shift'                       => 'Shift A',
    'type_of_work'                => 'In-House',
    'root_cause'                  => 'Fatigue failure of tension spring after 1,400 running hours without preventive replacement',
    'priority'                    => 'High',
    'rating'                      => 5,
    'save_by'                     => '1',
    'save_date'                   => $d_m2,
    'update_by'                   => '1',
    'update_date'                 => $d_m2,
]);
ins($db, 'erp_why_why', [
    'company_id'     => $cid,
    'source_type'    => 'breakdown',
    'source_id'      => $bd1_id,
    'problem_title'  => 'Cradle #3 payoff tension spring broken on 165/6 TS-01 Tubular Strander',
    'entry_date'     => $d_m2,
    'dept'           => 'Maintenance',
    'mc_or_item'     => '165/6 TS-01',
    'why1'           => 'Machine tripped on wire break sensor because Cradle #3 tension spring snapped.',
    'why2'           => 'Spring coil developed micro-crack from high-cycle fatigue + wire groove friction on guide pulley.',
    'why3'           => 'Ceramic guide pulley bearing had stiffened, increasing spring oscillation load.',
    'why4'           => 'Pulley free-spin check was only done monthly instead of weekly PM.',
    'why5'           => 'No preventive replacement life (1,200 hrs) defined for cradle springs in PM schedule.',
    'root_cause'     => 'Stiff guide pulley bearing accelerated spring fatigue; PM schedule lacked weekly free-spin check.',
    'countermeasure' => 'Added weekly cradle pulley free-spin check & 1,200-hr spring replacement to PM Schedule.',
    'responsibility' => 'Vikram Singh',
    'target_date'    => $d_p5,
    'status'         => 'Closed',
    'updated_by'     => 'admin',
]);

// Preventive Maintenance Schedule & Log
$pm_id = ins($db, 'erp_pm_schedules', [
    'company_id'      => $cid,
    'machine_id'      => 14,
    'machine_name'    => '250/6 TS-01',
    'task_title'      => 'Weekly Tubular Rotor Bearing Greasing, Cradle Brake Liner & Wire Break Sensor Test',
    'checklist_items' => '1. Rotor main bearings (2 shots EP2)\n2. 6x Cradle brake tension check\n3. Preformer rollers wear\n4. Emergency wire-break trip test',
    'frequency_days'  => 7,
    'frequency_label' => 'Weekly',
    'last_done_date'  => $d_m1,
    'next_due_date'   => $d_p5,
    'assigned_to'     => 'Vikram Singh',
    'status'          => 'Active',
    'created_at'      => $now,
]);
ins($db, 'erp_pm_logs', [
    'company_id'    => $cid,
    'schedule_id'   => $pm_id,
    'machine_id'    => 14,
    'done_date'     => $d_m1,
    'done_by'       => 'Vikram Singh',
    'findings'      => 'All 6 cradle brakes balanced at 2.0 kgf; wire-break trip sensor responded in 0.4 sec',
    'parts_used'    => 'EP-2 Lithium Grease 100g + 1 Brake Liner Pad',
    'next_due_date' => $d_p5,
    'created_at'    => $now,
]);

// 3 Days Gate Energy Meter Readings (including today!)
$energy_days = [
    [$d_m2, 14200.00, 14510.00, 310.00, 14680.00, 14998.00, 318.00, 0.975, 48.5, 8.50, 2635.00],
    [$d_m1, 14510.00, 14895.00, 385.00, 14998.00, 15390.00, 392.00, 0.982, 52.0, 8.50, 3272.50],
    [$today,14895.00, 15215.00, 320.00, 15390.00, 15716.00, 326.00, 0.981, 49.2, 8.50, 2720.00],
];
foreach ($energy_days as $ed) {
    ins($db, 'energy_gate_reading', [
        'company_id'         => $cid,
        'reading_date'       => $ed[0],
        'reading_time'       => '08:30 AM',
        'meter_name'         => 'Main HT/LT Gate Meter',
        'prev_kwh'           => $ed[1],
        'curr_kwh'           => $ed[2],
        'multiplying_factor' => 1.00,
        'units_kwh'          => $ed[3],
        'prev_kvah'          => $ed[4],
        'curr_kvah'          => $ed[5],
        'units_kvah'         => $ed[6],
        'power_factor'       => $ed[7],
        'max_demand_kva'     => $ed[8],
        'dg_hours'           => 0.00,
        'dg_units_kwh'       => 0.00,
        'dg_diesel_ltr'      => 0.00,
        'rate_per_unit'      => $ed[9],
        'total_cost'         => $ed[10],
        'recorded_by'        => 'Manu Sharma',
        'remarks'            => 'Healthy PF > 0.97',
        'save_by'            => '1',
        'save_date'          => $now,
    ]);
}

// AMC Contract & Tooling Life
ins($db, 'maint_amc_contracts', [
    'company_id'       => $cid,
    'amc_no'           => 'AMC-2026-001',
    'vendor_name'      => 'AirPower Screw Compressor Services',
    'contact_person'   => 'Deepak Sharma',
    'vendor_phone'     => '9810445566',
    'start_date'       => $d_m5,
    'end_date'         => $d_p365,
    'total_months'     => 12,
    'machines_covered' => 'Air Compressor + Dryer Unit',
    'annual_amount'    => 18000.00,
    'monthly_amount'   => 1500.00,
    'payment_mode'     => 'Quarterly NEFT',
    'scope_mechanical' => 1,
    'scope_electrical' => 1,
    'scope_compressor' => 1,
    'visits_terms'     => '4 Quarterly Preventive Visits + Unlimited Breakdown Calls',
    'response_terms'   => 'Within 6 Hours',
    'status'           => 'Active',
    'remarks'          => 'Covers air filter, oil separator check & valve tuning',
    'created_by'       => 'admin',
    'created_at'       => $now,
]);
ins($db, 'erp_tooling_life', [
    'company_id'     => $cid,
    'tool_code'      => 'DIE-CLOSING-300',
    'tool_name'      => 'Tungsten Carbide Closing Die 3.00mm (7x7)',
    'machine_name'   => '250/6 TS-01',
    'rated_life_mtr' => 150000,
    'used_mtr'       => 21632,
    'installed_date' => $d_m2,
    'status'         => 'Active',
    'remarks'        => '14.4% life used — bore clean',
    'updated_at'     => $now,
]);

// Instrument Calibration & MSA History (INST-01 Digital Micrometer & INST-03 Tensile Machine)
ins($db, 'erp_msa_history', [
    'company_id'     => $cid,
    'instrument_id'  => 1,
    'test_date'      => $d_m2,
    'test_type'      => 'Gauge R&R (10x3x3)',
    'reading_type'   => 'Variable',
    'grr_pct'        => 6.40,
    'kappa_val'      => 0.000,
    'result_status'  => 'Acceptable (<10%)',
    'next_due_date'  => $d_p90,
    'tested_by'      => 'Priya Verma',
    'cert_report_no' => 'MSA-2026-001',
    'remarks'        => 'Tested on 0.300mm to 0.600mm fine wires across 3 operators (%GRR = 6.4% Excellent)',
    'created_at'     => $now,
]);
$db->query("UPDATE erp_calibrations SET last_msa_date='$d_m2', next_msa_due_date='$d_p90', last_msa_result='Acceptable (%GRR 6.4%)' WHERE id=1");

/* =========================================================================
 * L. HR ATTENDANCE (TODAY FOR ALL 5 ACTIVE EMPLOYEES), APPLICATIONS, TRAINING & SKILL MATRIX
 * ========================================================================= */
$db->query("DELETE FROM daily_attendance WHERE entry_date = '$today'");
foreach (['0203', '1111', 'EMP1001', 'EMP1002', 'EMP1003'] as $idx => $ec) {
    ins($db, 'daily_attendance', [
        'company_id'        => $cid,
        'entry_date'        => $today,
        'emp_code'          => $ec,
        'bio_code'          => $ec,
        'shift'             => 'A',
        'shift_in_time'     => $today . ' 08:00:00',
        'in_time_mc'        => $today . ' 07:56:00',
        'in_time'           => $today . ' 07:56:00',
        'in_min_late_early' => 0,
        'in_status'         => 'P',
        'shift_out_time'    => $today . ' 20:00:00',
        'out_time_mc'       => $today . ' 20:02:00',
        'out_time'          => $today . ' 20:02:00',
        'shift_out_time2'   => $today . ' 20:00:00',
        'out_min_late_early'=> 0,
        'out_status'        => 'P',
        'duty_hours'        => '12:00',
        'dutyMin'           => 720,
        'full_day_duty'     => 'P',
        'get_ot'            => 'Yes',
        'extra_min'         => 240,
        'duty_type'         => 'P',
        'ot_hours'          => '4.0',
        'location'          => 'Plant-1',
        'machine_id'        => (string)(6 + $idx),
        'save_from'         => 'Manual',
        'save_by'           => '1',
        'save_date'         => $now,
        'update_by'         => '1',
        'update_date'       => $now,
    ]);
}

ins($db, 'emp_leave', [
    'company_id' => $cid, 'emp_code' => 'EMP1002', 'reason_for' => 'Personal Work',
    'reason' => 'Family function', 'ask_total_days' => 1, 'ask_from_date' => $d_p5, 'ask_to_date' => $d_p5,
    'approve_from_date' => $d_p5, 'approve_to_date' => $d_p5, 'approve_total_days' => 1,
    'no_of_sl' => 0, 'no_of_cl' => 1, 'no_of_el' => 0, 'no_of_pl' => 0,
    'address_on_leave' => 'Tapukara', 'save_by' => '1', 'save_date' => $now, 'update_by' => '1', 'update_date' => $now,
    'sign_supervisor' => 'Yes', 'sup_name' => 'Manu Sharma', 'sign_dept_hod' => 'Approved',
    'sign_hr' => 'Approved', 'sign_plant_head' => 'Approved', 'status' => 'Approved', 'stage' => 1,
]);
ins($db, 'emp_advance', [
    'company_id' => $cid, 'emp_code' => 'EMP1001', 'reason_for' => 'Festival / Medical',
    'ask_amount' => '3000', 'ask_date' => $d_m2, 'approve_amount' => '3000', 'payment_type' => 'Bank Transfer',
    'status' => 'Approved', 'remarks' => 'Deduct from current month salary', 'save_by' => '1',
    'save_date' => $now, 'update_by' => '1', 'update_date' => $now,
]);
ins($db, 'emp_other_application', [
    'company_id' => $cid, 'emp_code' => '1111', 'type' => 'On Duty (OD)', 'entry_date' => $d_m1,
    'description' => 'Visit to Bhiwadi die vendor & calibration lab', 'subject' => 'Vendor Technical Visit',
    'action' => 'Approved', 'amount' => '350', 'remarks' => 'Fuel allowance', 'work_type' => 'Official',
    'vehical_name' => 'Bike', 'km_start' => 12400, 'km_end' => 12442, 'time_out' => '14:00:00',
    'duty_off' => 'No', 'time_in' => '16:30:00', 'sup_id' => '1', 'entry_time' => '14:00:00',
    'location' => 'Bhiwadi', 'accident_type' => '', 'accident_nature' => '', 'accident_action' => '',
    'accident_root' => '', 'accident_factors' => '', 'status' => 'Approved', 'stage' => 1,
    'save_by' => '1', 'save_date' => $now, 'update_by' => '1', 'update_date' => $now,
]);
ins($db, 'emp_reimbursement_master', [
    'company_id' => $cid, 'emp_code' => 'EMP1003', 'entry_date' => $d_m1,
    'subject' => 'Courier charges for NABL test sample dispatch', 'amount' => 420,
    'remarks' => 'Receipt attached', 'adjust_in_salary' => 'Yes', 'status' => 'Approved',
    'save_date' => $now, 'update_date' => $now, 'save_by' => 1, 'update_by' => 1,
]);
ins($db, 'emp_tds', [
    'company_id' => $cid, 'entry_date' => $today, 'emp_code' => '1111', 'amount' => 500,
    'remarks' => 'Monthly TDS provision', 'status' => 'Active', 'adjust_in_salary' => 'Yes',
    'save_by' => 1, 'save_date' => $now, 'update_date' => $now, 'update_by' => 1,
]);

// ISO Training & Operator x Machine Skill Matrix
ins($db, 'iso_training', [
    'company_id'     => $cid,
    'training_date'  => $d_m2,
    'topic'          => 'Tubular Strander Payoff Tension Balancing, Preforming & Wire Break Prevention',
    'training_type'  => 'On-the-Job (OJT)',
    'department'     => 'Production & QC',
    'trainer_name'   => 'Manu Sharma',
    'attendees'      => 'Rajesh Kumar (EMP1001), Vikram Singh (EMP1002), Priya Verma (EMP1003)',
    'attendee_count' => 3,
    'duration_hrs'   => 2.0,
    'effectiveness'  => 'Effective (Score 90%)',
    'remarks'        => 'Operators demonstrated equal brake tension setting & no-flare rope cut test',
    'created_by'     => 'admin',
    'created_at'     => $now,
]);
foreach ([
    [3, 6, 4], [3, 12, 3], [3, 14, 4], [3, 15, 4], [3, 16, 3], // Rajesh Kumar (L3/L4)
    [4, 6, 3], [4, 12, 4], [4, 14, 3], [4, 15, 3], [4, 16, 4], // Vikram Singh (L3/L4)
    [5, 17, 4], [2, 14, 4], [2, 17, 4],                        // Priya Verma & Manu Sharma
] as $sm) {
    ins($db, 'iso_skill_matrix', [
        'company_id' => $cid, 'emp_id' => $sm[0], 'mc_id' => $sm[1], 'skill_level' => $sm[2], 'updated_at' => $now,
    ]);
}

/* =========================================================================
 * M. ACCOUNTS RECEIPT/PAYMENT/EXPENSE VOUCHERS, DAILY CASHBOOK & COSTING
 * ========================================================================= */
// Voucher #4: Customer Receipt from Abc (₹80,000 PI Advance + ₹50,000 against Invoice L0001 = ₹1,30,000? Let's receive ₹80,000 so ₹19,120 remains in AR Ageing!)
$v_rcpt = ins($db, 'acc_vouchers', [
    'voucher_no'   => 'RCPT-2026-001',
    'date'         => $today,
    'type'         => 'Receipt',
    'narration'    => 'NEFT payment received from Abc against PI-2026-001 / Tax Invoice L0001',
    'total_amount' => 80000.00,
    'status'       => 'Active',
]);
ins($db, 'acc_voucher_entries', ['voucher_id' => $v_rcpt, 'ledger_id' => 2,   'entry_type' => 'Dr', 'amount' => 80000.00, 'clearance_date' => $today]);
ins($db, 'acc_voucher_entries', ['voucher_id' => $v_rcpt, 'ledger_id' => 306, 'entry_type' => 'Cr', 'amount' => 80000.00]);

// Voucher #5: Partial Payment to Supplier Shree Balaji Fine Wires (₹2,00,000 via SBI; ₹1,48,218 remains in AP Ageing!)
$v_pay = ins($db, 'acc_vouchers', [
    'voucher_no'   => 'PAY-2026-001',
    'date'         => $today,
    'type'         => 'Payment',
    'narration'    => 'Part payment via RTGS to Shree Balaji Fine Wires against Inv SBFW/26-27/114',
    'total_amount' => 200000.00,
    'status'       => 'Active',
]);
ins($db, 'acc_voucher_entries', ['voucher_id' => $v_pay, 'ledger_id' => 308, 'entry_type' => 'Dr', 'amount' => 200000.00]);
ins($db, 'acc_voucher_entries', ['voucher_id' => $v_pay, 'ledger_id' => 2,   'entry_type' => 'Cr', 'amount' => 200000.00, 'clearance_date' => $today]);

// Voucher #6: Electricity Expense Payment (₹8,627.50)
$v_exp = ins($db, 'acc_vouchers', [
    'voucher_no'   => 'PAY-2026-002',
    'date'         => $today,
    'type'         => 'Payment',
    'narration'    => 'Factory power & utility bill payment',
    'total_amount' => 8628.00,
    'status'       => 'Active',
]);
ins($db, 'acc_voucher_entries', ['voucher_id' => $v_exp, 'ledger_id' => 17, 'entry_type' => 'Dr', 'amount' => 8628.00]);
ins($db, 'acc_voucher_entries', ['voucher_id' => $v_exp, 'ledger_id' => 2,  'entry_type' => 'Cr', 'amount' => 8628.00, 'clearance_date' => $today]);

// Daily Cashbook (Karcha / Kamai)
ins($db, 'erp_daily_cashbook', [
    'company_id' => $cid, 'entry_date' => $today, 'entry_type' => 'IN', 'category' => 'Scrap Recovery Sale',
    'party_or_title' => 'Bhiwadi Metal Recyclers (15 Kg GI Wire Tails)', 'amount' => 525.00,
    'payment_mode' => 'Cash', 'ref_no' => 'SCR-INV-01', 'remarks' => 'Cash received at gate',
    'created_by' => 'admin', 'created_at' => $now,
]);
ins($db, 'erp_daily_cashbook', [
    'company_id' => $cid, 'entry_date' => $today, 'entry_type' => 'OUT', 'category' => 'Shop-Floor Consumables',
    'party_or_title' => 'HDPE Reel Guard Sheets & Packing Straps', 'amount' => 1450.00,
    'payment_mode' => 'UPI / Cash', 'ref_no' => 'CB-26-01', 'remarks' => 'For CAPA-2026-001 reel protection',
    'created_by' => 'admin', 'created_at' => $now,
]);

// Product Costing Sheet
ins($db, 'erp_product_costing', [
    'company_id'            => $cid,
    'costing_no'            => 'COST-2026-001',
    'costing_date'          => $d_m4,
    'product_id'            => 15,
    'product_name'          => '3.00 mm Rope (7x7) GI',
    'design_id'             => 29,
    'grade_name'            => '62A',
    'construction'          => '7x7',
    'rm_cost_per_kg'        => 99.32,
    'scrap_loss_pct'        => 2.50,
    'scrap_cost_per_kg'     => 2.48,
    'power_kwh_per_kg'      => 0.850,
    'power_rate_kwh'        => 8.50,
    'power_cost_per_kg'     => 7.23,
    'labour_cost_per_kg'    => 8.50,
    'packing_reel_per_kg'   => 6.47,
    'overhead_per_kg'       => 4.50,
    'total_mfg_cost_per_kg' => 128.50,
    'margin_pct'            => 23.51,
    'suggested_sale_rate'   => 160.63,
    'actual_sale_rate'      => 168.00,
    'remarks'               => 'Healthy 23.5% gross margin verified against live RM landed rates',
    'created_by'            => 'admin',
    'created_at'            => $now,
]);

/* =========================================================================
 * N. ISO 9001 HUBS (5S, SAFETY, FIRE, KAIZEN, AUDITS, RISKS, FEEDBACK), LICENSES, MOM, DWM & IOT
 * ========================================================================= */
ins($db, 'iso_5s_audits', [
    'company_id' => $cid, 'audit_date' => $d_m1, 'area_name' => 'Tubular Stranding & Rope Closing Bay',
    'auditor_name' => 'Manu Sharma', 's1_sort' => 18, 's2_set' => 19, 's3_shine' => 18, 's4_standardize' => 18, 's5_sustain' => 17,
    'total_score' => 90, 'score_pct' => 90.0, 'remarks' => 'Bobbin racks color-coded (Blue=GI 62A, Green=SS G304); Red Bin clearly marked',
    'created_by' => 'admin', 'created_at' => $now,
]);
ins($db, 'iso_safety_logs', [
    'company_id' => $cid, 'event_date' => $d_m2, 'event_type' => 'Near Miss', 'area_name' => 'Bobbin Winding Zone',
    'person_name' => 'Vikram Singh', 'severity' => 'Low',
    'description' => 'Loose wire tail whipped inside hood when guard latch was half-closed',
    'action_taken' => 'Adjusted hood limit-switch interlock so machine cannot start unless guard is 100% latched',
    'status' => 'Closed', 'created_by' => 'admin', 'created_at' => $now,
]);
ins($db, 'iso_fire_safety', [
    'company_id' => $cid, 'equip_code' => 'FE-CO2-01', 'equip_type' => 'CO2 4.5 Kg Extinguisher',
    'location' => 'Main Electrical Panel & Stranding Bay', 'last_check_date' => $today,
    'next_refill_due' => $d_p90, 'remarks' => 'Pressure gauge in green zone, seal intact', 'created_at' => $now,
]);
ins($db, 'iso_fire_safety', [
    'company_id' => $cid, 'equip_code' => 'FE-ABC-02', 'equip_type' => 'ABC Dry Powder 6 Kg',
    'location' => 'RM & FG Store Gate', 'last_check_date' => $today,
    'next_refill_due' => $d_p90, 'remarks' => 'Nozzle clean, wall bracket secure', 'created_at' => $now,
]);
ins($db, 'iso_kaizen', [
    'company_id' => $cid, 'kaizen_date' => $d_m1,
    'idea_title' => 'Color-Coded Bobbin Flange Tags by Wire Dia (0.300 Green, 0.325 Yellow, 0.370 Blue) to Prevent Mix-Up',
    'department' => 'Production', 'submitted_by' => 'Rajesh Kumar', 'benefit_type' => 'Quality & Changeover Speed',
    'est_saving_rs' => 45000.00, 'details' => 'Cut bobbin loading verification time by 8 mins/shift & eliminated wrong-dia loading risk',
    'status' => 'Implemented', 'created_by' => 'admin', 'created_at' => $now,
]);
ins($db, 'iso_audits', [
    'company_id' => $cid, 'record_type' => 'Internal Audit', 'audit_no' => 'IA-2026-Q4-01', 'audit_date' => $d_m2,
    'department' => 'Production & Traceability', 'clause_ref' => 'ISO 9001:2015 Clause 8.5.2',
    'auditor' => 'Priya Verma', 'auditee' => 'Rajesh Kumar', 'finding_type' => 'Positive / Minor Obs',
    'finding_text' => '100% Heat-to-Spool lot traceability verified from SBFW/26-27/114 -> PLN-2026-001 -> TC-2026-001.',
    'root_cause' => 'N/A', 'corrective_action' => 'Continue QR spool tagging on every wooden reel',
    'target_date' => $d_p15, 'closed_date' => $today, 'status' => 'Closed', 'created_by' => 'admin', 'created_at' => $now,
]);
ins($db, 'iso_audits', [
    'company_id' => $cid, 'record_type' => 'MRM', 'audit_no' => 'MRM-2026-12', 'audit_date' => $d_m1,
    'department' => 'Management', 'clause_ref' => 'Clause 9.3',
    'auditor' => 'Manu Sharma', 'auditee' => 'All Dept Heads', 'finding_type' => 'MRM Action',
    'finding_text' => 'Reviewed OEE (89%), Scrap (<2.4%), Customer CAPA-2026-001 packing upgrade & Calibration status.',
    'corrective_action' => 'Maintain scrap <2.5% and 100% same-day RM QC clearance',
    'target_date' => $d_p30, 'status' => 'Open', 'created_by' => 'admin', 'created_at' => $now,
]);
ins($db, 'iso_risks', [
    'company_id' => $cid, 'risk_no' => 'RSK-2026-01', 'process_area' => 'Procurement & RM Wire',
    'impact_type' => 'Risk', 'risk_desc' => 'Sudden Zinc / SS304 wire price spike or low-zinc supplier coil batch',
    'severity' => 4, 'likelihood' => 2, 'rpn_score' => 8,
    'mitigation_plan' => 'Live Supplier Rate Spike Guard on PO + mandatory Incoming RM QC zinc gsm test before store sync',
    'owner_name' => 'Manu Sharma', 'review_date' => $d_p30, 'status' => 'Mitigated', 'created_at' => $now,
]);
ins($db, 'iso_feedback', [
    'company_id' => $cid, 'feedback_date' => $today, 'customer_id' => 1, 'customer_name' => 'Abc',
    'contact_person' => 'Rakesh Gupta', 'quality_score' => 5, 'delivery_score' => 5, 'packing_score' => 4, 'service_score' => 5,
    'overall_pct' => 95.0, 'comments' => 'Wire rope breaking load & lay tightness excellent; add outer HDPE sheet on heavy wooden reels.',
    'action_taken' => 'Implemented 3mm HDPE outer reel protection under CAPA-2026-001', 'created_by' => 'admin', 'created_at' => $now,
]);

// Factory Compliance Licenses
ins($db, 'erp_compliance_licenses', [
    'company_id' => $cid, 'license_name' => 'Factory Act License (RIICO Khushkhera Plant)',
    'category' => 'Statutory', 'license_no' => 'RJ-FAC-2026-4419', 'authority' => 'Chief Inspector of Factories, Rajasthan',
    'issue_date' => $d_m5, 'expiry_date' => $d_p365, 'renewal_cost' => 15000.00,
    'responsible_person' => 'Manu Sharma', 'alert_days_before' => 30, 'status' => 'Active',
    'remarks' => 'Valid for Wire Rope & Strand Manufacturing', 'created_at' => $now,
]);

// MOM, Action Points & Reminder
$mom1 = ins($db, 'mom', [
    'company_id'    => $cid,
    'entry_type'    => 'Task / Reminder',
    'title'         => 'Dispatch Balance 500 Kg 3.00mm GI Rope & 220 Kg SS Strand to Abc',
    'department'    => 'Dispatch',
    'entry_date'    => $today,
    'chair_person'  => 'Manu Sharma',
    'participants'  => 'Rajesh Kumar, Priya Verma',
    'review'        => '250 Kg GI Rope + 220 Kg SS Strand already QC Passed in FG Store; complete remaining 250 Kg GI Rope shift run & bill.',
    'current_status'=> 'In Progress',
    'action_taken'  => 'Spools SP-GI300-03,04 & SP-SS150-01,02 staged in dispatch bay',
    'resp'          => 'Manu Sharma',
    'target_date'   => $d_p5,
    'reminder_time' => '10:00',
    'comp_date'     => null,
    'status'        => 'Pending',
    'md_review'     => 'Priority cash realization',
    'priority'      => 1,
    'priority_label'=> 'High',
    'save_by'       => '1',
    'save_date'     => $today,
]);
ins($db, 'mom_points', [
    'mom_id' => $mom1, 'company_id' => $cid, 'point_no' => 1,
    'topic' => 'Verify 3mm HDPE reel wrap on SP-GI300-03 & 04 before loading',
    'action_plan' => 'Priya Verma to sign PDIR packing check', 'resp_person' => 'Priya Verma',
    'target_date' => $d_p5, 'point_status' => 'Open',
]);
ins($db, 'reminder', [
    'company_id' => $cid, 'event_date' => $d_p5, 'location' => 'Khushkhera', 'customer_id' => 1,
    'task' => 'Follow up balance payment ₹19,120 on Invoice L0001 from Abc', 'repeat_status' => 'Once',
    'next_event_date' => $d_p5, 'dept' => 1, 'mc_no' => 0, 'status' => 'Pending', 'priority' => 'High',
    'show_to' => '1', 'remarks' => '30-day credit check', 'save_by' => 1, 'save_date' => $now, 'update_by' => 1, 'update_date' => $now,
]);

// DWM Checklist Logs (Mark 4 morning tasks done today so DWM shows real progress + remaining tasks!)
$dwm_res = $db->query("SELECT id, frequency FROM erp_dwm_tasks ORDER BY id ASC LIMIT 4");
while ($dwm_res && ($dt_row = $dwm_res->fetch_assoc())) {
    $freq = strtolower($dt_row['frequency']);
    $pk = ($freq === 'weekly') ? date('o-\WW') : (($freq === 'monthly') ? date('Y-m') : $today);
    ins($db, 'erp_dwm_logs', [
        'company_id'     => $cid,
        'task_id'        => (int)$dt_row['id'],
        'period_key'     => $pk,
        'scheduled_date' => $today,
        'completed_at'   => $now,
        'completed_by'   => 'Manu Sharma',
    ]);
}

// IoT Digital Weighing Scale & Machine PLC Telemetry
ins($db, 'erp_iot_scale_live', [
    'company_id'      => $cid,
    'scale_id'        => 'SCALE-QC-01',
    'location_dept'   => 'Spool QC & Packing Bay',
    'gross_wt_kg'     => 139.000,
    'tare_wt_kg'      => 14.000,
    'net_wt_kg'       => 125.000,
    'unit'            => 'Kg',
    'is_stable'       => 1,
    'ref_type'        => 'spool_qc',
    'ref_code'        => 'SP-GI300-04',
    'synced_spool_id' => $sp4_id,
    'event_uid'       => 'IOT-SCALE-2026-001',
    'updated_at'      => $now,
]);
ins($db, 'erp_iot_plc_shifts', [
    'company_id'         => $cid,
    'device_id'          => 'PLC-TS250-01',
    'mc_id'              => 14,
    'machine_name'       => '250/6 TS-01',
    'entry_date'         => $today,
    'shift'              => 'A',
    'plan_id'            => $plan1_id,
    'product_id'         => 15,
    'spec_label'         => '3.00 mm Rope (7x7) GI',
    'machine_state'      => 'RUNNING',
    'rpm'                => 645.00,
    'line_speed_mpm'     => 14.19,
    'length_mtr'         => 4210.00,
    'weight_kg'          => 149.47,
    'spools_done'        => 1,
    'wire_breaks'        => 0,
    'run_minutes'        => 296.00,
    'down_minutes'       => 14.00,
    'committed_entry_id' => 0,
    'pulse_count'        => 4210,
    'last_event_uid'     => 'IOT-PLC-2026-001',
    'updated_at'         => $now,
]);
ins($db, 'erp_iot_events', [
    'company_id'   => $cid,
    'event_uid'    => 'IOT-PLC-2026-001',
    'device_type'  => 'PLC_COUNTER',
    'device_id'    => 'PLC-TS250-01',
    'endpoint'     => 'api/v1/iot/plc',
    'ref_type'     => 'machine',
    'ref_code'     => '250/6 TS-01',
    'numeric_val'  => 149.470,
    'unit'         => 'Kg',
    'status_flag'  => 'OK',
    'payload_json' => json_encode(['mc_id' => 14, 'rpm' => 645, 'length_mtr' => 4210, 'weight_kg' => 149.47]),
    'actor'        => 'IoT-Gateway',
    'ip_addr'      => '127.0.0.1',
    'created_at'   => $now,
]);

echo "=== E2E SEEDING COMPLETED SUCCESSFULLY ===\n";
foreach ([
    'erp_quotations', 'erp_proforma_invoices', 'customer_schedule', 'production_plan', 'plan_order_map',
    'erp_purchase_indents', 'po_entry', 'product_invoice_entry', 'qc_rm_inspection', 'product_stock',
    'indent_store_req', 'stock', 'gate_pass', 'production_entry', 'iso_rewinding_production',
    'scrap_entry', 'qc_log_test', 'qc_test1', 'erp_red_bin_logs', 'dispatch', 'sales_return',
    'erp_capa_complaints', 'erp_fishbone', 'erp_why_why', 'maint_problem', 'energy_gate_reading',
    'maint_amc_contracts', 'erp_msa_history', 'daily_attendance', 'acc_vouchers', 'erp_daily_cashbook',
    'erp_product_costing', 'iso_5s_audits', 'iso_fire_safety', 'iso_kaizen', 'iso_audits',
    'iso_training', 'iso_skill_matrix', 'mom', 'erp_dwm_logs', 'erp_iot_scale_live', 'erp_iot_plc_shifts'
] as $t) {
    $c = $db->query("SELECT COUNT(*) FROM `$t`")->fetch_array()[0];
    echo sprintf("  %-28s : %d rows\n", $t, $c);
}
