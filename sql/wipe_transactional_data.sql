-- Metalcore ERP — Complete Clean Transactional Reset (48 unique tables)
-- Keeps ALL Masters, BOM (product_design*), Products, Parties, Machines, QC Specs,
-- Users, Menus, Permissions, ISO Docs, KPI Targets, COQ Settings, AI Settings & Telegram Bots.
-- Re-run anytime after testing on localhost or live cPanel phpMyAdmin.
SET FOREIGN_KEY_CHECKS = 0;

-- 1. PO & Purchase Invoices (4)
TRUNCATE TABLE po_entry;
TRUNCATE TABLE po_entry_details;
TRUNCATE TABLE product_invoice_entry;
TRUNCATE TABLE product_invoice_entry_details;

-- 2. RGP / NRGP / Gate Pass (2)
TRUNCATE TABLE gate_pass;
TRUNCATE TABLE gate_pass_items;

-- 3. Indent, Quotation & Proforma / PI (5)
TRUNCATE TABLE erp_purchase_indents;
TRUNCATE TABLE erp_quotations;
TRUNCATE TABLE erp_quotation_items;
TRUNCATE TABLE erp_proforma_invoices;
TRUNCATE TABLE erp_proforma_items;

-- 4. Schedule, Plan, Production, Scrap & Energy (9)
TRUNCATE TABLE customer_schedule;
TRUNCATE TABLE customer_schedule_details;
TRUNCATE TABLE production_plan;
TRUNCATE TABLE plan_order_map;
TRUNCATE TABLE production_entry;
TRUNCATE TABLE production_entry_test;
TRUNCATE TABLE production_spool_details;
TRUNCATE TABLE scrap_entry;
TRUNCATE TABLE energy_gate_reading;

-- 5. Store, Stock & Returnable Reels (6)
TRUNCATE TABLE indent_store_req;
TRUNCATE TABLE indent_store_req_details;
TRUNCATE TABLE stock;
TRUNCATE TABLE stock_inout;
TRUNCATE TABLE product_stock;
TRUNCATE TABLE product_stock_his;
TRUNCATE TABLE erp_reel_master;

-- 6. Dispatch & Sales Return (4)
TRUNCATE TABLE dispatch;
TRUNCATE TABLE dispatch_details;
TRUNCATE TABLE sales_return;
TRUNCATE TABLE sales_return_items;

-- 7. QC Inspection Records & ISO Form History (6) — Keeps qc_spec1* intact
TRUNCATE TABLE qc_log_test;
TRUNCATE TABLE qc_test1;
TRUNCATE TABLE qc_rm_inspection;
TRUNCATE TABLE qc_rm_inspection_coils;
TRUNCATE TABLE iso_incoming_inspections;
TRUNCATE TABLE iso_setup_approvals;

-- 8. Maintenance & Tooling (3) — Keeps machine_list & machine_gear_charts intact
TRUNCATE TABLE maint_problem;
TRUNCATE TABLE maint_amc_contracts;
TRUNCATE TABLE erp_tooling_life;

-- 9. Accounts Transactions (3) — Keeps acc_groups & acc_ledgers intact
TRUNCATE TABLE acc_vouchers;
TRUNCATE TABLE acc_voucher_entries;
TRUNCATE TABLE acc_audit_log;

-- 10. Timeline, Reminders/Tasks, Audit & Telegram Logs (6) — Keeps ai_settings & ai_telegram_bots intact
TRUNCATE TABLE mom;
TRUNCATE TABLE mom_sticky_notes;
TRUNCATE TABLE erp_global_audit_log;
TRUNCATE TABLE ai_action_log;
TRUNCATE TABLE erp_email_log;
TRUNCATE TABLE ai_telegram_inbox;
TRUNCATE TABLE erp_datahealth_fix_log;

SET FOREIGN_KEY_CHECKS = 1;
