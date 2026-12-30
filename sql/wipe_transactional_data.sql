-- Metalcore ERP — Complete Clean Transactional Reset (80+ unique tables)
-- Keeps ALL Masters, BOM (product_design*), Products, Parties, Machines, QC Specs,
-- Calibration Instruments (erp_calibrations / iso_calibration), ISO Controlled Docs,
-- DWM Task Definitions (erp_dwm_tasks), Users, Menus, Permissions, AI Settings & Telegram Bots.
-- Re-run anytime after testing on localhost or live cPanel phpMyAdmin.
SET FOREIGN_KEY_CHECKS = 0;

-- 1. PO & Purchase Invoices (4)
TRUNCATE TABLE po_entry;
TRUNCATE TABLE po_entry_details;
TRUNCATE TABLE product_invoice_entry;
TRUNCATE TABLE product_invoice_entry_details;

-- 2. RGP / NRGP / Gate Pass & Security Gate (5)
TRUNCATE TABLE gate_pass;
TRUNCATE TABLE gate_pass_items;
TRUNCATE TABLE gate_pass_returns;
TRUNCATE TABLE erp_gate_vehicles;
TRUNCATE TABLE erp_gate_visitors;

-- 3. Indent, Quotation & Proforma / PI (5)
TRUNCATE TABLE erp_purchase_indents;
TRUNCATE TABLE erp_quotations;
TRUNCATE TABLE erp_quotation_items;
TRUNCATE TABLE erp_proforma_invoices;
TRUNCATE TABLE erp_proforma_items;

-- 4. Schedule, Plan, Production, Rewinding, Scrap & Energy (12)
TRUNCATE TABLE customer_schedule;
TRUNCATE TABLE customer_schedule_details;
TRUNCATE TABLE production_plan;
TRUNCATE TABLE plan_order_map;
TRUNCATE TABLE production_entry;
TRUNCATE TABLE production_entry_test;
TRUNCATE TABLE production_spool_details;
TRUNCATE TABLE iso_rewinding_production;
TRUNCATE TABLE iso_rewinding_checksheet;
TRUNCATE TABLE scrap_entry;
TRUNCATE TABLE erp_scrap_recoveries;
TRUNCATE TABLE energy_gate_reading;

-- 5. Store, Stock, Physical Audits & Returnable Reels (10)
TRUNCATE TABLE indent_store_req;
TRUNCATE TABLE indent_store_req_details;
TRUNCATE TABLE stock;
TRUNCATE TABLE stock_inout;
TRUNCATE TABLE product_stock;
TRUNCATE TABLE product_stock_his;
TRUNCATE TABLE erp_stock_audits;
TRUNCATE TABLE erp_stock_audit_items;
TRUNCATE TABLE erp_reel_master;
TRUNCATE TABLE erp_reel_movements;

-- 6. Dispatch, GST Meta, Costing & Sales Return (6)
TRUNCATE TABLE dispatch;
TRUNCATE TABLE dispatch_details;
TRUNCATE TABLE erp_gst_dispatch_meta;
TRUNCATE TABLE erp_product_costing;
TRUNCATE TABLE sales_return;
TRUNCATE TABLE sales_return_items;

-- 7. QC Inspection, Red Bin, CAPA, 5-Why, Fishbone & MSA History (12) — Keeps qc_spec1* & erp_calibrations intact
TRUNCATE TABLE qc_log_test;
TRUNCATE TABLE qc_test1;
TRUNCATE TABLE qc_rm_inspection;
TRUNCATE TABLE qc_rm_inspection_coils;
TRUNCATE TABLE erp_red_bin_logs;
TRUNCATE TABLE erp_capa_complaints;
TRUNCATE TABLE customer_complain;
TRUNCATE TABLE erp_why_why;
TRUNCATE TABLE erp_fishbone;
TRUNCATE TABLE erp_msa_history;
TRUNCATE TABLE iso_incoming_inspections;
TRUNCATE TABLE iso_setup_approvals;

-- 8. Maintenance, PM & Tooling (6) — Keeps machine_list & machine_gear_charts intact
TRUNCATE TABLE maint_problem;
TRUNCATE TABLE maint_breakdown_parts;
TRUNCATE TABLE maint_amc_contracts;
TRUNCATE TABLE erp_pm_schedules;
TRUNCATE TABLE erp_pm_logs;
TRUNCATE TABLE erp_tooling_life;

-- 9. HR Applications & Training Logs (8) — Keeps employee & shift masters intact
TRUNCATE TABLE emp_leave;
TRUNCATE TABLE emp_advance;
TRUNCATE TABLE emp_other_application;
TRUNCATE TABLE emp_reimbursement_master;
TRUNCATE TABLE emp_tds;
TRUNCATE TABLE payroll_salary_sheet;
TRUNCATE TABLE iso_training;
TRUNCATE TABLE iso_skill_matrix;

-- 10. Accounts & Daily Cashbook (4) — Keeps acc_groups & acc_ledgers intact
TRUNCATE TABLE acc_vouchers;
TRUNCATE TABLE acc_voucher_entries;
TRUNCATE TABLE acc_audit_log;
TRUNCATE TABLE erp_daily_cashbook;

-- 11. ISO Operational Logs & Compliance (8) — Keeps iso_documents & iso_objectives intact
TRUNCATE TABLE iso_5s_audits;
TRUNCATE TABLE iso_safety_logs;
TRUNCATE TABLE iso_fire_safety;
TRUNCATE TABLE iso_kaizen;
TRUNCATE TABLE iso_audits;
TRUNCATE TABLE iso_risks;
TRUNCATE TABLE iso_feedback;
TRUNCATE TABLE erp_compliance_licenses;

-- 12. Timeline, DWM Logs, Tasks, IoT Telemetry & Telegram Logs (14) — Keeps erp_dwm_tasks, ai_settings & ai_telegram_bots intact
TRUNCATE TABLE mom;
TRUNCATE TABLE mom_points;
TRUNCATE TABLE reminder;
TRUNCATE TABLE mom_sticky_notes;
TRUNCATE TABLE erp_dwm_logs;
TRUNCATE TABLE erp_digest_log;
TRUNCATE TABLE erp_global_audit_log;
TRUNCATE TABLE ai_action_log;
TRUNCATE TABLE erp_email_log;
TRUNCATE TABLE ai_telegram_inbox;
TRUNCATE TABLE erp_datahealth_fix_log;
TRUNCATE TABLE erp_api_idempotency;
TRUNCATE TABLE erp_iot_events;
TRUNCATE TABLE erp_iot_scale_live;
TRUNCATE TABLE erp_iot_plc_shifts;

SET FOREIGN_KEY_CHECKS = 1;
