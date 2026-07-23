-- ====================================================================
-- SQL Setup script for the Account / Tally module
-- Import this file into your live database (e.g. via phpMyAdmin)
-- ====================================================================

-- 1. Create acc_groups table
CREATE TABLE IF NOT EXISTS `acc_groups` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `parent_id` int(11) DEFAULT NULL,
  `type` enum('Asset','Liability','Income','Expense') NOT NULL,
  `system_group` tinyint(4) DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`),
  KEY `parent_id` (`parent_id`),
  CONSTRAINT `acc_groups_ibfk_1` FOREIGN KEY (`parent_id`) REFERENCES `acc_groups` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

-- Seed data for acc_groups
INSERT INTO `acc_groups` (`id`, `name`, `parent_id`, `type`, `system_group`) VALUES 
(1, 'Assets', NULL, 'Asset', 1),
(2, 'Liabilities', NULL, 'Liability', 1),
(3, 'Income', NULL, 'Income', 1),
(4, 'Expenses', NULL, 'Expense', 1),
(5, 'Capital Account', 2, 'Liability', 1),
(6, 'Loans (Liability)', 2, 'Liability', 1),
(7, 'Current Liabilities', 2, 'Liability', 1),
(8, 'Sundry Creditors', 7, 'Liability', 1),
(9, 'Duties & Taxes', 7, 'Liability', 1),
(10, 'Current Assets', 1, 'Asset', 1),
(11, 'Sundry Debtors', 10, 'Asset', 1),
(12, 'Cash-in-hand', 10, 'Asset', 1),
(13, 'Bank Accounts', 10, 'Asset', 1),
(14, 'Stock-in-hand', 10, 'Asset', 1),
(15, 'Sales Accounts', 3, 'Income', 1),
(16, 'Indirect Incomes', 3, 'Income', 1),
(17, 'Purchase Accounts', 4, 'Expense', 1),
(18, 'Indirect Expenses', 4, 'Expense', 1),
(19, 'Direct Expenses', 4, 'Expense', 1)
ON DUPLICATE KEY UPDATE `name`=VALUES(`name`), `parent_id`=VALUES(`parent_id`), `type`=VALUES(`type`), `system_group`=VALUES(`system_group`);

-- 2. Create acc_ledgers table
CREATE TABLE IF NOT EXISTS `acc_ledgers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) DEFAULT NULL,
  `group_id` int(11) NOT NULL,
  `opening_balance` decimal(15,2) DEFAULT 0.00,
  `opening_type` enum('Dr','Cr') DEFAULT 'Dr',
  `description` text DEFAULT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `supplier_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `group_id` (`group_id`),
  KEY `idx_acc_ledgers_name` (`name`),
  CONSTRAINT `acc_ledgers_ibfk_1` FOREIGN KEY (`group_id`) REFERENCES `acc_groups` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=305 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

-- Seed data for acc_ledgers
INSERT INTO `acc_ledgers` (`id`, `name`, `group_id`, `opening_balance`, `opening_type`, `description`, `customer_id`, `supplier_id`) VALUES 
(1, 'Cash', 12, 0.00, 'Dr', 'Cash in hand account', NULL, NULL),
(2, 'State Bank of India', 13, 0.00, 'Dr', 'SBI corporate bank account', NULL, NULL),
(3, 'Capital Account', 5, 0.00, 'Cr', 'Owner capital contribution', NULL, NULL),
(4, 'Sales Account', 15, 0.00, 'Cr', 'General sales ledger', NULL, NULL),
(5, 'Purchase Account', 17, 0.00, 'Dr', 'General purchase ledger', NULL, NULL),
(6, 'Office Rent', 18, 0.00, 'Dr', 'Rent of building', NULL, NULL),
(7, 'Staff Salary', 18, 0.00, 'Dr', 'Monthly wages/salary', NULL, NULL),
(10, 'Bank Term Loan A/c', 6, 0.00, 'Dr', '', NULL, NULL),
(11, 'SBI CC Account', 6, 0.00, 'Dr', '', NULL, NULL),
(12, 'Machinery A/c', 1, 0.00, 'Dr', '', NULL, NULL),
(16, 'Employee Advance A/c', 10, 0.00, 'Dr', '', NULL, NULL),
(17, 'Electricity Expenses', 18, 0.00, 'Dr', '', NULL, NULL)
ON DUPLICATE KEY UPDATE `name`=VALUES(`name`), `group_id`=VALUES(`group_id`), `opening_balance`=VALUES(`opening_balance`), `opening_type`=VALUES(`opening_type`), `description`=VALUES(`description`);

-- 3. Create acc_vouchers table
CREATE TABLE IF NOT EXISTS `acc_vouchers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `voucher_no` varchar(50) NOT NULL,
  `date` date NOT NULL,
  `type` enum('Receipt','Payment','Journal','Contra','Sales','Purchase') NOT NULL,
  `narration` text DEFAULT NULL,
  `total_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  UNIQUE KEY `voucher_no` (`voucher_no`)
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

-- 4. Create acc_voucher_entries table
CREATE TABLE IF NOT EXISTS `acc_voucher_entries` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `voucher_id` int(11) NOT NULL,
  `ledger_id` int(11) NOT NULL,
  `entry_type` enum('Dr','Cr') NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `voucher_id` (`voucher_id`),
  KEY `ledger_id` (`ledger_id`),
  CONSTRAINT `acc_voucher_entries_ibfk_1` FOREIGN KEY (`voucher_id`) REFERENCES `acc_vouchers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `acc_voucher_entries_ibfk_2` FOREIGN KEY (`ledger_id`) REFERENCES `acc_ledgers` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
