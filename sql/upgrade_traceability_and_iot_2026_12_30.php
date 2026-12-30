<?php
/**
 * Idempotent Schema Upgrade: Finish-to-RM Traceability, Decimal Stock, Mom Strict-SQL & Telegram Recovery
 * Run safely multiple times: php sql/upgrade_traceability_and_iot_2026_12_30.php
 */
$host = 'localhost';
$user = 'root';
$pass = '';
$name = 'metalcore';

$db = new mysqli($host, $user, $pass, $name);
if ($db->connect_error) {
    die("DB connection failed: " . $db->connect_error . "\n");
}

$queries = array(
    "ALTER TABLE `product_stock` MODIFY `recive_stock_level` DECIMAL(12,2) NOT NULL DEFAULT 0.00, MODIFY `recive_stock_level_cost` DECIMAL(14,2) NOT NULL DEFAULT 0.00",
    "ALTER TABLE `product_stock_his` MODIFY `recive_stock_level` DECIMAL(12,2) NOT NULL DEFAULT 0.00, MODIFY `recive_stock_level_cost` DECIMAL(14,2) NOT NULL DEFAULT 0.00",
    "ALTER TABLE `indent_store_req_details` MODIFY `lotno` VARCHAR(100) NOT NULL DEFAULT ''",
    "ALTER TABLE `mom` MODIFY `comp_date` DATE NULL DEFAULT NULL, MODIFY `update_by` VARCHAR(200) NOT NULL DEFAULT '', MODIFY `update_date` DATE NULL DEFAULT NULL",
    "UPDATE `ai_telegram_bot_sessions` SET `step` = 'idle' WHERE `step` = 'processing'",
);

foreach ($queries as $q) {
    if (!$db->query($q)) {
        echo "WARN: $q => " . $db->error . "\n";
    } else {
        echo "OK: " . substr($q, 0, 68) . "...\n";
    }
}

$addCols = array(
    array('stock', 'lot_no', "VARCHAR(100) NOT NULL DEFAULT ''"),
    array('stock_inout', 'lot_no', "VARCHAR(100) NOT NULL DEFAULT ''"),
    array('production_entry', 'rm_heat_nos', "VARCHAR(255) NOT NULL DEFAULT ''"),
    array('company', 'morning_mail_enabled', "VARCHAR(10) NOT NULL DEFAULT 'NO'"),
    array('company', 'morning_mail_next_run', "VARCHAR(30) NOT NULL DEFAULT ''"),
    array('company', 'att_auto_absent_enabled', "VARCHAR(10) NOT NULL DEFAULT 'NO'"),
    array('company', 'att_auto_absent_next_run', "VARCHAR(30) NOT NULL DEFAULT ''"),
    array('company', 'att_auto_out_enabled', "VARCHAR(10) NOT NULL DEFAULT 'NO'"),
    array('company', 'att_auto_out_next_run', "VARCHAR(30) NOT NULL DEFAULT ''"),
);

foreach ($addCols as $ac) {
    list($tbl, $col, $def) = $ac;
    $chk = $db->query("SHOW COLUMNS FROM `$tbl` LIKE '$col'");
    if ($chk && $chk->num_rows === 0) {
        if (!$db->query("ALTER TABLE `$tbl` ADD COLUMN `$col` $def")) {
            echo "WARN ADD $tbl.$col => " . $db->error . "\n";
        } else {
            echo "ADDED: $tbl.$col\n";
        }
    } else {
        echo "EXISTS: $tbl.$col\n";
    }
}

echo "SCHEMA UPGRADE COMPLETE!\n";
