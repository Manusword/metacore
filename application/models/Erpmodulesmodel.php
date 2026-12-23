<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Metalcore ERP — Unified Auto-Schema & Menu Sync for the 12 Extended Factory Modules
 * Idempotently creates all required tables (CREATE TABLE IF NOT EXISTS) and registers
 * menu items in erp_menu / erp_sub_menu / erp_role_permission for both Local & Live cPanel DBs.
 */
class Erpmodulesmodel extends CI_Model
{
    private static $schema_checked = false;

    public function ensure_all_tables()
    {
        if (self::$schema_checked) {
            return true;
        }
        self::$schema_checked = true;

        $queries = array(
            // 1. Product Costing Sheets
            "CREATE TABLE IF NOT EXISTS erp_product_costing (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                costing_no VARCHAR(40) NOT NULL,
                costing_date DATE NOT NULL,
                product_id INT NOT NULL DEFAULT 0,
                product_name VARCHAR(200) NOT NULL DEFAULT '',
                design_id INT NOT NULL DEFAULT 0,
                grade_name VARCHAR(50) NOT NULL DEFAULT '',
                construction VARCHAR(60) NOT NULL DEFAULT '',
                rm_cost_per_kg DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                scrap_loss_pct DECIMAL(6,2) NOT NULL DEFAULT 3.00,
                scrap_cost_per_kg DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                power_kwh_per_kg DECIMAL(10,3) NOT NULL DEFAULT 0.350,
                power_rate_kwh DECIMAL(10,2) NOT NULL DEFAULT 9.00,
                power_cost_per_kg DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                labour_cost_per_kg DECIMAL(12,2) NOT NULL DEFAULT 6.00,
                packing_reel_per_kg DECIMAL(12,2) NOT NULL DEFAULT 3.50,
                overhead_per_kg DECIMAL(12,2) NOT NULL DEFAULT 4.00,
                total_mfg_cost_per_kg DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                margin_pct DECIMAL(6,2) NOT NULL DEFAULT 12.00,
                suggested_sale_rate DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                actual_sale_rate DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                remarks TEXT,
                created_by VARCHAR(80) DEFAULT '',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_cost_co (company_id, product_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            // 2. Sales Enquiries & Quotations
            "CREATE TABLE IF NOT EXISTS erp_quotations (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                quote_no VARCHAR(40) NOT NULL,
                quote_date DATE NOT NULL,
                valid_until DATE DEFAULT NULL,
                customer_id INT NOT NULL DEFAULT 0,
                customer_name VARCHAR(200) NOT NULL DEFAULT '',
                customer_gst VARCHAR(30) DEFAULT '',
                contact_person VARCHAR(120) DEFAULT '',
                contact_phone VARCHAR(40) DEFAULT '',
                enquiry_ref VARCHAR(80) DEFAULT '',
                payment_terms VARCHAR(160) DEFAULT '30 Days Credit',
                delivery_terms VARCHAR(160) DEFAULT 'Ex-Works Factory',
                freight_terms VARCHAR(120) DEFAULT 'Extra as actual',
                subtotal DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                gst_pct DECIMAL(5,2) NOT NULL DEFAULT 18.00,
                gst_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                grand_total DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                status VARCHAR(30) NOT NULL DEFAULT 'Draft',
                followup_date DATE DEFAULT NULL,
                converted_schedule_ids VARCHAR(200) DEFAULT '',
                remarks TEXT,
                created_by VARCHAR(80) DEFAULT '',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uq_quote_no (company_id, quote_no),
                INDEX idx_quote_status (company_id, status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE IF NOT EXISTS erp_quotation_items (
                id INT AUTO_INCREMENT PRIMARY KEY,
                quotation_id INT NOT NULL,
                product_id INT NOT NULL DEFAULT 0,
                product_name VARCHAR(200) NOT NULL DEFAULT '',
                grade_name VARCHAR(50) NOT NULL DEFAULT '',
                construction VARCHAR(80) DEFAULT '',
                qty_kg DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                cost_per_kg DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                rate_per_kg DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                line_total DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                margin_pct DECIMAL(6,2) NOT NULL DEFAULT 0.00,
                item_notes VARCHAR(255) DEFAULT '',
                INDEX idx_qi_qid (quotation_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            // 3A. Preventive Maintenance Schedules & Execution Logs
            "CREATE TABLE IF NOT EXISTS erp_pm_schedules (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                machine_id INT NOT NULL DEFAULT 0,
                machine_name VARCHAR(150) NOT NULL DEFAULT '',
                task_title VARCHAR(200) NOT NULL,
                checklist_items TEXT,
                frequency_days INT NOT NULL DEFAULT 30,
                frequency_label VARCHAR(40) NOT NULL DEFAULT 'Monthly',
                last_done_date DATE DEFAULT NULL,
                next_due_date DATE NOT NULL,
                assigned_to VARCHAR(100) DEFAULT '',
                status VARCHAR(25) NOT NULL DEFAULT 'Active',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_pm_due (company_id, next_due_date)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE IF NOT EXISTS erp_pm_logs (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                schedule_id INT NOT NULL,
                machine_id INT NOT NULL DEFAULT 0,
                done_date DATE NOT NULL,
                done_by VARCHAR(100) DEFAULT '',
                findings TEXT,
                parts_used VARCHAR(255) DEFAULT '',
                next_due_date DATE DEFAULT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_pml_sched (schedule_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            // 3B. QC Instrument Calibration (ISO 9001)
            "CREATE TABLE IF NOT EXISTS erp_calibrations (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                instrument_code VARCHAR(50) NOT NULL,
                instrument_name VARCHAR(180) NOT NULL,
                department VARCHAR(80) DEFAULT 'QC Lab',
                make_model VARCHAR(120) DEFAULT '',
                serial_no VARCHAR(80) DEFAULT '',
                range_accuracy VARCHAR(100) DEFAULT '',
                cal_agency VARCHAR(150) DEFAULT '',
                cert_no VARCHAR(80) DEFAULT '',
                last_cal_date DATE DEFAULT NULL,
                due_date DATE NOT NULL,
                frequency_months INT NOT NULL DEFAULT 12,
                status VARCHAR(25) NOT NULL DEFAULT 'Valid',
                remarks TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_cal_due (company_id, due_date)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            // 4. Returnable Bobbins / Reels / Drums
            "CREATE TABLE IF NOT EXISTS erp_reel_master (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                reel_code VARCHAR(40) NOT NULL,
                reel_name VARCHAR(150) NOT NULL,
                reel_type VARCHAR(50) NOT NULL DEFAULT 'Steel Bobbin',
                flange_dia_mm VARCHAR(40) DEFAULT '',
                tare_wt_kg DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                capacity_kg DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                deposit_value DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                total_owned INT NOT NULL DEFAULT 0,
                in_plant_qty INT NOT NULL DEFAULT 0,
                with_customer_qty INT NOT NULL DEFAULT 0,
                damaged_qty INT NOT NULL DEFAULT 0,
                status VARCHAR(20) NOT NULL DEFAULT 'Active',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_reel_co (company_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE IF NOT EXISTS erp_reel_movements (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                move_date DATE NOT NULL,
                move_type VARCHAR(30) NOT NULL DEFAULT 'Issue to Customer',
                reel_id INT NOT NULL,
                customer_id INT NOT NULL DEFAULT 0,
                customer_name VARCHAR(180) DEFAULT '',
                ref_invoice_no VARCHAR(60) DEFAULT '',
                qty INT NOT NULL DEFAULT 0,
                due_return_date DATE DEFAULT NULL,
                deposit_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                remarks VARCHAR(255) DEFAULT '',
                created_by VARCHAR(80) DEFAULT '',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_rm_co (company_id, customer_id, reel_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            // 5. Physical Stock Audit & Variance Reconciliation
            "CREATE TABLE IF NOT EXISTS erp_stock_audits (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                audit_no VARCHAR(40) NOT NULL,
                audit_date DATE NOT NULL,
                category VARCHAR(40) NOT NULL DEFAULT 'All',
                total_items INT NOT NULL DEFAULT 0,
                total_variance_kg DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                total_variance_val DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                status VARCHAR(25) NOT NULL DEFAULT 'Draft',
                conducted_by VARCHAR(80) DEFAULT '',
                remarks TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_sa_co (company_id, audit_date)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE IF NOT EXISTS erp_stock_audit_items (
                id INT AUTO_INCREMENT PRIMARY KEY,
                audit_id INT NOT NULL,
                product_id INT NOT NULL DEFAULT 0,
                product_name VARCHAR(200) NOT NULL DEFAULT '',
                book_qty DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                physical_qty DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                variance_qty DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                unit_rate DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                variance_val DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                reason VARCHAR(200) DEFAULT '',
                adjusted TINYINT(1) NOT NULL DEFAULT 0,
                INDEX idx_sai_aid (audit_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            // 6A. Purchase Indents (Requisitions)
            "CREATE TABLE IF NOT EXISTS erp_purchase_indents (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                indent_no VARCHAR(40) NOT NULL,
                indent_date DATE NOT NULL,
                department VARCHAR(80) DEFAULT 'Store',
                requested_by VARCHAR(100) DEFAULT '',
                product_id INT NOT NULL DEFAULT 0,
                product_name VARCHAR(200) NOT NULL DEFAULT '',
                grade_name VARCHAR(50) DEFAULT '',
                req_qty DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                unit_name VARCHAR(20) DEFAULT 'Kg',
                needed_by DATE DEFAULT NULL,
                priority VARCHAR(20) NOT NULL DEFAULT 'Normal',
                status VARCHAR(30) NOT NULL DEFAULT 'Pending',
                linked_po_no VARCHAR(50) DEFAULT '',
                remarks TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_pi_co (company_id, status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            // 6B. Multi-Supplier RFQ Rate Comparison
            "CREATE TABLE IF NOT EXISTS erp_rfq_comparisons (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                rfq_no VARCHAR(40) NOT NULL,
                rfq_date DATE NOT NULL,
                indent_id INT NOT NULL DEFAULT 0,
                product_id INT NOT NULL DEFAULT 0,
                product_name VARCHAR(200) NOT NULL DEFAULT '',
                grade_name VARCHAR(50) DEFAULT '',
                qty_kg DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                quotes_json LONGTEXT,
                selected_supplier_id INT NOT NULL DEFAULT 0,
                selected_supplier_name VARCHAR(180) DEFAULT '',
                selected_rate DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                status VARCHAR(30) NOT NULL DEFAULT 'Open',
                remarks TEXT,
                created_by VARCHAR(80) DEFAULT '',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_rfq_co (company_id, status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            // 7. Customer Credit Limits & Payment Follow-Up
            "CREATE TABLE IF NOT EXISTS erp_customer_credit (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                customer_id INT NOT NULL,
                credit_limit DECIMAL(14,2) NOT NULL DEFAULT 500000.00,
                credit_days INT NOT NULL DEFAULT 30,
                block_dispatch_on_exceed TINYINT(1) NOT NULL DEFAULT 0,
                last_reminder_date DATE DEFAULT NULL,
                notes VARCHAR(255) DEFAULT '',
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uq_cc_cust (company_id, customer_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            // 8A. Dispatch E-Way Bill & E-Invoice IRN Tracking
            "CREATE TABLE IF NOT EXISTS erp_gst_dispatch_meta (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                dispatch_id INT NOT NULL,
                ewb_no VARCHAR(30) DEFAULT '',
                ewb_date DATE DEFAULT NULL,
                ewb_valid_till DATE DEFAULT NULL,
                distance_km INT NOT NULL DEFAULT 0,
                transporter_gstin VARCHAR(30) DEFAULT '',
                vehicle_no VARCHAR(30) DEFAULT '',
                irn_no VARCHAR(100) DEFAULT '',
                ack_no VARCHAR(50) DEFAULT '',
                ack_date DATE DEFAULT NULL,
                status VARCHAR(30) NOT NULL DEFAULT 'Pending',
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uq_gdm_did (company_id, dispatch_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            // 8B. GSTR-2B Purchase Reconciliation
            "CREATE TABLE IF NOT EXISTS erp_gstr2b_reco (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                invoice_entry_id INT NOT NULL,
                return_period VARCHAR(20) DEFAULT '',
                match_status VARCHAR(30) NOT NULL DEFAULT 'Pending',
                itc_eligible TINYINT(1) NOT NULL DEFAULT 1,
                portal_tax_amt DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                remarks VARCHAR(255) DEFAULT '',
                updated_by VARCHAR(80) DEFAULT '',
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uq_g2b_inv (company_id, invoice_entry_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            // 9. Job Work / Outsourced Processing (57F4 / ITC-04)
            "CREATE TABLE IF NOT EXISTS erp_jobwork_challans (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                challan_no VARCHAR(40) NOT NULL,
                challan_date DATE NOT NULL,
                vendor_id INT NOT NULL DEFAULT 0,
                vendor_name VARCHAR(180) NOT NULL DEFAULT '',
                vendor_gstin VARCHAR(30) DEFAULT '',
                process_type VARCHAR(80) NOT NULL DEFAULT 'Galvanizing',
                product_id INT NOT NULL DEFAULT 0,
                material_desc VARCHAR(200) NOT NULL DEFAULT '',
                grade_name VARCHAR(50) DEFAULT '',
                issued_qty_kg DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                allowed_loss_pct DECIMAL(5,2) NOT NULL DEFAULT 2.00,
                received_qty_kg DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                scrap_returned_kg DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                rate_per_kg DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                jobwork_bill_no VARCHAR(60) DEFAULT '',
                expected_return_date DATE DEFAULT NULL,
                last_received_date DATE DEFAULT NULL,
                vehicle_no VARCHAR(30) DEFAULT '',
                status VARCHAR(30) NOT NULL DEFAULT 'Issued',
                remarks TEXT,
                created_by VARCHAR(80) DEFAULT '',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_jw_co (company_id, status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            // 10A. Security Main Gate Vehicle / Weighbridge Register
            "CREATE TABLE IF NOT EXISTS erp_gate_vehicles (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                gate_entry_no VARCHAR(40) NOT NULL,
                entry_date DATE NOT NULL,
                direction VARCHAR(30) NOT NULL DEFAULT 'Incoming RM',
                vehicle_no VARCHAR(30) NOT NULL,
                driver_name VARCHAR(100) DEFAULT '',
                driver_mobile VARCHAR(30) DEFAULT '',
                driver_dl VARCHAR(50) DEFAULT '',
                party_name VARCHAR(180) DEFAULT '',
                challan_inv_no VARCHAR(80) DEFAULT '',
                material_summary VARCHAR(220) DEFAULT '',
                gross_wt_kg DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                tare_wt_kg DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                net_wt_kg DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                in_time DATETIME DEFAULT NULL,
                out_time DATETIME DEFAULT NULL,
                status VARCHAR(25) NOT NULL DEFAULT 'Inside Plant',
                guard_name VARCHAR(80) DEFAULT '',
                remarks VARCHAR(255) DEFAULT '',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_gv_co (company_id, entry_date)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            // 10B. Security Visitor Gate Pass
            "CREATE TABLE IF NOT EXISTS erp_gate_visitors (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                pass_no VARCHAR(40) NOT NULL,
                visit_date DATE NOT NULL,
                visitor_name VARCHAR(120) NOT NULL,
                visitor_company VARCHAR(150) DEFAULT '',
                mobile VARCHAR(30) DEFAULT '',
                id_proof VARCHAR(80) DEFAULT '',
                whom_to_meet VARCHAR(120) DEFAULT '',
                purpose VARCHAR(180) DEFAULT '',
                badge_no VARCHAR(30) DEFAULT '',
                in_time DATETIME DEFAULT NULL,
                out_time DATETIME DEFAULT NULL,
                status VARCHAR(25) NOT NULL DEFAULT 'Inside',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_gvis_co (company_id, visit_date)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            // 11. Customer Complaint & ISO 8D / CAPA
            "CREATE TABLE IF NOT EXISTS erp_capa_complaints (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                capa_no VARCHAR(40) NOT NULL,
                complaint_date DATE NOT NULL,
                customer_id INT NOT NULL DEFAULT 0,
                customer_name VARCHAR(180) NOT NULL DEFAULT '',
                invoice_no VARCHAR(60) DEFAULT '',
                product_name VARCHAR(180) DEFAULT '',
                grade_name VARCHAR(50) DEFAULT '',
                spool_batch_no VARCHAR(80) DEFAULT '',
                affected_qty_kg DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                severity VARCHAR(20) NOT NULL DEFAULT 'Major',
                defect_category VARCHAR(80) DEFAULT 'Tensile / BL',
                d2_problem_desc TEXT,
                d3_containment TEXT,
                d4_root_cause TEXT,
                d5_corrective_action TEXT,
                d6_preventive_action TEXT,
                owner_name VARCHAR(100) DEFAULT '',
                target_close_date DATE DEFAULT NULL,
                actual_close_date DATE DEFAULT NULL,
                status VARCHAR(30) NOT NULL DEFAULT 'Open',
                created_by VARCHAR(80) DEFAULT '',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_capa_co (company_id, status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            // 12A. Factory Compliance & License Tracker
            "CREATE TABLE IF NOT EXISTS erp_compliance_licenses (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                license_name VARCHAR(180) NOT NULL,
                category VARCHAR(60) NOT NULL DEFAULT 'Statutory',
                license_no VARCHAR(80) DEFAULT '',
                authority VARCHAR(150) DEFAULT '',
                issue_date DATE DEFAULT NULL,
                expiry_date DATE NOT NULL,
                renewal_cost DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                responsible_person VARCHAR(100) DEFAULT '',
                alert_days_before INT NOT NULL DEFAULT 30,
                status VARCHAR(25) NOT NULL DEFAULT 'Active',
                remarks TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_lic_co (company_id, expiry_date)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            // 12B. Global ERP Audit Trail
            "CREATE TABLE IF NOT EXISTS erp_global_audit_log (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                module_name VARCHAR(60) NOT NULL,
                action_type VARCHAR(30) NOT NULL,
                record_ref VARCHAR(80) DEFAULT '',
                summary VARCHAR(255) NOT NULL,
                user_id INT NOT NULL DEFAULT 0,
                user_name VARCHAR(100) DEFAULT '',
                ip_address VARCHAR(50) DEFAULT '',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_gal_co (company_id, created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            // 12C. Backup History Log
            "CREATE TABLE IF NOT EXISTS erp_db_backups (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                file_name VARCHAR(160) NOT NULL,
                size_kb DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                tables_count INT NOT NULL DEFAULT 0,
                created_by VARCHAR(80) DEFAULT '',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            // 13. Stock Movement Audit Ledger (FG / WIP / Scrap IN-OUT)
            "CREATE TABLE IF NOT EXISTS stock_inout (
                stock_inout_id INT(11) NOT NULL AUTO_INCREMENT,
                `inout` VARCHAR(10) NOT NULL DEFAULT '',
                in_from VARCHAR(80) NOT NULL DEFAULT '',
                out_to VARCHAR(80) NOT NULL DEFAULT '',
                entry_date DATE NULL DEFAULT NULL,
                product_id INT(11) NOT NULL DEFAULT 0,
                spec_label VARCHAR(255) NOT NULL DEFAULT '',
                stock_dept VARCHAR(20) NOT NULL DEFAULT 'FG',
                size VARCHAR(50) NOT NULL DEFAULT '',
                dia VARCHAR(30) NOT NULL DEFAULT '',
                oil VARCHAR(30) NOT NULL DEFAULT '',
                spool_coil VARCHAR(40) NOT NULL DEFAULT 'Coil',
                grade_id INT(11) NOT NULL DEFAULT 0,
                product_type_id INT(11) NOT NULL DEFAULT 0,
                no_of_coils INT(11) NOT NULL DEFAULT 0,
                weight DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                unit INT(11) NOT NULL DEFAULT 1,
                remarks TEXT NULL,
                save_by VARCHAR(50) NOT NULL DEFAULT '',
                save_date DATETIME NULL DEFAULT NULL,
                update_by VARCHAR(50) NOT NULL DEFAULT '',
                update_date DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (stock_inout_id),
                KEY idx_si_dept_date (stock_dept, entry_date),
                KEY idx_si_prod_grade (product_id, grade_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            // 14. Daily Factory Digest Log (Telegram + Email)
            "CREATE TABLE IF NOT EXISTS erp_digest_log (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                digest_date DATE NOT NULL,
                slot_key VARCHAR(30) NOT NULL,
                channel VARCHAR(30) NOT NULL DEFAULT 'telegram',
                recipients_count INT NOT NULL DEFAULT 0,
                status VARCHAR(20) NOT NULL DEFAULT 'Sent',
                summary_text TEXT NULL,
                sent_at DATETIME NOT NULL,
                UNIQUE KEY uq_dig_slot (company_id, digest_date, slot_key)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            // 15. Machine OEE Shift Targets
            "CREATE TABLE IF NOT EXISTS erp_machine_targets (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                machine_id INT NOT NULL,
                daily_target_kg DECIMAL(12,2) NOT NULL DEFAULT 500.00,
                planned_hours_per_day DECIMAL(5,2) NOT NULL DEFAULT 16.00,
                shifts_per_day INT NOT NULL DEFAULT 2,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_mt_mc (company_id, machine_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            // 16. Proforma Invoices (PI) & Advance Receipts
            "CREATE TABLE IF NOT EXISTS erp_proforma_invoices (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                pi_no VARCHAR(40) NOT NULL,
                pi_date DATE NOT NULL,
                valid_until DATE DEFAULT NULL,
                quotation_id INT NOT NULL DEFAULT 0,
                quotation_no VARCHAR(40) DEFAULT '',
                customer_id INT NOT NULL DEFAULT 0,
                customer_name VARCHAR(200) NOT NULL DEFAULT '',
                customer_gst VARCHAR(30) DEFAULT '',
                customer_address TEXT NULL,
                customer_po_ref VARCHAR(80) DEFAULT '',
                payment_terms VARCHAR(160) DEFAULT '50% Advance, 50% Before Dispatch',
                delivery_terms VARCHAR(160) DEFAULT 'Ex-Works Factory',
                subtotal DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                gst_pct DECIMAL(5,2) NOT NULL DEFAULT 18.00,
                gst_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                grand_total DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                advance_received DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                advance_date DATE DEFAULT NULL,
                advance_mode VARCHAR(40) DEFAULT '',
                advance_ref VARCHAR(80) DEFAULT '',
                status VARCHAR(30) NOT NULL DEFAULT 'Issued',
                remarks TEXT NULL,
                created_by VARCHAR(80) DEFAULT '',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_pi_co (company_id, status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE IF NOT EXISTS erp_proforma_items (
                id INT AUTO_INCREMENT PRIMARY KEY,
                pi_id INT NOT NULL,
                product_id INT NOT NULL DEFAULT 0,
                product_name VARCHAR(200) NOT NULL DEFAULT '',
                grade_name VARCHAR(50) DEFAULT '',
                hsn_code VARCHAR(20) DEFAULT '7312',
                qty_kg DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                rate_per_kg DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                line_total DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                INDEX idx_pit_pid (pi_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            // 17. Operator Skill Matrix & Incentive Rules
            "CREATE TABLE IF NOT EXISTS erp_operator_skills (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                emp_id INT NOT NULL,
                machine_types VARCHAR(255) DEFAULT '',
                skill_level VARCHAR(20) NOT NULL DEFAULT 'B',
                winding_rating TINYINT NOT NULL DEFAULT 3,
                stranding_rating TINYINT NOT NULL DEFAULT 3,
                closing_rating TINYINT NOT NULL DEFAULT 3,
                qc_awareness TINYINT NOT NULL DEFAULT 3,
                certified_by VARCHAR(100) DEFAULT '',
                remarks VARCHAR(255) DEFAULT '',
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_op_skill (company_id, emp_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE IF NOT EXISTS erp_incentive_rules (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                rate_per_kg DECIMAL(10,3) NOT NULL DEFAULT 0.500,
                scrap_free_pct DECIMAL(5,2) NOT NULL DEFAULT 2.00,
                scrap_penalty_per_kg DECIMAL(10,2) NOT NULL DEFAULT 5.00,
                qc_pass_bonus_pct DECIMAL(5,2) NOT NULL DEFAULT 98.00,
                qc_bonus_amt DECIMAL(10,2) NOT NULL DEFAULT 1000.00,
                min_monthly_kg DECIMAL(12,2) NOT NULL DEFAULT 500.00,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_inc_rule (company_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            // 18. Scrap Sale / Recovery Value Log
            "CREATE TABLE IF NOT EXISTS erp_scrap_recoveries (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                sale_date DATE NOT NULL,
                buyer_name VARCHAR(180) NOT NULL,
                invoice_no VARCHAR(60) DEFAULT '',
                material_type VARCHAR(20) NOT NULL DEFAULT 'GI',
                grade_name VARCHAR(40) DEFAULT '',
                qty_kg DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                rate_per_kg DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                total_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                payment_mode VARCHAR(40) DEFAULT 'Bank / RTGS',
                remarks TEXT NULL,
                created_by VARCHAR(80) DEFAULT '',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_sr_co (company_id, sale_date)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            // 19. Auto TDS / Freight / Unloading & Landed Cost Log
            "CREATE TABLE IF NOT EXISTS erp_landed_cost_log (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                invoice_entry_id INT NOT NULL DEFAULT 0,
                invoice_no VARCHAR(80) DEFAULT '',
                supplier_name VARCHAR(180) DEFAULT '',
                calc_date DATE NOT NULL,
                total_qty_kg DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                basic_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                freight_amt DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                unloading_amt DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                other_charges DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                tds_pct DECIMAL(6,3) NOT NULL DEFAULT 0.100,
                tds_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                net_payable DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                basic_rate_per_kg DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                overhead_per_kg DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                landed_rate_per_kg DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                remarks VARCHAR(255) DEFAULT '',
                created_by VARCHAR(80) DEFAULT '',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_lcl_co (company_id, calc_date)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            // 20. Daily Karcha & Kamai Cashbook
            "CREATE TABLE IF NOT EXISTS erp_daily_cashbook (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                entry_date DATE NOT NULL,
                entry_type VARCHAR(15) NOT NULL DEFAULT 'Expense',
                category VARCHAR(80) NOT NULL DEFAULT 'General',
                party_or_title VARCHAR(180) NOT NULL,
                amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                payment_mode VARCHAR(40) NOT NULL DEFAULT 'Cash',
                ref_no VARCHAR(80) DEFAULT '',
                remarks VARCHAR(255) DEFAULT '',
                created_by VARCHAR(80) DEFAULT '',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_dcb_co_dt (company_id, entry_date, entry_type)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            // 21. CCTV / Gate Dispatch Photo Proof
            "CREATE TABLE IF NOT EXISTS erp_media_proofs (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                module_type VARCHAR(30) NOT NULL DEFAULT 'dispatch',
                ref_id INT NOT NULL,
                photo_label VARCHAR(80) DEFAULT 'Loading Photo',
                file_path VARCHAR(255) NOT NULL,
                uploaded_by VARCHAR(80) DEFAULT '',
                uploaded_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_mp_ref (module_type, ref_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            // 22. 5-Bot Dedicated Telegram Orchestrator
            "CREATE TABLE IF NOT EXISTS ai_telegram_bots (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                bot_role VARCHAR(30) NOT NULL,
                bot_label VARCHAR(100) NOT NULL,
                bot_desc VARCHAR(255) DEFAULT '',
                bot_token VARCHAR(255) DEFAULT '',
                bot_username VARCHAR(100) DEFAULT '',
                save_mode VARCHAR(20) NOT NULL DEFAULT 'confirm',
                webhook_url VARCHAR(255) DEFAULT '',
                last_update_id BIGINT NOT NULL DEFAULT 0,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_bot_role (company_id, bot_role)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE IF NOT EXISTS ai_telegram_bot_sessions (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                bot_role VARCHAR(30) NOT NULL,
                chat_id VARCHAR(64) NOT NULL,
                step VARCHAR(40) NOT NULL DEFAULT 'idle',
                state_json LONGTEXT NULL,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_bot_sess (company_id, bot_role, chat_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );

        foreach ($queries as $sql) {
            @$this->db->query($sql);
        }
        return true;
    }

    /**
     * Write an entry to the ERP-Wide Global Audit Log safely.
     */
    public function log_audit($module, $action, $ref, $summary)
    {
        $this->ensure_all_tables();
        $cid = intval($this->session->userdata('company_id')) ?: 1;
        $uid = intval($this->session->userdata('login_emp_id'));
        $uname = (string)($this->session->userdata('login_username') ?: 'System');
        $ip = substr((string)$this->input->ip_address(), 0, 50);
        @$this->db->insert('erp_global_audit_log', array(
            'company_id'  => $cid,
            'module_name' => substr((string)$module, 0, 60),
            'action_type' => substr((string)$action, 0, 30),
            'record_ref'  => substr((string)$ref, 0, 80),
            'summary'     => substr((string)$summary, 0, 255),
            'user_id'     => $uid,
            'user_name'   => substr($uname, 0, 100),
            'ip_address'  => $ip,
            'created_at'  => date('Y-m-d H:i:s'),
        ));
    }

    /**
     * Auto-registers all 12 new modules under existing ERP menus (and grants Admin role_id=1 access).
     * Idempotent — safe to run once per login session.
     */
    public function sync_menus()
    {
        $this->ensure_all_tables();

        if (!$this->db->table_exists('erp_menu') || !$this->db->table_exists('erp_sub_menu')) {
            return false;
        }

        $menu_fields = array_flip($this->db->list_fields('erp_menu'));
        $sub_fields  = array_flip($this->db->list_fields('erp_sub_menu'));
        $filter_cols = function($data, $allowed) {
            $out = array();
            foreach ($data as $k => $v) {
                if (isset($allowed[$k])) $out[$k] = $v;
            }
            return $out;
        };

        $cid = intval($this->session->userdata('company_id')) ?: 1;
        $cur_role = intval($this->session->userdata('login_role_in_department'));
        $roles_to_grant = array_values(array_unique(array_filter(array(1, 35, $cur_role))));

        // Repair any legacy permission rows inserted with company_id = 0
        if ($this->db->table_exists('erp_role_permission')) {
            $this->db->where('company_id', 0)->update('erp_role_permission', array('company_id' => $cid));
        }

        // Helper to locate parent menu by fuzzy name/id_name
        $find_menu = function($keywords, $fallback_name, $fallback_icon, $fallback_order) use ($menu_fields, $filter_cols, $roles_to_grant, $cid) {
            $rows = $this->db->query("SELECT id, name, id_name FROM erp_menu WHERE status = 'Active' ORDER BY menu_order ASC")->result_array();
            foreach ($rows as $r) {
                $hay = strtolower(trim($r['name'] . ' ' . $r['id_name']));
                foreach ($keywords as $kw) {
                    if (strpos($hay, strtolower($kw)) !== false) {
                        return intval($r['id']);
                    }
                }
            }
            // Create parent menu if missing
            $ins = $filter_cols(array(
                'name'             => $fallback_name,
                'id_name'          => preg_replace('/[^A-Za-z0-9_]/', '', $fallback_name),
                'icon'             => $fallback_icon,
                'is_direct_link'   => 'No',
                'link'             => '',
                'menu_order'       => $fallback_order,
                'status'           => 'Active',
                'show_in_list'     => 'Yes',
                'access_to_emp_id' => '1',
            ), $menu_fields);
            $this->db->insert('erp_menu', $ins);
            $mid = intval($this->db->insert_id());
            if ($mid > 0 && $this->db->table_exists('erp_role_permission')) {
                foreach ($roles_to_grant as $rid) {
                    $ex = $this->db->query("SELECT id FROM erp_role_permission WHERE company_id = ? AND role_id = ? AND menu_id = ? AND sub_menu_id IS NULL LIMIT 1", array($cid, $rid, $mid))->row_array();
                    if (empty($ex)) {
                        @$this->db->insert('erp_role_permission', array('company_id' => $cid, 'role_id' => $rid, 'menu_id' => $mid, 'sub_menu_id' => null));
                    }
                }
            }
            return $mid;
        };

        $m_dispatch = $find_menu(array('dispatch', 'despatch', 'sales'), 'Dispatch', 'i-Car-2', 11);
        $m_customer = $find_menu(array('customer'), 'Customer', 'i-Business-Mens', 4);
        $m_hr       = $find_menu(array('hr', 'employee'), 'HR', 'i-Administrator', 10);
        $m_prod     = $find_menu(array('production'), 'Production', 'i-Gear', 8);
        $m_po       = $find_menu(array('po', 'purchase'), 'PO', 'i-Shopping-Cart', 5);
        $m_store    = $find_menu(array('store', 'stock'), 'Store', 'i-Shop-2', 6);
        $m_maint    = $find_menu(array('maint'), 'Maintenance', 'i-Wrench', 8);
        $m_machine  = $this->db->query("SELECT id FROM erp_menu WHERE LOWER(name) = 'machine' OR LOWER(id_name) = 'machine' LIMIT 1")->row_array();
        if (!empty($m_machine['id']) && $m_maint > 0 && intval($m_machine['id']) !== $m_maint) {
            $mc_mid = intval($m_machine['id']);
            // Move all Machine submenu items into Maintenance menu & update their role permissions
            $this->db->where('main_menu_id', $mc_mid)->update('erp_sub_menu', array('main_menu_id' => $m_maint));
            if ($this->db->table_exists('erp_role_permission')) {
                $this->db->where('menu_id', $mc_mid)->where('sub_menu_id IS NOT NULL', null, false)->update('erp_role_permission', array('menu_id' => $m_maint));
            }
            // Hide / deactivate the standalone Machine top-level menu
            $this->db->where('id', $mc_mid)->update('erp_menu', array('status' => 'Deactive', 'show_in_list' => 'No'));
        }
        $m_qc       = $find_menu(array('qc', 'quality'), 'QC', 'i-Checked-User', 10);
        $m_account  = $find_menu(array('account'), 'Account', 'i-Financial', 12);
        $m_iso      = $find_menu(array('iso 9001', 'iso9001', 'iso'), 'ISO 9001', 'i-Shield', 13);
        $m_qms_rep  = $find_menu(array('qms report', 'qms_report'), 'QMS Reports', 'i-File-Clipboard-File--Text', 14);
        $m_setting  = $find_menu(array('setting', 'admin', 'system'), 'Setting', 'i-Gear', 20);

        // Remove old combined FIFO/MTBF item from ISO menu (now split into Store & Maintenance)
        $this->db->where('id_name', 'Iso/reliability_fifo')->delete('erp_sub_menu');

        // Move any old Iso/* submenus out of QC into the dedicated ISO 9001 top-level menu
        if ($m_iso > 0 && $m_qc > 0 && $m_iso !== $m_qc) {
            $this->db->where('main_menu_id', $m_qc)->like('id_name', 'Iso/', 'after')->delete('erp_sub_menu');
        }

        $sub_items = array(
            // Sales & Costing (under Dispatch/Sales)
            array('menu_id' => $m_dispatch, 'name' => 'Costing & Margin',           'id_name' => 'Sales/costing',          'order' => 81),
            array('menu_id' => $m_dispatch, 'name' => 'New Quotation (CRM)',        'id_name' => 'Sales/quotation_add',    'order' => 82),
            array('menu_id' => $m_dispatch, 'name' => 'Quotation Register',         'id_name' => 'Sales/quotation_list',   'order' => 83),
            array('menu_id' => $m_dispatch, 'name' => 'Proforma Invoices (PI)',     'id_name' => 'Sales/proforma_list',    'order' => 84),
            array('menu_id' => $m_dispatch, 'name' => 'Reels / Bobbins Ledger',     'id_name' => 'Plantops/reels',         'order' => 85),
            array('menu_id' => $m_dispatch, 'name' => 'QR Scan Dispatch & Audit',   'id_name' => 'Plantops/qr_audit',      'order' => 86),

            // Production OEE & Mobile Floor Hub
            array('menu_id' => $m_prod,     'name' => 'Machine OEE & Targets',      'id_name' => 'Plantops/oee',                 'order' => 81),
            array('menu_id' => $m_prod,     'name' => 'Mobile Floor Hub',           'id_name' => 'Plantops/floor_mobile',        'order' => 82),
            array('menu_id' => $m_prod,     'name' => 'Operator Skill & Incentive', 'id_name' => 'Insights/operator_incentive',  'order' => 83),
            array('menu_id' => $m_prod,     'name' => 'Scrap Pareto & Recovery',    'id_name' => 'Insights/scrap_pareto',        'order' => 84),

            // Procurement & Job Work (under PO / Store)
            array('menu_id' => $m_po,       'name' => 'Indent, RFQ & Scorecard',    'id_name' => 'Commercial/procurement',       'order' => 81),
            array('menu_id' => $m_po,       'name' => 'Job Work (57F4 / ITC-04)',   'id_name' => 'Commercial/jobwork',           'order' => 82),
            array('menu_id' => $m_po,       'name' => 'Wire Price & Landed Cost',   'id_name' => 'Insights/wire_price_trend',    'order' => 83),
            array('menu_id' => $m_po,       'name' => 'Approval Workflow Hub',      'id_name' => 'Insights/approvals',           'order' => 84),
            array('menu_id' => $m_store,    'name' => 'Main Gate Vehicle & Visitor','id_name' => 'Governance/gate_register',     'order' => 81),
            array('menu_id' => $m_store,    'name' => 'Physical Stock Audit',       'id_name' => 'Plantops/qr_audit',            'order' => 82),
            array('menu_id' => $m_store,    'name' => 'FIFO Stock Age Alert',       'id_name' => 'Iso/fifo_alerts',              'order' => 83),

            // Maintenance & QC (PM, Calibration, MTBF/MTTR, CAPA)
            array('menu_id' => $m_maint,    'name' => 'Preventive Maint. & Calib.', 'id_name' => 'Plantops/pm_calibration',      'order' => 81),
            array('menu_id' => $m_maint,    'name' => 'Machine MTBF / MTTR',        'id_name' => 'Iso/machine_reliability',      'order' => 82),
            array('menu_id' => $m_qc,       'name' => 'Instrument Calibration',     'id_name' => 'Plantops/pm_calibration',      'order' => 81),
            array('menu_id' => $m_qc,       'name' => 'Customer Complaint & CAPA',  'id_name' => 'Governance/capa',              'order' => 82),

            // Accounts & Compliance (Ageing, GST Hub, Tally XML, Cash Flow)
            array('menu_id' => $m_account,  'name' => 'AR/AP Ageing & Credit Ctrl', 'id_name' => 'Commercial/ageing',            'order' => 81),
            array('menu_id' => $m_account,  'name' => 'GST Hub (EWB / IRN / 2B)',   'id_name' => 'Commercial/gst_hub',           'order' => 82),
            array('menu_id' => $m_account,  'name' => 'Tally XML & GSTR-1 Export',  'id_name' => 'Commercial/tally_export',      'order' => 83),
            array('menu_id' => $m_account,  'name' => 'Cash Flow & Karcha/Kamai',   'id_name' => 'Insights/cashflow_daily',      'order' => 84),

            // Governance & System Hub (Backup, Licenses, Global Audit)
            array('menu_id' => $m_setting,  'name' => 'Backup, Licenses & Audit',   'id_name' => 'Governance/system_hub',  'order' => 81),

            // ISO 9001:2015 Dedicated Top-Level Menu
            array('menu_id' => $m_iso,      'name' => 'ISO Compliance Hub',         'id_name' => 'Iso/dashboard',          'order' => 1),
            array('menu_id' => $m_iso,      'name' => 'Docs & SOP Vault',           'id_name' => 'Iso/documents',          'order' => 2),
            array('menu_id' => $m_iso,      'name' => 'Calibration Register',       'id_name' => 'Iso/calibration',        'order' => 3),
            array('menu_id' => $m_iso,      'name' => 'Supplier Scorecard',         'id_name' => 'Iso/supplier_scorecard', 'order' => 4),
            array('menu_id' => $m_iso,      'name' => 'Audits & MRM',               'id_name' => 'Iso/audits',             'order' => 5),
            array('menu_id' => $m_iso,      'name' => 'Risks & Objectives',         'id_name' => 'Iso/risk_objectives',    'order' => 6),
            array('menu_id' => $m_iso,      'name' => 'Feedback & Training',        'id_name' => 'Iso/feedback_training',  'order' => 7),
            array('menu_id' => $m_iso,      'name' => '5S, Safety & Kaizen',        'id_name' => 'Iso/shopfloor_5s',           'order' => 8),
            array('menu_id' => $m_iso,      'name' => 'Rewinding Check Sheet',      'id_name' => 'Iso/rewinding_checksheet',   'order' => 9),
            array('menu_id' => $m_iso,      'name' => 'Rewinding Production Entry', 'id_name' => 'Iso/rewinding_production',   'order' => 10),
            array('menu_id' => $m_iso,      'name' => 'Instruction: Rope M/C',      'id_name' => 'Iso/wi_rope_machine',        'order' => 11, 'direct' => 'Yes', 'link' => 'index.php/Iso/wi_rope_machine'),
            array('menu_id' => $m_iso,      'name' => 'Instruction: Spooling M/C',  'id_name' => 'Iso/wi_spooling_machine',    'order' => 12, 'direct' => 'Yes', 'link' => 'index.php/Iso/wi_spooling_machine'),
            array('menu_id' => $m_iso,      'name' => 'Instruction: Rope Finish',   'id_name' => 'Iso/wi_rope_finish',         'order' => 13, 'direct' => 'Yes', 'link' => 'index.php/Iso/wi_rope_finish'),

            // QMS Reports (Open cleanly in NEW TAB — Metalcore Industries MCI-* Doc Nos)
            array('menu_id' => $m_qms_rep,  'name' => 'Quality Policy (MCI-QMS-POL-01)',     'id_name' => 'Iso/qms_quality_policy',      'order' => 1,  'direct' => 'Yes', 'link' => 'index.php/Iso/qms_quality_policy'),
            array('menu_id' => $m_qms_rep,  'name' => 'Quality Objectives (MCI-POL-002)',    'id_name' => 'Iso/qms_quality_objectives',  'order' => 2,  'direct' => 'Yes', 'link' => 'index.php/Iso/qms_quality_objectives'),
            array('menu_id' => $m_qms_rep,  'name' => 'Material Issue Sheet (MCI-QMS-STR-01)','id_name' => 'Iso/qms_material_issue',     'order' => 3,  'direct' => 'Yes', 'link' => 'index.php/Iso/qms_material_issue'),
            array('menu_id' => $m_qms_rep,  'name' => 'RM Issue & Receive (MCI-QMS-STR-02)', 'id_name' => 'Iso/qms_rm_register',        'order' => 4,  'direct' => 'Yes', 'link' => 'index.php/Iso/qms_rm_register'),
            array('menu_id' => $m_qms_rep,  'name' => 'RM Purchase Details (MCI-QMS-PUR-01)','id_name' => 'Iso/qms_rm_purchase',        'order' => 5,  'direct' => 'Yes', 'link' => 'index.php/Iso/qms_rm_purchase'),
            array('menu_id' => $m_qms_rep,  'name' => 'Approved Suppliers (MCI-QMS-FRM-06)', 'id_name' => 'Iso/qms_approved_suppliers', 'order' => 6,  'direct' => 'Yes', 'link' => 'index.php/Iso/qms_approved_suppliers'),
            array('menu_id' => $m_qms_rep,  'name' => 'Supplier Evaluation (MCI-QMS-FRM-07)','id_name' => 'Iso/qms_supplier_eval',      'order' => 7,  'direct' => 'Yes', 'link' => 'index.php/Iso/qms_supplier_eval'),
            array('menu_id' => $m_qms_rep,  'name' => 'Incoming Inspection (MCI-QMS-FRM-08)','id_name' => 'Iso/qms_incoming_inspection','order' => 8,  'direct' => 'Yes', 'link' => 'index.php/Iso/qms_incoming_inspection'),
            array('menu_id' => $m_qms_rep,  'name' => 'WI: RM Receipt (MCI-QMS-WI-01)',      'id_name' => 'Iso/qms_wi_rm_receipt',      'order' => 9,  'direct' => 'Yes', 'link' => 'index.php/Iso/qms_wi_rm_receipt'),
            array('menu_id' => $m_qms_rep,  'name' => 'Process Flow Chart (MCI-QMS-PFD-01)', 'id_name' => 'Iso/qms_process_flow',       'order' => 10, 'direct' => 'Yes', 'link' => 'index.php/Iso/qms_process_flow'),

            // Customer Feedback (under Customer menu) & Employee Training (under HR/Employee menu)
            array('menu_id' => $m_customer, 'name' => 'Customer Feedback (ISO)',    'id_name' => 'Iso/customer_feedback',  'order' => 81),
            array('menu_id' => $m_hr,       'name' => 'Employee Training (ISO)',    'id_name' => 'Iso/employee_training',  'order' => 81),
        );

        foreach ($sub_items as $it) {
            if ($it['menu_id'] <= 0) continue;
            $ex = $this->db->query(
                "SELECT id FROM erp_sub_menu WHERE main_menu_id = ? AND id_name = ? LIMIT 1",
                array($it['menu_id'], $it['id_name'])
            )->row_array();

            $sid = 0;
            $is_dir = !empty($it['direct']) ? 'Yes' : 'No';
            $lnk    = !empty($it['link']) ? $it['link'] : '';
            if (empty($ex)) {
                $sub_ins = $filter_cols(array(
                    'main_menu_id'     => $it['menu_id'],
                    'name'             => $it['name'],
                    'id_name'          => $it['id_name'],
                    'link'             => $lnk,
                    'is_direct_link'   => $is_dir,
                    'menu_order'       => $it['order'],
                    'status'           => 'Active',
                    'show_in_list'     => 'Yes',
                    'access_to_emp_id' => '1',
                ), $sub_fields);
                $this->db->insert('erp_sub_menu', $sub_ins);
                $sid = intval($this->db->insert_id());
            } else {
                $sid = intval($ex['id']);
                if ($is_dir === 'Yes') {
                    $this->db->where('id', $sid)->update('erp_sub_menu', $filter_cols(array(
                        'name'           => $it['name'],
                        'link'           => $lnk,
                        'is_direct_link' => 'Yes',
                    ), $sub_fields));
                }
            }

            if ($sid > 0 && $this->db->table_exists('erp_role_permission')) {
                foreach ($roles_to_grant as $rid) {
                    $rp = $this->db->query(
                        "SELECT id FROM erp_role_permission WHERE company_id = ? AND role_id = ? AND menu_id = ? AND sub_menu_id = ? LIMIT 1",
                        array($cid, $rid, $it['menu_id'], $sid)
                    )->row_array();
                    if (empty($rp)) {
                        @$this->db->insert('erp_role_permission', array(
                            'company_id'  => $cid,
                            'role_id'     => $rid,
                            'menu_id'     => $it['menu_id'],
                            'sub_menu_id' => $sid,
                        ));
                    }
                }
            }
        }

        // Rename Meeting -> "Tasks & Notes", place BEFORE Dashboard (menu_order = '00'), direct click (no submenu)
        $this->db->group_start()
            ->where('id_name', 'Meeting')
            ->or_where('name', 'Meeting')
            ->or_where('name', 'Tasks & Notes')
            ->group_end()
            ->update('erp_menu', array(
                'name'           => 'Tasks & Notes',
                'is_direct_link' => 'Yes',
                'link'           => 'Meeting/list_mom',
                'menu_order'     => '00',
                'status'         => 'Active',
                'show_in_list'   => 'Yes',
            ));
        $this->db->where('id_name', 'Meeting/list_mom')->update('erp_sub_menu', array('show_in_list' => 'No'));
        $this->db->where('id_name', 'Meeting/add')->update('erp_sub_menu', array('show_in_list' => 'No'));
        return true;
    }
}
