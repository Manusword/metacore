<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Metalcore ERP — ISO 9001:2015 Compliance Pack Model
 * Auto-creates & seeds all ISO QMS tables (zero manual SQL needed on localhost or live cPanel).
 * Uses `company` table filtered by session `company_id` per Metalcore rules.
 */
class Isomodel extends CI_Model
{
    private static $ready = false;

    public function __construct()
    {
        parent::__construct();
        $this->ensure_tables();
    }

    public function cid()
    {
        return intval($this->session->userdata('company_id')) ?: 1;
    }

    public function get_company_info()
    {
        $cid = $this->cid();
        $row = array();
        if ($this->db->table_exists('company')) {
            $row = $this->db->get_where('company', array('company_id' => $cid))->row_array();
            if (empty($row)) {
                $row = $this->db->get('company')->row_array();
            }
        }
        if (empty($row)) {
            $row = array('company_id' => $cid, 'name' => 'Metalcore Industries', 'full_name' => 'Metalcore Industries', 'address' => '', 'gst_no' => '');
        }
        $logo_url = '';
        if (!empty($row['logo'])) {
            $l = ltrim(trim((string)$row['logo']), '/');
            $logo_url = (stripos($l, 'http') === 0) ? $l : base_url($l);
        } elseif (file_exists(FCPATH . 'pic/company/logo.png')) {
            $logo_url = base_url('pic/company/logo.png');
        } elseif (file_exists(FCPATH . 'pic/company/mci_logo.png')) {
            $logo_url = base_url('pic/company/mci_logo.png');
        }
        $row['logo_url'] = $logo_url;
        return $row;
    }

    public function ensure_tables()
    {
        if (self::$ready) return true;
        self::$ready = true;

        $this->db->query("
            CREATE TABLE IF NOT EXISTS iso_documents (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                doc_no VARCHAR(40) NOT NULL,
                doc_title VARCHAR(180) NOT NULL,
                doc_type VARCHAR(30) NOT NULL DEFAULT 'Form',
                clause_ref VARCHAR(40) DEFAULT '',
                department VARCHAR(80) DEFAULT 'Quality',
                rev_no VARCHAR(10) NOT NULL DEFAULT '00',
                effective_date DATE NULL,
                erp_route VARCHAR(150) DEFAULT '',
                owner_name VARCHAR(100) DEFAULT '',
                status VARCHAR(30) NOT NULL DEFAULT 'Controlled',
                notes TEXT NULL,
                updated_by VARCHAR(100) DEFAULT '',
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_iso_doc (company_id, doc_no)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $this->db->query("
            CREATE TABLE IF NOT EXISTS iso_calibration (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                equip_code VARCHAR(40) NOT NULL,
                equip_name VARCHAR(150) NOT NULL,
                make_model VARCHAR(120) DEFAULT '',
                serial_no VARCHAR(80) DEFAULT '',
                range_lc VARCHAR(100) DEFAULT '',
                location VARCHAR(100) DEFAULT 'QC Lab',
                calib_date DATE NULL,
                freq_months INT NOT NULL DEFAULT 12,
                next_due_date DATE NULL,
                agency VARCHAR(150) DEFAULT '',
                cert_no VARCHAR(100) DEFAULT '',
                result_status VARCHAR(30) NOT NULL DEFAULT 'Pass',
                remarks TEXT NULL,
                created_by VARCHAR(100) DEFAULT '',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $this->db->query("
            CREATE TABLE IF NOT EXISTS iso_audits (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                record_type VARCHAR(40) NOT NULL DEFAULT 'Internal Audit',
                audit_no VARCHAR(40) NOT NULL,
                audit_date DATE NULL,
                department VARCHAR(80) DEFAULT '',
                clause_ref VARCHAR(40) DEFAULT '',
                auditor VARCHAR(100) DEFAULT '',
                auditee VARCHAR(100) DEFAULT '',
                finding_type VARCHAR(30) NOT NULL DEFAULT 'Observation',
                finding_text TEXT NULL,
                root_cause TEXT NULL,
                corrective_action TEXT NULL,
                target_date DATE NULL,
                closed_date DATE NULL,
                status VARCHAR(20) NOT NULL DEFAULT 'Open',
                created_by VARCHAR(100) DEFAULT '',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $this->db->query("
            CREATE TABLE IF NOT EXISTS iso_risks (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                risk_no VARCHAR(30) NOT NULL,
                process_area VARCHAR(80) NOT NULL DEFAULT 'Production',
                impact_type VARCHAR(20) NOT NULL DEFAULT 'Risk',
                risk_desc TEXT NOT NULL,
                severity TINYINT NOT NULL DEFAULT 3,
                likelihood TINYINT NOT NULL DEFAULT 3,
                rpn_score INT NOT NULL DEFAULT 9,
                mitigation_plan TEXT NULL,
                owner_name VARCHAR(100) DEFAULT '',
                review_date DATE NULL,
                status VARCHAR(20) NOT NULL DEFAULT 'Active',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $this->db->query("
            CREATE TABLE IF NOT EXISTS iso_objectives (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                obj_no VARCHAR(30) NOT NULL,
                department VARCHAR(80) DEFAULT 'Quality',
                objective_title VARCHAR(200) NOT NULL,
                clause_ref VARCHAR(30) DEFAULT '6.2',
                target_val VARCHAR(40) DEFAULT '',
                actual_val VARCHAR(40) DEFAULT '',
                monitoring_method VARCHAR(150) DEFAULT '',
                unit VARCHAR(20) DEFAULT '%',
                frequency VARCHAR(30) DEFAULT 'Monthly',
                owner_name VARCHAR(100) DEFAULT '',
                status VARCHAR(20) NOT NULL DEFAULT 'On Track',
                review_date DATE NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        // Auto-add monitoring_method column for existing installations
        if ($this->db->table_exists('iso_objectives') && !$this->db->field_exists('monitoring_method', 'iso_objectives')) {
            @$this->db->query("ALTER TABLE iso_objectives ADD COLUMN monitoring_method VARCHAR(150) DEFAULT '' AFTER actual_val");
        }

        $this->db->query("
            CREATE TABLE IF NOT EXISTS iso_rewinding_checksheet (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                check_date DATE NOT NULL,
                check_time VARCHAR(12) DEFAULT '',
                traverse_ok VARCHAR(20) DEFAULT 'OK',
                killing_plate VARCHAR(20) DEFAULT 'OK',
                mc_cleaning VARCHAR(20) DEFAULT 'OK',
                roll_greasing VARCHAR(20) DEFAULT 'OK',
                checked_by VARCHAR(100) DEFAULT '',
                remarks VARCHAR(255) DEFAULT '',
                created_by VARCHAR(100) DEFAULT '',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $this->db->query("
            CREATE TABLE IF NOT EXISTS iso_rewinding_production (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                mc_no VARCHAR(30) DEFAULT 'R-01',
                prod_date DATE NOT NULL,
                shift VARCHAR(10) DEFAULT 'A',
                operator_name VARCHAR(100) DEFAULT '',
                size_mm VARCHAR(20) DEFAULT '',
                construction VARCHAR(30) DEFAULT '',
                grade VARCHAR(30) DEFAULT 'GI',
                wt_per_mtr DECIMAL(10,3) DEFAULT 0.000,
                target_12hr DECIMAL(12,2) DEFAULT 0.00,
                qty_mtr DECIMAL(12,2) DEFAULT 0.00,
                consumed_kg DECIMAL(12,2) DEFAULT 0.00,
                eff_pct DECIMAL(8,2) DEFAULT 0.00,
                scrap_gi DECIMAL(10,2) DEFAULT 0.00,
                scrap_ss DECIMAL(10,2) DEFAULT 0.00,
                scrap_blk DECIMAL(10,2) DEFAULT 0.00,
                bobbins INT DEFAULT 0,
                remarks VARCHAR(200) DEFAULT '',
                created_by VARCHAR(100) DEFAULT '',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        // Safely add missing planning fields from Customer Order / M/C Planning sheets
        if ($this->db->table_exists('production_plan')) {
            $pp_cols = array(
                'head_no'              => "VARCHAR(40) DEFAULT ''",
                'killing_plate_no'     => "VARCHAR(40) DEFAULT ''",
                'lot_no'               => "VARCHAR(50) DEFAULT ''",
                'zinc_req'             => "DECIMAL(8,2) DEFAULT 0.00",
                'rm_stock_kg'          => "DECIMAL(12,2) DEFAULT 0.00",
                'sample_test_date'     => "DATE NULL",
                'sample_test_status'   => "VARCHAR(20) DEFAULT ''",
                'sample_not_ok_reason' => "VARCHAR(200) DEFAULT ''",
            );
            foreach ($pp_cols as $col => $def) {
                if (!$this->db->field_exists($col, 'production_plan')) {
                    @$this->db->query("ALTER TABLE production_plan ADD COLUMN `{$col}` {$def}");
                }
            }
        }

        $this->db->query("
            CREATE TABLE IF NOT EXISTS iso_feedback (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                feedback_date DATE NULL,
                customer_id INT NOT NULL DEFAULT 0,
                customer_name VARCHAR(160) NOT NULL,
                contact_person VARCHAR(100) DEFAULT '',
                quality_score TINYINT NOT NULL DEFAULT 5,
                delivery_score TINYINT NOT NULL DEFAULT 5,
                packing_score TINYINT NOT NULL DEFAULT 5,
                service_score TINYINT NOT NULL DEFAULT 5,
                overall_pct DECIMAL(5,1) NOT NULL DEFAULT 100.0,
                comments TEXT NULL,
                action_taken TEXT NULL,
                created_by VARCHAR(100) DEFAULT '',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $this->db->query("
            CREATE TABLE IF NOT EXISTS iso_training (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                training_date DATE NULL,
                topic VARCHAR(200) NOT NULL,
                training_type VARCHAR(40) NOT NULL DEFAULT 'Quality / QC',
                department VARCHAR(80) DEFAULT 'Production',
                trainer_name VARCHAR(120) DEFAULT '',
                attendees TEXT NULL,
                attendee_count INT NOT NULL DEFAULT 0,
                duration_hrs DECIMAL(4,1) NOT NULL DEFAULT 1.0,
                effectiveness VARCHAR(30) NOT NULL DEFAULT 'Effective',
                remarks TEXT NULL,
                created_by VARCHAR(100) DEFAULT '',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $this->db->query("
            CREATE TABLE IF NOT EXISTS iso_5s_audits (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                audit_date DATE NULL,
                area_name VARCHAR(100) NOT NULL DEFAULT 'Production Floor',
                auditor_name VARCHAR(100) DEFAULT '',
                s1_sort TINYINT NOT NULL DEFAULT 4,
                s2_set TINYINT NOT NULL DEFAULT 4,
                s3_shine TINYINT NOT NULL DEFAULT 4,
                s4_standardize TINYINT NOT NULL DEFAULT 4,
                s5_sustain TINYINT NOT NULL DEFAULT 4,
                total_score INT NOT NULL DEFAULT 20,
                score_pct DECIMAL(5,1) NOT NULL DEFAULT 80.0,
                remarks TEXT NULL,
                created_by VARCHAR(100) DEFAULT '',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $this->db->query("
            CREATE TABLE IF NOT EXISTS iso_safety_logs (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                event_date DATE NULL,
                event_type VARCHAR(40) NOT NULL DEFAULT 'Near Miss',
                area_name VARCHAR(100) DEFAULT 'Production',
                person_name VARCHAR(100) DEFAULT '',
                severity VARCHAR(20) NOT NULL DEFAULT 'Low',
                description TEXT NOT NULL,
                action_taken TEXT NULL,
                status VARCHAR(20) NOT NULL DEFAULT 'Open',
                created_by VARCHAR(100) DEFAULT '',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $this->db->query("
            CREATE TABLE IF NOT EXISTS iso_kaizen (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                kaizen_date DATE NULL,
                idea_title VARCHAR(180) NOT NULL,
                department VARCHAR(80) DEFAULT 'Production',
                submitted_by VARCHAR(100) DEFAULT '',
                benefit_type VARCHAR(40) DEFAULT 'Scrap Reduction',
                est_saving_rs DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                details TEXT NULL,
                status VARCHAR(20) NOT NULL DEFAULT 'Submitted',
                created_by VARCHAR(100) DEFAULT '',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $this->db->query("
            CREATE TABLE IF NOT EXISTS iso_setup_approvals (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                mc_no VARCHAR(100) NOT NULL DEFAULT '',
                setup_date DATE NOT NULL,
                shift VARCHAR(20) NOT NULL DEFAULT '',
                product_type VARCHAR(100) NOT NULL DEFAULT '',
                part_name VARCHAR(150) NOT NULL DEFAULT '',
                part_no VARCHAR(100) NOT NULL DEFAULT '',
                operator_name VARCHAR(120) NOT NULL DEFAULT '',
                lot_no VARCHAR(100) NOT NULL DEFAULT '',
                pitch_area VARCHAR(150) NOT NULL DEFAULT '',
                gear_set VARCHAR(100) NOT NULL DEFAULT '',
                data_json LONGTEXT NULL,
                updated_by VARCHAR(80) NOT NULL DEFAULT '',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                KEY idx_sua_lookup (company_id, mc_no, setup_date)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $this->db->query("
            CREATE TABLE IF NOT EXISTS iso_incoming_inspections (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                supplier_id INT NOT NULL DEFAULT 0,
                supplier_name VARCHAR(180) NOT NULL DEFAULT '',
                inspection_date DATE NOT NULL,
                report_no VARCHAR(80) NOT NULL DEFAULT '',
                invoice_no VARCHAR(100) NOT NULL DEFAULT '',
                invoice_date VARCHAR(40) NOT NULL DEFAULT '',
                po_no_date VARCHAR(120) NOT NULL DEFAULT '',
                grn_no VARCHAR(80) NOT NULL DEFAULT '',
                material_grade VARCHAR(80) NOT NULL DEFAULT '',
                wire_size VARCHAR(80) NOT NULL DEFAULT '',
                lot_no VARCHAR(100) NOT NULL DEFAULT '',
                received_qty VARCHAR(100) NOT NULL DEFAULT '',
                checks_json LONGTEXT NULL,
                decision VARCHAR(40) NOT NULL DEFAULT '',
                remarks TEXT NULL,
                updated_by VARCHAR(80) NOT NULL DEFAULT '',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                KEY idx_iir_lookup (company_id, supplier_id, inspection_date)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $this->_seed_defaults();
        return true;
    }

    private function _seed_defaults()
    {
        $cid = $this->cid();
        $today = date('Y-m-d');

        // 1. Seed 24 Controlled ISO 9001:2015 Documents
        $cnt = intval($this->db->where('company_id', $cid)->count_all_results('iso_documents'));
        if ($cnt === 0) {
            $docs = array(
                array('MCI-QMS-QM-01',  'Quality Manual — Wire Rope & Strand Manufacturing', 'Manual',    '4.0–10.0', 'Management', '00', 'Iso/print_report/documents'),
                array('MCI-QMS-SOP-01', 'Control of Documented Information (SOP)',           'SOP',       '7.5',      'Quality',    '00', 'Iso/documents'),
                array('MCI-QMS-SOP-02', 'Purchasing & Approved Supplier Evaluation (SOP)',   'SOP',       '8.4',      'Purchase',   '00', 'Iso/supplier_scorecard'),
                array('MCI-QMS-SOP-03', 'Incoming Raw Wire Inspection — SS/GI 0.30–0.60mm',  'SOP',       '8.4.2',    'Quality',    '00', 'Qc/rm_qc_list'),
                array('MCI-QMS-SOP-04', 'Bobbin Winding, Stranding & Rope Closing Process',  'SOP',       '8.5.1',    'Production', '00', ''),
                array('MCI-QMS-SOP-05', 'In-Process / Final Spool Testing & TC Release',     'SOP',       '8.6',      'Quality',    '00', 'Qc/list_test1'),
                array('MCI-QMS-SOP-06', 'Non-Conforming Product Control & CAPA Procedure',   'SOP',       '8.7/10.2', 'Quality',    '00', 'Governance/capa'),
                array('MCI-QMS-SOP-07', 'Internal Audit & Management Review Procedure',      'SOP',       '9.2/9.3',  'Management', '00', 'Iso/audits'),
                array('MCI-QMS-F-01',   'Purchase Order Format',                             'Form',      '8.4.3',    'Purchase',   '00', 'Po/new_po_list'),
                array('MCI-QMS-F-02',   'Incoming Raw Material QC Inspection Report',        'Form',      '8.4.2',    'Quality',    '00', 'Qc/rm_qc_list'),
                array('MCI-QMS-F-03',   'Daily Wire Rope / Strand Production Log',           'Form',      '8.5.1',    'Production', '00', ''),
                array('MCI-QMS-F-04',   'Spool / Bobbin Final QC Test Report',               'Form',      '8.6',      'Quality',    '00', 'Qc/list_test1'),
                array('MCI-QMS-F-05',   'Quality Test Certificate (TC) — SS/GI Rope/Strand', 'Form',      '8.6',      'Quality',    '00', 'Qc/list_tc'),
                array('MCI-QMS-F-06',   'RM Rejection / Supplier Return Note',               'Form',      '8.7',      'Quality',    '00', 'Qc/rm_reject_list'),
                array('MCI-QMS-F-07',   'Customer Complaint & CAPA Action Report',           'Form',      '10.2',     'Quality',    '00', 'Governance/capa'),
                array('MCI-QMS-F-08',   'Dispatch Tax Invoice / Packing List / DC',          'Form',      '8.5.4',    'Dispatch',   '00', 'Dispatch/dispatch_list'),
                array('MCI-QMS-F-09',   'Measuring Equipment Calibration Register',          'Register',  '7.1.5',    'Quality',    '00', 'Iso/calibration'),
                array('MCI-QMS-F-10',   'Approved Supplier Evaluation Scorecard',            'Register',  '8.4.1',    'Purchase',   '00', 'Iso/supplier_scorecard'),
                array('MCI-QMS-F-11',   'Internal Audit Schedule & Findings Log',            'Register',  '9.2',      'Management', '00', 'Iso/audits'),
                array('MCI-QMS-F-12',   'Management Review Meeting (MRM) Minutes',           'Form',      '9.3',      'Management', '00', 'Meeting/list_mom'),
                array('MCI-QMS-F-13',   'Risk & Opportunity Assessment Register',            'Register',  '6.1',      'Management', '00', 'Iso/risk_objectives'),
                array('MCI-QMS-F-14',   'Quality Objectives & KPI Monitoring Sheet',         'Register',  '6.2',      'Quality',    '00', 'Iso/risk_objectives'),
                array('MCI-QMS-F-15',   'Customer Satisfaction & Feedback Register',         'Register',  '9.1.2',    'Sales',      '00', 'Iso/feedback_training'),
                array('MCI-QMS-F-16',   'Employee Training & Competence Record',             'Register',  '7.2',      'HR',         '00', 'Iso/feedback_training'),
            );
            foreach ($docs as $d) {
                $this->db->insert('iso_documents', array(
                    'company_id'     => $cid,
                    'doc_no'         => $d[0],
                    'doc_title'      => $d[1],
                    'doc_type'       => $d[2],
                    'clause_ref'     => $d[3],
                    'department'     => $d[4],
                    'rev_no'         => $d[5],
                    'effective_date' => $today,
                    'erp_route'      => $d[6],
                    'owner_name'     => 'QMR / Admin',
                    'status'         => 'Controlled',
                ));
            }
        }

        // 2. Seed baseline calibration instruments if empty
        $cal_cnt = intval($this->db->where('company_id', $cid)->count_all_results('iso_calibration'));
        if ($cal_cnt === 0) {
            $next1 = date('Y-m-d', strtotime('+9 months'));
            $next2 = date('Y-m-d', strtotime('+6 months'));
            $inst = array(
                array('INST-01', 'Digital Micrometer (Wire Dia)',     'Mitutoyo 0–25 mm', '0.001 mm', 'QC Lab',       12, $next1),
                array('INST-02', 'Digital Vernier Caliper',           'Mitutoyo 0–150 mm','0.01 mm',  'QC Lab',       12, $next1),
                array('INST-03', 'Tensile / Breaking Load Machine',   'UTM 10 kN',        '0.01 kN',  'QC Lab',       12, $next2),
                array('INST-04', 'Digital Weighing Scale (Spools)',   'Platform 300 Kg',  '0.01 Kg',  'Dispatch/FG',  12, $next1),
                array('INST-05', 'Precision Weighing Scale (Samples)','Table Top 5 Kg',   '0.1 g',    'QC Lab',       12, $next2),
                array('INST-06', 'Lay Length / Pitch Gauge & Ruler',  'Steel 300 mm',     '0.5 mm',   'Stranding',    12, $next1),
            );
            foreach ($inst as $i) {
                $this->db->insert('iso_calibration', array(
                    'company_id'    => $cid,
                    'equip_code'    => $i[0],
                    'equip_name'    => $i[1],
                    'make_model'    => $i[2],
                    'range_lc'      => $i[3],
                    'location'      => $i[4],
                    'calib_date'    => $today,
                    'freq_months'   => $i[5],
                    'next_due_date' => $i[6],
                    'agency'        => 'NABL Accredited Lab',
                    'cert_no'       => 'PENDING-UPDATE',
                    'result_status' => 'Pass',
                    'remarks'       => 'Sample master entry — update actual certificate & dates',
                    'created_by'    => 'System',
                ));
            }
        }

        // 3. Seed baseline Quality Objectives if empty
        $obj_cnt = intval($this->db->where('company_id', $cid)->count_all_results('iso_objectives'));
        if ($obj_cnt === 0) {
            $objs = array(
                array('OBJ-01', 'Production', 'Keep Wire Rope & Strand Production Rejection below 1.5%', '6.2', '1.5', '', '%', 'Monthly', 'Production Head'),
                array('OBJ-02', 'Dispatch',   'Achieve On-Time Customer Dispatch Delivery >= 95%',       '6.2', '95',  '', '%', 'Monthly', 'Dispatch Incharge'),
                array('OBJ-03', 'Quality',    'Maintain 100% Valid Instrument Calibration Compliance',   '7.1.5','100','', '%', 'Monthly', 'QC Head'),
                array('OBJ-04', 'Quality',    'Limit Customer Quality Complaints to <= 2 per Quarter',   '9.1.2','2',  '', 'Nos','Quarterly','QMR'),
                array('OBJ-05', 'Purchase',   'Maintain Incoming RM Wire Lot Acceptance Rate >= 98%',    '8.4', '98',  '', '%', 'Monthly', 'Purchase Head'),
            );
            foreach ($objs as $o) {
                $this->db->insert('iso_objectives', array(
                    'company_id'      => $cid,
                    'obj_no'          => $o[0],
                    'department'      => $o[1],
                    'objective_title' => $o[2],
                    'clause_ref'      => $o[3],
                    'target_val'      => $o[4],
                    'actual_val'      => $o[5],
                    'unit'            => $o[6],
                    'frequency'       => $o[7],
                    'owner_name'      => $o[8],
                    'status'          => 'On Track',
                    'review_date'     => $today,
                ));
            }
        }

        // Auto-migrate legacy MC- prefix to MCI- for Policy docs
        $this->db->where('company_id', $cid)->where('doc_no', 'MC-POL-002')->update('iso_documents', array('doc_no' => 'MCI-POL-002'));
        $this->db->query("UPDATE iso_documents SET doc_no = CONCAT('MCI-', SUBSTRING(doc_no, 4)) WHERE company_id = ? AND doc_no LIKE 'MC-QMS-%'", array($cid));
        $this->db->where('company_id', $cid)->where('doc_no', 'MCI-QMS-QM-01')->where('erp_route', 'Iso/dashboard')->update('iso_documents', array('erp_route' => 'Iso/print_report/documents'));

        // 3b. Auto-ensure Metalcore's own Policy docs exist in iso_documents
        $pol_docs = array(
            array('MCI-QMS-POL-01', 'Quality Policy (ISO 9001:2015 Wall Display)',   'Policy',           '5.2',   'Management', '00', 'Iso/qms_quality_policy'),
            array('MCI-POL-002',    'Quality Objectives (ISO 9001:2015 Policy)',      'Policy',           '6.2',   'Quality',    '00', 'Iso/qms_quality_objectives'),
            array('MCI-QMS-STR-01', 'Material Issue Sheet (Date-Wise)',               'Form',             '8.5.4', 'Store',      '00', 'Iso/qms_material_issue'),
            array('MCI-QMS-STR-02', 'RM Issue & Receive Register (Monthly 01-31)',    'Register',         '8.5.4', 'Store',      '00', 'Iso/qms_rm_register'),
            array('MCI-QMS-PUR-01', 'RM Purchase Details Register (Supplier-Wise)',   'Register',         '8.4',   'Purchase',   '00', 'Iso/qms_rm_purchase'),
            array('MCI-QMS-FRM-06', 'Approved Supplier List (ASL)',                   'Form',             '8.4.1', 'Purchase',   '00', 'Iso/qms_approved_suppliers'),
            array('MCI-QMS-FRM-07', 'Supplier Evaluation Form',                       'Form',             '8.4.1', 'Purchase',   '00', 'Iso/qms_supplier_eval'),
            array('MCI-QMS-FRM-08', 'Incoming Material Inspection Report',            'Form',             '8.4.2', 'Quality',    '00', 'Iso/qms_incoming_inspection'),
            array('MCI-QMS-WI-01',  'Work Instruction — Raw Material Receipt (FIFO)', 'Work Instruction', '8.5.4', 'Store',      '00', 'Iso/qms_wi_rm_receipt'),
            array('MCI-QMS-PFD-01', 'Process Flow Chart (Wire Rope & Strand Mfg)',    'Chart',            '4.4',   'Production', '00', 'Iso/qms_process_flow'),
            array('MCI-QMS-RMS-01', 'RM Wire Specification — Chemical Properties',    'Specification',    '8.6',   'Quality',    '00', 'Iso/qms_rm_chem_spec'),
            array('MCI-QMS-RMS-02', 'RM Wire Specification — Physical Properties',    'Specification',    '8.6',   'Quality',    '00', 'Iso/qms_rm_phys_spec'),
            array('MCI-QMS-NCR-01', 'RM Physical Properties Non-Conformance Record',  'Record',           '8.7',   'Quality',    '00', 'Iso/qms_rm_nc_record'),
            array('MCI-QMS-QCF-01', 'Raw Material Test Record (UTM / Zinc)',          'Record',           '8.6',   'Quality',    '00', 'Iso/qms_rm_test_record'),
            array('MCI-QMS-STR-03', 'Wire Receipt Record (Store / Weighment)',        'Record',           '7.5',   'Store',      '00', 'Iso/qms_wire_receipt'),
            array('MCI-PROD-WR-02', 'Rewinding Machine Daily Check Sheet',            'Form',             '8.5.1', 'Production', '00', 'Iso/rewinding_checksheet'),
            array('MCI-QMS-WI-23',  'Instruction: Rope Machine Operating & Safety',   'Work Instruction', '8.5.1', 'Production', '00', 'Iso/wi_rope_machine'),
            array('MCI-QMS-WI-24',  'Instruction: Spooling M/C Operating & Safety',   'Work Instruction', '8.5.1', 'Production', '00', 'Iso/wi_spooling_machine'),
            array('MCI-QMS-WI-26',  'Instruction: Rope Finish Tooling Setting',       'Work Instruction', '8.5.1', 'Production', '00', 'Iso/wi_rope_finish'),
            array('MCI-QMS-QCF-02', 'Finish Rope/Core/Strand Testing Sheet (FG QC)',  'Form',             '8.6',   'Quality',    '00', 'Iso/qms_fg_testing_sheet'),
            array('MCI-MNT-BD-01',  'Machine Breakdown Complaint Sheet',              'Form',             '8.5',   'Maintenance','00', 'Iso/qms_breakdown_sheet'),
            array('MCI-MNT-TPM-02', 'Total Productive Maintenance (TPM) Sheet',       'Form',             '8.5',   'Maintenance','00', 'Iso/qms_tpm_sheet'),
            array('MCI-PUR-PLN-01', 'Customer Order Wise Wire Planning',              'Form',             '8.1',   'Planning',   '00', 'Iso/qms_order_wire_planning'),
            array('MCI-PROD-PLN-01','Rope M/C Wise Planning Sheet',                   'Form',             '8.5',   'Planning',   '00', 'Iso/qms_mc_planning'),
            array('MCI-PROD-SUA-03','Set-Up Approval Form (First-Off)',               'Form',             '8.5',   'Production', '00', 'Iso/qms_setup_approval'),
            array('MCI-PROD-DPR-01','Daily Rope Production Report (Tubular+Rewind)',  'Report',           '8.5',   'Production', '00', 'Iso/qms_daily_prod_report'),
            array('MCI-PROD-DPE-05','Daily M/C-Wise Production Entry Sheet (Print)',  'Form',             '8.5',   'Production', '00', 'Iso/qms_daily_prod_entry'),
            array('MCI-QC-SPT-04',  'Spool QC Testing Entry Sheet (Print)',           'Form',             '8.6',   'Quality',    '00', 'Iso/qms_spool_qc_entry'),
            array('MCI-PROD-RWP-01','Rewinding M/C Production Entry & Register',      'Form',             '8.5',   'Production', '00', 'Iso/rewinding_production'),
            array('MCI-QMS-QA-09',  'Rope Defect Sheet (Rewinding Inspection)',       'Form',             '8.7',   'Quality',    '00', 'Iso/qms_rope_defect_sheet'),
            array('MCI-QMS-WI-06',  'SOP / WI: Wire Rope Manufacturing Procedure',    'SOP',              '8.5.1', 'Production', '00', 'Iso/wi_wire_rope_procedure'),
            array('MCI-PROD-CHK-01','Finish Material Check Points (OK vs Not OK)',    'Specification',    '8.6',   'Quality',    '00', 'Iso/qms_finish_checkpoints'),
            array('MCI-QMS-NCR-02', 'Rope Finish Material N.C. Sheet',                'Record',           '8.7',   'Quality',    '00', 'Iso/qms_rope_finish_nc'),
            array('MCI-QMS-PFC-02', 'Process Flow Chart — Detailed Matrix (Op 10-90)','Chart',            '4.4',   'Production', '00', 'Iso/qms_pfc_matrix'),
            array('MCI-PROD-RMR-01','Month Wise & Daily Wise RM Requirement Plan',    'Report',           '8.1',   'Planning',   '00', 'Iso/qms_daily_rm_req'),
            array('MCI-PROD-MPS-02','Machine Programme Sheet (Parameter Card)',       'Form',             '8.5',   'Production', '00', 'Iso/qms_machine_programme'),
            array('MCI-PROD-LAC-01','Daily Line Audit Check Sheet (Hindi/Eng)',       'Form',             '9.2',   'Production', '00', 'Iso/qms_daily_line_audit'),
            array('MCI-MNT-LBL-01', 'Machine Number Identification Placards',         'Chart',            '7.1.3', 'Maintenance','00', 'Iso/qms_machine_labels'),
            array('MCI-PROD-MC-04', 'Machine Daily Check Sheet (Shift A & B)',        'Form',             '8.5',   'Production', '00', 'Iso/qms_machine_checksheet'),
            array('MCI-QMS-SWOT-01','AI SWOT Analysis (Live ERP Diagnostic)',         'Report',           '4.1',   'Management', '00', 'Iso/qms_swot_analysis'),
            array('MCI-QMS-ORG-01', 'Organization Chart & Roles (Live Master)',       'Chart',            '5.3',   'Management', '00', 'Iso/qms_org_chart'),
            array('MCI-QMS-WI-02',  'WI: Wire Inspection & Testing (Sample Plan)',    'Work Instruction', '8.4.2', 'Quality',    '00', 'Iso/wi_wire_inspection'),
        );
        foreach ($pol_docs as $pd) {
            $pol_ex = $this->db->get_where('iso_documents', array('company_id' => $cid, 'doc_no' => $pd[0]))->row_array();
            if (empty($pol_ex)) {
                $this->db->insert('iso_documents', array(
                    'company_id'     => $cid,
                    'doc_no'         => $pd[0],
                    'doc_title'      => $pd[1],
                    'doc_type'       => $pd[2],
                    'clause_ref'     => $pd[3],
                    'department'     => $pd[4],
                    'rev_no'         => $pd[5],
                    'effective_date' => $today,
                    'erp_route'      => $pd[6],
                    'owner_name'     => 'QMS Coordinator',
                    'status'         => 'Controlled',
                ));
            }
        }
        $pol_objs = array(
            array('QO-01', 'Sales / Quality', 'Customer Satisfaction',        '≥ 95%',               'Customer Feedback',  'Quarterly'),
            array('QO-02', 'Dispatch',        'On-Time Delivery',             '≥ 95%',               'Dispatch Records',   'Monthly'),
            array('QO-03', 'Quality',         'Incoming Material Inspection', '100%',                'Inspection Reports', 'Every Lot'),
            array('QO-04', 'Production',      'Internal Product Rejection',   '≤ 2%',                'Production Records', 'Monthly'),
            array('QO-05', 'Quality',         'Customer Complaints',          '0 %',                 'Complaint Register', 'Monthly'),
            array('QO-06', 'Quality',         'Internal Audit Completion',    '100%',                'Audit Reports',      'Annual'),
            array('QO-07', 'Management',      'Management Review Meeting',    'Minimum 1 per Year',  'MRM Minutes',        'Yearly'),
            array('QO-08', 'HR',              'Employee Training',            'Minimum 1 per Month', 'Training Records',   'Monthly'),
        );
        foreach ($pol_objs as $po) {
            $ex_o = $this->db->get_where('iso_objectives', array('company_id' => $cid, 'obj_no' => $po[0]))->row_array();
            if (empty($ex_o)) {
                $this->db->insert('iso_objectives', array(
                    'company_id'        => $cid,
                    'obj_no'            => $po[0],
                    'department'        => $po[1],
                    'objective_title'   => $po[2],
                    'clause_ref'        => '6.2',
                    'target_val'        => $po[3],
                    'actual_val'        => '',
                    'monitoring_method' => $po[4],
                    'unit'              => '',
                    'frequency'         => $po[5],
                    'owner_name'        => 'QMS Coordinator',
                    'status'            => 'On Track',
                    'review_date'       => $today,
                ));
            }
        }
    }

    /**
     * Fetch a single controlled document metadata by doc_no (for printing ISO headers on any ERP report).
     */
    public function get_doc_meta($doc_no)
    {
        $cid = $this->cid();
        $row = $this->db->get_where('iso_documents', array('company_id' => $cid, 'doc_no' => $doc_no))->row_array();
        if (!empty($row)) return $row;
        return array(
            'doc_no'         => $doc_no,
            'doc_title'      => 'Controlled QMS Record',
            'rev_no'         => '00',
            'effective_date' => date('Y-m-d'),
            'clause_ref'     => 'ISO 9001:2015',
            'department'     => 'Quality',
        );
    }

    /* ---------- DASHBOARD READINESS SUMMARY ---------- */
    public function get_dashboard_summary()
    {
        $cid = $this->cid();
        $today = date('Y-m-d');
        $soon  = date('Y-m-d', strtotime('+30 days'));

        $doc_total = intval($this->db->where('company_id', $cid)->count_all_results('iso_documents'));
        $cal_total = intval($this->db->where('company_id', $cid)->count_all_results('iso_calibration'));
        $cal_over  = intval($this->db->where('company_id', $cid)->where('next_due_date <', $today)->count_all_results('iso_calibration'));
        $cal_soon  = intval($this->db->where('company_id', $cid)->where('next_due_date >=', $today)->where('next_due_date <=', $soon)->count_all_results('iso_calibration'));
        $aud_open  = intval($this->db->where('company_id', $cid)->where('status', 'Open')->count_all_results('iso_audits'));
        $aud_total = intval($this->db->where('company_id', $cid)->count_all_results('iso_audits'));
        $risk_cnt  = intval($this->db->where('company_id', $cid)->where('status', 'Active')->count_all_results('iso_risks'));
        $obj_cnt   = intval($this->db->where('company_id', $cid)->count_all_results('iso_objectives'));
        $fb_cnt    = intval($this->db->where('company_id', $cid)->count_all_results('iso_feedback'));
        $tr_cnt    = intval($this->db->where('company_id', $cid)->count_all_results('iso_training'));
        $capa_open = $this->db->table_exists('erp_capa_complaints')
            ? intval($this->db->where('company_id', $cid)->where('status !=', 'Closed')->count_all_results('erp_capa_complaints')) : 0;

        $fb_avg_row = $this->db->query("SELECT AVG(overall_pct) AS avg_pct FROM iso_feedback WHERE company_id = ?", array($cid))->row_array();
        $fb_avg = !empty($fb_avg_row['avg_pct']) ? round(floatval($fb_avg_row['avg_pct']), 1) : 0;

        // Calculate ISO readiness score (simple transparent weighted check)
        $score = 0;
        if ($doc_total >= 15) $score += 20;
        if ($cal_total > 0 && $cal_over === 0) $score += 20; elseif ($cal_total > 0) $score += 10;
        if ($aud_total > 0) $score += 15;
        if ($risk_cnt > 0) $score += 10;
        if ($obj_cnt > 0) $score += 10;
        if ($fb_cnt > 0) $score += 10;
        if ($tr_cnt > 0) $score += 10;
        if ($capa_open === 0) $score += 5;

        return array(
            'readiness_score' => min(100, $score),
            'doc_total'       => $doc_total,
            'cal_total'       => $cal_total,
            'cal_overdue'     => $cal_over,
            'cal_due_soon'    => $cal_soon,
            'aud_total'       => $aud_total,
            'aud_open'        => $aud_open,
            'risk_cnt'        => $risk_cnt,
            'obj_cnt'         => $obj_cnt,
            'fb_cnt'          => $fb_cnt,
            'fb_avg'          => $fb_avg,
            'tr_cnt'          => $tr_cnt,
            'capa_open'       => $capa_open,
            'docs'            => $this->db->where('company_id', $cid)->order_by('doc_no', 'ASC')->get('iso_documents')->result_array(),
        );
    }

    /* ---------- AUTO SUPPLIER EVALUATION SCORECARD (Clause 8.4.1) ---------- */
    public function get_supplier_scorecard()
    {
        if (!$this->db->table_exists('supplier')) return array();
        $sups = $this->db->query("SELECT id, name, city, state, status FROM supplier WHERE status = 'Active' ORDER BY name ASC")->result_array();
        $has_pinv = $this->db->table_exists('product_invoice_entry');
        $has_po   = $this->db->table_exists('po_entry');
        $has_rej  = $this->db->table_exists('qc_rm_inspection_coils') && $this->db->table_exists('qc_rm_inspection');

        $out = array();
        foreach ($sups as $s) {
            $sid = intval($s['id']);
            $po_cnt = $has_po ? intval($this->db->query("SELECT COUNT(*) AS c FROM po_entry WHERE supplier_id = ?", array($sid))->row()->c) : 0;
            $inv_cnt = $has_pinv ? intval($this->db->query("SELECT COUNT(*) AS c FROM product_invoice_entry WHERE supplier_id = ?", array($sid))->row()->c) : 0;
            $inv_val = $has_pinv ? floatval($this->db->query("SELECT COALESCE(SUM(grandtotal),0) AS v FROM product_invoice_entry WHERE supplier_id = ?", array($sid))->row()->v) : 0;

            $lot_tot = 0; $lot_fail = 0;
            if ($has_rej) {
                $r = $this->db->query("
                    SELECT COUNT(*) AS tot,
                           SUM(CASE WHEN UPPER(COALESCE(C.qc_decision,'')) IN ('REJECT','REJECTED','FAIL') THEN 1 ELSE 0 END) AS fail_c
                    FROM qc_rm_inspection_coils C
                    INNER JOIN qc_rm_inspection Q ON Q.id = C.rm_qc_id
                    WHERE Q.supplier_id = ?
                ", array($sid))->row_array();
                $lot_tot  = intval($r['tot'] ?? 0);
                $lot_fail = intval($r['fail_c'] ?? 0);
            }

            // Quality Score (60 marks) + Fulfillment/Consistency Score (40 marks)
            $qual_pct = ($lot_tot > 0) ? round((($lot_tot - $lot_fail) / $lot_tot) * 100, 1) : 100.0;
            $otd_pct  = ($po_cnt > 0) ? min(100.0, round(($inv_cnt / $po_cnt) * 100, 1)) : ($inv_cnt > 0 ? 100.0 : 0.0);
            $rating_score = ($po_cnt > 0 || $inv_cnt > 0 || $lot_tot > 0)
                ? round(($qual_pct * 0.6) + ($otd_pct * 0.4), 1)
                : 0.0;

            $grade = 'New / Unrated';
            if ($rating_score >= 90) $grade = 'A — Approved';
            elseif ($rating_score >= 75) $grade = 'B — Conditional';
            elseif ($rating_score > 0) $grade = 'C — Needs Improvement';

            $out[] = array(
                'supplier_id'   => $sid,
                'supplier_name' => $s['name'],
                'city'          => $s['city'] ?: '',
                'po_count'      => $po_cnt,
                'inv_count'     => $inv_cnt,
                'inv_value'     => $inv_val,
                'lots_tested'   => $lot_tot,
                'lots_rejected' => $lot_fail,
                'quality_pct'   => $qual_pct,
                'otd_pct'       => $otd_pct,
                'total_score'   => $rating_score,
                'grade'         => $grade,
            );
        }
        usort($out, function ($a, $b) {
            if ($b['inv_value'] !== $a['inv_value']) return ($b['inv_value'] <=> $a['inv_value']);
            return strcmp($a['supplier_name'], $b['supplier_name']);
        });
        return $out;
    }

    /* ---------- TELEGRAM ALERTS FOR ISO (Calibration, Audit, Feedback, Training) ---------- */
    public function send_iso_telegram($html_msg)
    {
        $cid = $this->cid();
        $this->load->model('Telegrammodel');
        $token = $this->Telegrammodel->get_token($cid);
        if ($token === '') return array('ok' => false, 'error' => 'Telegram bot token not configured.');

        $chat_ids = array();
        if ($this->db->table_exists('ai_telegram_groups')) {
            $grps = $this->db->query("SELECT chat_id FROM ai_telegram_groups WHERE company_id = ? AND is_active = 1", array($cid))->result_array();
            foreach ($grps as $g) { if (!empty($g['chat_id'])) $chat_ids[$g['chat_id']] = $g['chat_id']; }
        }
        if (empty($chat_ids) && $this->db->table_exists('ai_settings')) {
            $st = $this->db->select('telegram_allowed_user_ids')->where('company_id', $cid)->get('ai_settings')->row_array();
            foreach (explode(',', (string)($st['telegram_allowed_user_ids'] ?? '')) as $u) { if (trim($u) !== '') $chat_ids[trim($u)] = trim($u); }
        }
        if (empty($chat_ids)) return array('ok' => false, 'error' => 'No active Telegram chat connected.');

        $sent = 0;
        foreach ($chat_ids as $chat_id) {
            $res = $this->Telegrammodel->tg_request($token, 'sendMessage', array(
                'chat_id'    => $chat_id,
                'text'       => $html_msg,
                'parse_mode' => 'HTML',
            ));
            if (!empty($res['ok'])) $sent++;
        }
        return array('ok' => ($sent > 0), 'sent' => $sent);
    }

    public function send_iso_digest_telegram()
    {
        $cid = $this->cid();
        $today = date('Y-m-d');
        $soon  = date('Y-m-d', strtotime('+30 days'));
        $lines = array("🏛 <b>ISO 9001:2015 Daily Reminder</b> (" . date('d M Y') . ")", "");

        $cal_due = $this->db->query("SELECT equip_code, equip_name, next_due_date FROM iso_calibration WHERE company_id = ? AND next_due_date <= ? ORDER BY next_due_date ASC LIMIT 6", array($cid, $soon))->result_array();
        if (!empty($cal_due)) {
            $lines[] = "📏 <b>Calibration Due / Overdue:</b>";
            foreach ($cal_due as $c) {
                $flag = ($c['next_due_date'] < $today) ? '🔴 OVERDUE' : '🟡 SOON';
                $lines[] = "• {$flag} — <b>{$c['equip_code']}</b> {$c['equip_name']} (Due: " . date('d M', strtotime($c['next_due_date'])) . ")";
            }
            $lines[] = "";
        }

        $aud_open = $this->db->query("SELECT audit_no, finding_type, department, finding_text FROM iso_audits WHERE company_id = ? AND status = 'Open' ORDER BY id DESC LIMIT 5", array($cid))->result_array();
        if (!empty($aud_open)) {
            $lines[] = "🕵 <b>Open Audits / MRM Findings:</b>";
            foreach ($aud_open as $a) {
                $lines[] = "• <b>{$a['audit_no']}</b> [{$a['finding_type']}] {$a['department']}: " . mb_strimwidth((string)$a['finding_text'], 0, 50, '...');
            }
            $lines[] = "";
        }

        $fb_cnt = intval($this->db->where('company_id', $cid)->count_all_results('iso_feedback'));
        $tr_cnt = intval($this->db->where('company_id', $cid)->count_all_results('iso_training'));
        $lines[] = "😊 Customer Feedback Entries: <b>{$fb_cnt}</b> | 🎓 Training Records: <b>{$tr_cnt}</b>";
        if (empty($cal_due) && empty($aud_open)) {
            $lines[] = "✅ All calibrations valid &amp; no open audit NCs!";
        }
        return $this->send_iso_telegram(implode("\n", $lines));
    }

    /* ---------- AUTO-SYNC CALIBRATION / AUDIT / MRM INTO Meeting/list_mom ---------- */
    public function sync_to_mom($entry_type, $title, $details, $target_date = '', $dept = 'Quality', $owner = 'QMR', $priority_label = 'High')
    {
        if (!$this->db->table_exists('mom')) return 0;
        $this->load->model('Meetingmodel');
        $this->Meetingmodel->ensure_schema();
        $today = date('Y-m-d');
        $prio_num = ($priority_label === 'Urgent') ? 1 : (($priority_label === 'High') ? 2 : 3);
        $hdr = array(
            'entry_type'     => $entry_type,
            'title'          => mb_strimwidth(trim((string)$title), 0, 140, '...'),
            'department'     => $dept ?: 'Quality',
            'entry_date'     => $today,
            'chair_person'   => $owner ?: 'QMR',
            'participants'   => '',
            'review'         => trim((string)$details),
            'current_status' => '',
            'action_taken'   => '',
            'resp'           => $owner ?: 'QMR',
            'target_date'    => $target_date ?: $today,
            'reminder_time'  => '',
            'comp_date'      => '0000-00-00',
            'status'         => 'Pending',
            'md_review'      => '',
            'priority'       => $prio_num,
            'priority_label' => $priority_label,
            'save_by'        => 'ISO-Auto',
            'save_date'      => $today,
        );
        return intval($this->Meetingmodel->save_hub_entry(0, $hdr, array()));
    }

    /* ---------- FIFO STOCK AGE ALERT (Auto-Calculated from product_stock) ---------- */
    public function get_fifo_stock_alerts()
    {
        if (!$this->db->table_exists('product_stock')) return array();
        $rows = $this->db->query("
            SELECT PS.product_stock_id, PS.lotno, PS.recive_stock_level AS qty, PS.save_date,
                   COALESCE(P.name, CONCAT('Product #', PS.product_id)) AS product_name,
                   COALESCE(P.product_type, 'RM') AS product_type,
                   COALESCE(G.name, '') AS grade_name,
                   DATEDIFF(CURDATE(), DATE(PS.save_date)) AS age_days
            FROM product_stock PS
            LEFT JOIN product P ON P.product_id = PS.product_id
            LEFT JOIN product_grade G ON G.id = PS.product_grade_id
            WHERE CAST(PS.recive_stock_level AS DECIMAL(12,2)) > 0
              AND PS.save_date IS NOT NULL AND PS.save_date != '0000-00-00 00:00:00'
            ORDER BY PS.save_date ASC
            LIMIT 100
        ")->result_array();
        return $rows;
    }

    /* ---------- MACHINE MTBF & MTTR (Auto-Calculated from maint_problem) ---------- */
    public function get_machine_reliability($days = 90)
    {
        if (!$this->db->table_exists('maint_problem')) return array();
        $days = max(30, intval($days));
        $from = date('Y-m-d', strtotime("-{$days} days"));
        $avail_hrs = $days * 16.0; // standard 2-shift plant baseline (16 hrs/day)
        $rows = $this->db->query("
            SELECT M.mc_no,
                   COUNT(*) AS bd_count,
                   SUM(COALESCE(M.breakdown_total_time_in_min, 0)) AS total_down_min,
                   SUM(COALESCE(M.production_loss_kg, 0)) AS total_loss_kg,
                   SUM(COALESCE(M.total_cost, 0)) AS total_cost,
                   MAX(M.entry_date) AS last_bd_date
            FROM maint_problem M
            WHERE M.entry_date >= ? AND COALESCE(M.mc_no, '') != ''
            GROUP BY M.mc_no
            ORDER BY bd_count DESC, total_down_min DESC
        ", array($from))->result_array();

        foreach ($rows as &$r) {
            $cnt = max(1, intval($r['bd_count']));
            $down_min = floatval($r['total_down_min']);
            $r['mttr_min'] = round($down_min / $cnt, 1);
            $uptime_hrs = max(0.0, $avail_hrs - ($down_min / 60.0));
            $r['mtbf_hrs'] = round($uptime_hrs / $cnt, 1);
        }
        unset($r);
        return $rows;
    }

    /* ---------- SAFE DAYS COUNTER (Days Since Last Injury/Accident) ---------- */
    public function get_safe_days()
    {
        $cid = $this->cid();
        if (!$this->db->table_exists('iso_safety_logs')) return 0;
        $r = $this->db->query("
            SELECT MAX(event_date) AS last_acc
            FROM iso_safety_logs
            WHERE company_id = ? AND event_type IN ('Injury','Accident','Lost Time Injury')
        ", array($cid))->row_array();
        if (!empty($r['last_acc'])) {
            return max(0, intval((strtotime(date('Y-m-d')) - strtotime($r['last_acc'])) / 86400));
        }
        // If zero injuries logged, count from earliest safety log or 365 baseline
        $first = $this->db->query("SELECT MIN(event_date) AS first_dt FROM iso_safety_logs WHERE company_id = ?", array($cid))->row_array();
        if (!empty($first['first_dt'])) {
            return max(1, intval((strtotime(date('Y-m-d')) - strtotime($first['first_dt'])) / 86400) + 1);
        }
        return 0;
    }

    /* ---------- MATERIAL ISSUE SHEET (MCI-QMS-STR-01) ---------- */
    public function get_material_issue_rows($from, $to)
    {
        if (!$this->db->table_exists('indent_store_req') || !$this->db->table_exists('indent_store_req_details')) return array();
        return $this->db->query("
            SELECT R.entry_date, COALESCE(NULLIF(R.shift,''), 'A') AS shift,
                   COALESCE(P.name, D.new_product_name, 'RM Wire') AS product_name,
                   COALESCE(P.size, P.outer_dia_1, '') AS size_mm,
                   COALESCE(G.name, D.grade, '') AS grade_name,
                   COALESCE(D.pkg, 0) AS coils,
                   COALESCE(D.issuequnt, D.qunt, 0) AS net_wt,
                   COALESCE(D.receivedby, R.indentor, R.request_by, '') AS supervisor,
                   TRIM(CONCAT(COALESCE(D.rowremrks,''), ' ', COALESCE(R.purpose,''))) AS remarks
            FROM indent_store_req_details D
            INNER JOIN indent_store_req R ON R.indent_store_req_id = D.indent_store_req_id
            LEFT JOIN product P ON P.product_id = D.product_id
            LEFT JOIN product_grade G ON G.id = D.grade
            WHERE R.entry_date BETWEEN ? AND ?
              AND UPPER(TRIM(COALESCE(P.product_type,''))) = 'RM'
            ORDER BY R.entry_date ASC, D.details_id ASC
            LIMIT 250
        ", array($from, $to))->result_array();
    }

    /* ---------- MONTHLY RM ISSUE & RECEIVE REGISTER (MCI-QMS-STR-02) ---------- */
    public function get_rm_monthly_register($month, $year)
    {
        $month = max(1, min(12, intval($month)));
        $year  = max(2020, min(2100, intval($year)));
        $days  = intval(cal_days_in_month(CAL_GREGORIAN, $month, $year));
        $from  = sprintf('%04d-%02d-01', $year, $month);
        $to    = sprintf('%04d-%02d-%02d', $year, $month, $days);

        $rec_map = array(); // key: size|grade|party
        $iss_map = array(); // key: size|grade
        $sum_map = array(); // key: size|grade

        // 1. RM Received from product_invoice_entry_details
        if ($this->db->table_exists('product_invoice_entry_details')) {
            $rrows = $this->db->query("
                SELECT D.invoice_date, DAY(D.invoice_date) AS dy,
                       COALESCE(S.name, 'Supplier') AS party_name,
                       COALESCE(NULLIF(P.size,''), NULLIF(P.outer_dia_1,''), P.name, 'N/A') AS size_mm,
                       COALESCE(G.name, '') AS grade_name,
                       COALESCE(D.net, 0) AS qty_kg,
                       COALESCE(D.package, 0) AS bobbins
                FROM product_invoice_entry_details D
                LEFT JOIN supplier S ON S.id = D.supplier_id
                LEFT JOIN product P ON P.product_id = D.product_id
                LEFT JOIN product_grade G ON G.id = D.product_grade_id
                WHERE D.invoice_date BETWEEN ? AND ?
                  AND UPPER(TRIM(COALESCE(P.product_type,''))) = 'RM'
                ORDER BY D.invoice_date ASC
            ", array($from, $to))->result_array();

            foreach ($rrows as $rr) {
                $sz = trim((string)$rr['size_mm']);
                $gr = trim((string)$rr['grade_name']) ?: (stripos($sz, 'SS') !== false ? 'SS' : 'GI');
                $pt = trim((string)$rr['party_name']);
                $dy = intval($rr['dy']);
                $q  = floatval($rr['qty_kg']);
                $bb = intval($rr['bobbins']);

                $k_rec = "{$pt}|{$sz}|{$gr}";
                if (!isset($rec_map[$k_rec])) {
                    $rec_map[$k_rec] = array('party' => $pt, 'size' => $sz, 'grade' => $gr, 'days' => array(), 'tot_kg' => 0, 'tot_bb' => 0);
                }
                if (!isset($rec_map[$k_rec]['days'][$dy])) $rec_map[$k_rec]['days'][$dy] = array('kg' => 0, 'bb' => 0);
                $rec_map[$k_rec]['days'][$dy]['kg'] += $q;
                $rec_map[$k_rec]['days'][$dy]['bb'] += $bb;
                $rec_map[$k_rec]['tot_kg'] += $q;
                $rec_map[$k_rec]['tot_bb'] += $bb;

                $k_sum = "{$sz}|{$gr}";
                if (!isset($sum_map[$k_sum])) $sum_map[$k_sum] = array('size' => $sz, 'grade' => $gr, 'op_kg' => 0, 'rec_kg' => 0, 'iss_kg' => 0);
                $sum_map[$k_sum]['rec_kg'] += $q;
            }
        }

        // 2. RM Issued from indent_store_req_details
        if ($this->db->table_exists('indent_store_req') && $this->db->table_exists('indent_store_req_details')) {
            $irows = $this->db->query("
                SELECT R.entry_date, DAY(R.entry_date) AS dy,
                       COALESCE(NULLIF(P.size,''), NULLIF(P.outer_dia_1,''), P.name, D.new_product_name, 'N/A') AS size_mm,
                       COALESCE(G.name, D.grade, '') AS grade_name,
                       COALESCE(D.issuequnt, D.qunt, 0) AS qty_kg,
                       COALESCE(D.pkg, 0) AS bobbins
                FROM indent_store_req_details D
                INNER JOIN indent_store_req R ON R.indent_store_req_id = D.indent_store_req_id
                LEFT JOIN product P ON P.product_id = D.product_id
                LEFT JOIN product_grade G ON G.id = D.grade
                WHERE R.entry_date BETWEEN ? AND ?
                  AND UPPER(TRIM(COALESCE(P.product_type,''))) = 'RM'
                ORDER BY R.entry_date ASC
            ", array($from, $to))->result_array();

            foreach ($irows as $ir) {
                $sz = trim((string)$ir['size_mm']);
                $gr = trim((string)$ir['grade_name']) ?: (stripos($sz, 'SS') !== false ? 'SS' : 'GI');
                $dy = intval($ir['dy']);
                $q  = floatval($ir['qty_kg']);
                $bb = intval($ir['bobbins']);

                $k_iss = "{$sz}|{$gr}";
                if (!isset($iss_map[$k_iss])) {
                    $iss_map[$k_iss] = array('size' => $sz, 'grade' => $gr, 'days' => array(), 'tot_kg' => 0, 'tot_bb' => 0);
                }
                if (!isset($iss_map[$k_iss]['days'][$dy])) $iss_map[$k_iss]['days'][$dy] = array('kg' => 0, 'bb' => 0);
                $iss_map[$k_iss]['days'][$dy]['kg'] += $q;
                $iss_map[$k_iss]['days'][$dy]['bb'] += $bb;
                $iss_map[$k_iss]['tot_kg'] += $q;
                $iss_map[$k_iss]['tot_bb'] += $bb;

                if (!isset($sum_map[$k_iss])) $sum_map[$k_iss] = array('size' => $sz, 'grade' => $gr, 'op_kg' => 0, 'rec_kg' => 0, 'iss_kg' => 0);
                $sum_map[$k_iss]['iss_kg'] += $q;
            }
        }

        return array(
            'month'    => $month,
            'year'     => $year,
            'days'     => $days,
            'label'    => date('M-Y', strtotime($from)),
            'summary'  => array_values($sum_map),
            'received' => array_values($rec_map),
            'issued'   => array_values($iss_map),
        );
    }

    /* ---------- RM PURCHASE DETAILS REGISTER (MCI-QMS-PUR-01) ---------- */
    public function get_rm_purchase_details($supplier_id = 0, $from = '', $to = '')
    {
        if (!$this->db->table_exists('product_invoice_entry_details')) return array();
        $params = array();
        $where  = " WHERE UPPER(TRIM(COALESCE(P.product_type,''))) = 'RM' ";
        if (intval($supplier_id) > 0) {
            $where .= " AND D.supplier_id = ? ";
            $params[] = intval($supplier_id);
        }
        if ($from !== '') {
            $where .= " AND D.invoice_date >= ? ";
            $params[] = $from;
        }
        if ($to !== '') {
            $where .= " AND D.invoice_date <= ? ";
            $params[] = $to;
        }
        return $this->db->query("
            SELECT D.invoice_date, D.invoice_no, D.supplier_id,
                   COALESCE(S.name, 'Supplier') AS supplier_name,
                   COALESCE(P.name, 'RM Wire') AS product_name,
                   COALESCE(NULLIF(P.size,''), NULLIF(P.outer_dia_1,''), '') AS size_mm,
                   COALESCE(G.name, '') AS grade_name,
                   COALESCE(D.package, 0) AS pkg_cnt,
                   COALESCE(D.net, 0) AS qty_kg,
                   COALESCE(D.price, 0) AS rate_kg,
                   COALESCE(D.amount, 0) AS amount
            FROM product_invoice_entry_details D
            LEFT JOIN supplier S ON S.id = D.supplier_id
            LEFT JOIN product P ON P.product_id = D.product_id
            LEFT JOIN product_grade G ON G.id = D.product_grade_id
            {$where}
            ORDER BY D.invoice_date DESC, D.details_id DESC
            LIMIT 400
        ", $params)->result_array();
    }

    public function get_active_suppliers()
    {
        if (!$this->db->table_exists('supplier')) return array();
        return $this->db->query("SELECT id, name, product_type, approved_no, con_name1, con_mob1, telphone, email, city, status FROM supplier WHERE status = 'Active' ORDER BY name ASC")->result_array();
    }

    public function get_rm_suppliers()
    {
        if (!$this->db->table_exists('supplier')) return array();
        return $this->db->query("SELECT id, name, product_type, approved_no, con_name1, con_mob1, telphone, email, city, status FROM supplier WHERE status = 'Active' AND UPPER(TRIM(COALESCE(product_type,''))) = 'RM' ORDER BY name ASC")->result_array();
    }

    public function get_supplier_eval_data($supplier_id = 0)
    {
        $sid = intval($supplier_id);
        if ($sid <= 0 || !$this->db->table_exists('supplier')) return array();
        $sup = $this->db->get_where('supplier', array('id' => $sid))->row_array();
        if (empty($sup)) return array();

        $po_cnt  = $this->db->table_exists('po_entry') ? intval($this->db->query("SELECT COUNT(*) AS c FROM po_entry WHERE supplier_id = ?", array($sid))->row()->c) : 0;
        $inv_cnt = $this->db->table_exists('product_invoice_entry') ? intval($this->db->query("SELECT COUNT(*) AS c FROM product_invoice_entry WHERE supplier_id = ?", array($sid))->row()->c) : 0;
        $lot_tot = 0; $lot_fail = 0;
        if ($this->db->table_exists('qc_rm_inspection_coils') && $this->db->table_exists('qc_rm_inspection')) {
            $r = $this->db->query("
                SELECT COUNT(*) AS tot,
                       SUM(CASE WHEN UPPER(COALESCE(C.qc_decision,'')) IN ('REJECT','REJECTED','FAIL') THEN 1 ELSE 0 END) AS fail_c
                FROM qc_rm_inspection_coils C
                INNER JOIN qc_rm_inspection Q ON Q.id = C.rm_qc_id
                WHERE Q.supplier_id = ?
            ", array($sid))->row_array();
            $lot_tot  = intval($r['tot'] ?? 0);
            $lot_fail = intval($r['fail_c'] ?? 0);
        }
        $q_marks = ($lot_tot > 0) ? round((($lot_tot - $lot_fail) / $lot_tot) * 40, 1) : 40;
        $d_marks = ($po_cnt > 0) ? min(25, round(($inv_cnt / $po_cnt) * 25, 1)) : ($inv_cnt > 0 ? 25 : 22);
        $p_marks = 13; $r_marks = 9; $doc_marks = 9;
        $total   = round($q_marks + $d_marks + $p_marks + $r_marks + $doc_marks, 1);

        return array(
            'supplier'   => $sup,
            'po_cnt'     => $po_cnt,
            'inv_cnt'    => $inv_cnt,
            'lot_tot'    => $lot_tot,
            'lot_fail'   => $lot_fail,
            'q_marks'    => $q_marks,
            'd_marks'    => $d_marks,
            'p_marks'    => $p_marks,
            'r_marks'    => $r_marks,
            'doc_marks'  => $doc_marks,
            'total'      => $total,
        );
    }

    /* ---------- ROPE FINISH MATERIAL N.C. SHEET (MCI-QMS-NCR-02) ---------- */
    public function get_fg_nc_records()
    {
        if (!$this->db->table_exists('qc_test1') || !$this->db->table_exists('qc_log_test')) return array();
        return $this->db->query("
            SELECT L.entry_date, L.finish_size AS size_mm, L.construction AS cons,
                   L.qc_batch_no AS lot_no, T.coil_weight AS qty_kg,
                   COALESCE(NULLIF(T.nc_reason,''), T.remarks, T.qc_decision) AS defect,
                   CONCAT(COALESCE(L.operator1,''), ' / ', COALESCE(L.shift,'')) AS opr_code,
                   T.qc_decision, T.remarks
            FROM qc_test1 T
            INNER JOIN qc_log_test L ON L.id = T.qc_log_test_id
            WHERE UPPER(COALESCE(T.qc_decision,'')) IN ('FAIL','REJECT','REJECTED','HOLD','DEVIATION')
            ORDER BY L.entry_date DESC, T.id DESC
            LIMIT 100
        ")->result_array();
    }

    /* ---------- PLANNING & DAILY PRODUCTION REPORTS (MCI-PUR-PLN-01, PROD-PLN-01, DPR-01) ---------- */
    public function get_planning_sheet_rows($from = '', $to = '')
    {
        if (!$this->db->table_exists('production_plan')) return array();
        $params = array();
        $where = " WHERE 1=1 ";
        if ($from !== '') { $where .= " AND DATE(P.save_date) >= ? "; $params[] = $from; }
        if ($to !== '')   { $where .= " AND DATE(P.save_date) <= ? "; $params[] = $to; }
        return $this->db->query("
            SELECT P.*, COALESCE(M.name, CONCAT('MC-', P.mc_id)) AS mc_name,
                   COALESCE(C.name, P.customer_name, '') AS cust_name,
                   COALESCE(C.city, '') AS cust_city
            FROM production_plan P
            LEFT JOIN machine_list M ON M.mc_id = P.mc_id
            LEFT JOIN customer C ON C.id = P.customer_id
            {$where}
            ORDER BY P.plan_id DESC
            LIMIT 120
        ", $params)->result_array();
    }

    public function get_daily_prod_rows($from = '', $to = '')
    {
        if (!$this->db->table_exists('production_entry')) return array();
        $params = array();
        $where = " WHERE 1=1 ";
        if ($from !== '') { $where .= " AND E.entry_date >= ? "; $params[] = $from; }
        if ($to !== '')   { $where .= " AND E.entry_date <= ? "; $params[] = $to; }
        return $this->db->query("
            SELECT E.*, COALESCE(M.name, CONCAT('MC-', E.mc_id)) AS mc_name,
                   COALESCE(M.process_stage, '') AS process_stage
            FROM production_entry E
            LEFT JOIN machine_list M ON M.mc_id = E.mc_id
            {$where}
            ORDER BY E.entry_date DESC, E.entry_id DESC
            LIMIT 150
        ", $params)->result_array();
    }

    /* ---------- MACHINE BREAKDOWN COMPLAINT SHEET (MCI-MNT-BD-01) ---------- */
    public function get_breakdown_sheet($from = '', $to = '')
    {
        if (!$this->db->table_exists('maint_problem')) return array();
        $params = array();
        $where = " WHERE 1=1 ";
        if ($from !== '') { $where .= " AND M.entry_date >= ? "; $params[] = $from; }
        if ($to !== '')   { $where .= " AND M.entry_date <= ? "; $params[] = $to; }
        return $this->db->query("
            SELECT M.entry_date,
                   COALESCE(D.name, M.dept, 'Production') AS dept_name,
                   M.mc_no, M.problem, M.action_taken,
                   COALESCE(M.person, M.shift_incharge1, '') AS reported_by,
                   M.break_down_time AS rep_time,
                   M.attend_by, M.comp_time AS ok_time,
                   COALESCE(M.breakdown_total_time_in_min, 0) AS down_min
            FROM maint_problem M
            LEFT JOIN department D ON D.department_id = M.dept
            {$where}
            ORDER BY M.entry_date DESC, M.maint_problem_id DESC
            LIMIT 150
        ", $params)->result_array();
    }

    /* ---------- FINISH ROPE / CORE / STRAND TESTING SHEET (MCI-QMS-QCF-02) ---------- */
    public function get_fg_testing_sheet($from = '', $to = '')
    {
        if (!$this->db->table_exists('qc_test1') || !$this->db->table_exists('qc_log_test')) return array();
        $params = array();
        $where = " WHERE 1=1 ";
        if ($from !== '') { $where .= " AND L.entry_date >= ? "; $params[] = $from; }
        if ($to !== '')   { $where .= " AND L.entry_date <= ? "; $params[] = $to; }
        return $this->db->query("
            SELECT L.entry_date, COALESCE(NULLIF(L.shift,''), 'A') AS shift,
                   T.coil_no AS sample_no, L.qc_batch_no AS lot_no,
                   COALESCE(NULLIF(T.finish_size,0), L.finish_size, 0) AS size_mm,
                   COALESCE(NULLIF(L.construction,''), S.construction, '') AS cons,
                   COALESCE(T.lay_length, 0) AS lay_len,
                   COALESCE(T.breaking_load, 0) AS bl_kg,
                   COALESCE(S.wire_count, '') AS no_wires,
                   COALESCE(T.surface_check, '') AS surface_chk,
                   COALESCE(S.item_category, 'Finish') AS use_for,
                   COALESCE(L.inspector_name, '') AS qa_sig,
                   COALESCE(T.qc_decision, '') AS qc_decision
            FROM qc_test1 T
            INNER JOIN qc_log_test L ON L.id = T.qc_log_test_id
            LEFT JOIN qc_spec1 S ON S.id = L.spec_id
            {$where}
            ORDER BY L.entry_date DESC, T.id DESC
            LIMIT 150
        ", $params)->result_array();
    }

    public function get_rope_defect_spools($from = '', $to = '')
    {
        if (!$this->db->table_exists('qc_test1') || !$this->db->table_exists('qc_log_test')) return array();
        $params = array();
        $where = " WHERE (UPPER(TRIM(COALESCE(T.qc_decision,''))) IN ('FAIL','FAILED','REJECT','REJECTED','DEVIATION','HOLD')
                          OR UPPER(TRIM(COALESCE(T.internal_status,''))) IN ('FAIL','FAILED','REJECT','REJECTED')
                          OR TRIM(COALESCE(T.nc_reason,'')) <> '') ";
        if ($from !== '') { $where .= " AND L.entry_date >= ? "; $params[] = $from; }
        if ($to !== '')   { $where .= " AND L.entry_date <= ? "; $params[] = $to; }
        $g_join = $this->db->table_exists('product_grade') ? "LEFT JOIN product_grade G ON G.id = L.product_grade" : "";
        $g_sel  = $this->db->table_exists('product_grade') ? "COALESCE(G.name, '')" : "''";
        $m_join = $this->db->table_exists('machine_list') ? "LEFT JOIN machine_list M ON M.mc_id = L.mc_no" : "";
        $m_sel  = $this->db->table_exists('machine_list') ? "COALESCE(M.name, '')" : "''";
        return $this->db->query("
            SELECT T.id, L.entry_date, L.shift, L.qc_batch_no,
                   {$g_sel} AS grade_name,
                   {$m_sel} AS mc_name,
                   COALESCE(NULLIF(T.finish_size,0), L.finish_size, 0) AS size_mm,
                   COALESCE(NULLIF(L.construction,''), S.construction, '') AS construction,
                   COALESCE(T.lay_length, 0) AS lay_length,
                   COALESCE(T.coil_no, '') AS coil_no,
                   COALESCE(T.coil_weight, 0) AS coil_weight,
                   COALESCE(T.surface_check, '') AS surface_check,
                   COALESCE(T.nc_reason, '') AS nc_reason,
                   COALESCE(T.remarks, '') AS remarks,
                   COALESCE(T.qc_decision, '') AS qc_decision,
                   COALESCE(L.inspector_name, '') AS inspector_name,
                   COALESCE(T.save_by, '') AS save_by
            FROM qc_test1 T
            INNER JOIN qc_log_test L ON L.id = T.qc_log_test_id
            LEFT JOIN qc_spec1 S ON S.id = L.spec_id
            {$g_join}
            {$m_join}
            {$where}
            ORDER BY L.entry_date DESC, T.id DESC
            LIMIT 150
        ", $params)->result_array();
    }

    /* ---------- 5 RM / QC / STORE ISO REPORTS (MCI-QMS-RMS-01/02, NCR-01, QCF-01, STR-03) ---------- */
    public function get_rm_chem_specs()
    {
        if (!$this->db->table_exists('qc_spec1')) return array('SS' => array(), 'GI' => array());
        $ss = $this->db->query("SELECT * FROM qc_spec1 WHERE product_type IN ('RM','Raw Material') AND material_type='SS' AND status='Active' ORDER BY id ASC LIMIT 1")->row_array();
        $gi = $this->db->query("SELECT * FROM qc_spec1 WHERE product_type IN ('RM','Raw Material') AND material_type='GI' AND status='Active' ORDER BY id ASC LIMIT 1")->row_array();
        return array('SS' => $ss ?: array(), 'GI' => $gi ?: array());
    }

    public function get_rm_phys_specs()
    {
        if (!$this->db->table_exists('qc_spec1')) return array();
        $rows = $this->db->query("
            SELECT size, material_type, min_tole, bl_min_kgf, bl_max_kgf, uts_min, uts_max, zinc_coating_min
            FROM qc_spec1
            WHERE product_type IN ('RM','Raw Material') AND status='Active'
            ORDER BY size ASC, material_type ASC
        ")->result_array();
        $map = array();
        foreach ($rows as $r) {
            $k = number_format(floatval($r['size']), 3, '.', '');
            if (!isset($map[$k])) {
                $map[$k] = array('size' => $k, 'tol' => floatval($r['min_tole']), 'SS' => array(), 'GI' => array());
            }
            $mt = strtoupper(trim((string)$r['material_type']));
            $map[$k][$mt] = $r;
        }
        ksort($map);
        return array_values($map);
    }

    public function get_rm_nc_records()
    {
        if (!$this->db->table_exists('qc_rm_inspection_coils') || !$this->db->table_exists('qc_rm_inspection')) return array();
        return $this->db->query("
            SELECT C.id AS coil_id, Q.id AS rm_qc_id, Q.rm_qc_no,
                   Q.inspection_date AS entry_date, Q.invoice_no, Q.invoice_date,
                   COALESCE(S.name, 'Supplier') AS supplier_name,
                   COALESCE(P.name, CONCAT(COALESCE(Q.material_type,''), ' ', COALESCE(Q.nominal_dia,''))) AS product_name,
                   C.coil_no, C.coil_weight, C.obs_dia, C.uts_kgf_mm2 AS obs_uts, C.zinc_coating AS obs_zinc,
                   C.qc_decision, C.return_status, C.return_challan_no,
                   Q.chem_status, Q.overall_status, Q.inspector_name,
                   COALESCE(NULLIF(C.reject_reason,''), NULLIF(C.deviation_note,''), NULLIF(C.remarks,''), NULLIF(Q.remarks,''),
                            CASE WHEN UPPER(COALESCE(C.qc_decision,'')) = 'DEVIATION' THEN 'Accepted Under Deviation'
                                 WHEN UPPER(COALESCE(Q.chem_status,'')) IN ('DEVIATION','FAIL') THEN CONCAT('TC Chemical ', Q.chem_status)
                                 ELSE C.qc_decision END) AS remarks
            FROM qc_rm_inspection_coils C
            INNER JOIN qc_rm_inspection Q ON Q.id = C.rm_qc_id
            LEFT JOIN supplier S ON S.id = Q.supplier_id
            LEFT JOIN product P ON P.product_id = Q.product_id
            WHERE Q.status = 'Active'
              AND (UPPER(COALESCE(C.qc_decision,'')) IN ('REJECT','REJECTED','FAIL','HOLD','DEVIATION')
                   OR UPPER(COALESCE(Q.chem_status,'')) IN ('FAIL','DEVIATION'))
            ORDER BY Q.inspection_date DESC, C.id DESC
            LIMIT 100
        ")->result_array();
    }

    public function get_rm_test_records($qc_id = 0)
    {
        if (!$this->db->table_exists('qc_rm_inspection')) return array('list' => array(), 'hdr' => array(), 'coils' => array());
        $list = $this->db->query("
            SELECT Q.id, Q.rm_qc_no AS qc_batch_no, Q.inspection_date AS entry_date, Q.invoice_no,
                   COALESCE(S.name,'Supplier') AS supplier_name
            FROM qc_rm_inspection Q
            LEFT JOIN supplier S ON S.id = Q.supplier_id
            ORDER BY Q.id DESC LIMIT 60
        ")->result_array();
        $hdr = array(); $coils = array();
        $tid = intval($qc_id);
        if ($tid > 0) {
            $hdr = $this->db->query("
                SELECT Q.*, Q.rm_qc_no AS qc_batch_no, Q.inspection_date AS entry_date,
                       Q.invoiced_qty AS total_wt,
                       COALESCE(S.name,'Supplier') AS supplier_name,
                       COALESCE(G.name, Q.material_type, '') AS grade_name
                FROM qc_rm_inspection Q
                LEFT JOIN supplier S ON S.id = Q.supplier_id
                LEFT JOIN product_grade G ON G.id = Q.grade_id
                WHERE Q.id = ? LIMIT 1
            ", array($tid))->row_array() ?: array();
            if ($this->db->table_exists('qc_rm_inspection_coils')) {
                $coils = $this->db->query("
                    SELECT coil_no, obs_dia, breaking_load_kgf AS obs_bl,
                           uts_kgf_mm2 AS obs_uts, zinc_coating AS obs_zinc
                    FROM qc_rm_inspection_coils
                    WHERE rm_qc_id = ?
                    ORDER BY id ASC
                ", array($tid))->result_array();
            }
        }
        return array('list' => $list, 'hdr' => $hdr, 'coils' => $coils);
    }

    public function get_wire_receipt_records($from = '', $to = '', $supplier_id = 0)
    {
        if (!$this->db->table_exists('product_invoice_entry_details')) return array();
        $params = array();
        $where = " WHERE UPPER(TRIM(COALESCE(P.product_type,''))) = 'RM' ";
        if ($from !== '') { $where .= " AND D.invoice_date >= ? "; $params[] = $from; }
        if ($to !== '')   { $where .= " AND D.invoice_date <= ? "; $params[] = $to; }
        if (intval($supplier_id) > 0) { $where .= " AND D.supplier_id = ? "; $params[] = intval($supplier_id); }
        return $this->db->query("
            SELECT D.invoice_date, D.invoice_no, D.lotno AS lot_no, D.supplier_id,
                   COALESCE(S.name, 'Supplier') AS supplier_name,
                   COALESCE(NULLIF(P.size,''), NULLIF(P.outer_dia_1,''), P.name, 'RM Wire') AS size_mm,
                   COALESCE(G.name, '') AS grade_name,
                   COALESCE(D.package, 0) AS coils,
                   COALESCE(D.net, 0) AS gross_wt,
                   COALESCE(D.net, 0) AS net_wt,
                   '' AS remarks
            FROM product_invoice_entry_details D
            LEFT JOIN supplier S ON S.id = D.supplier_id
            LEFT JOIN product P ON P.product_id = D.product_id
            LEFT JOIN product_grade G ON G.id = D.product_grade_id
            {$where}
            ORDER BY D.invoice_date DESC, D.details_id DESC
            LIMIT 200
        ", $params)->result_array();
    }

    /**
     * Month Wise & Daily Wise RM Requirement Plan (MCI-PROD-RMR-01)
     * Combines live BOM (product_design + product_design_items), Production Plan (production_plan),
     * Actual Production (production_entry), Store/RM Stock (product_stock + stock), and Machines (machine_list).
     */
    public function get_daily_rm_requirement($month = '', $status_mode = 'active', $plan_id = 0)
    {
        $res = array(
            'plans'          => array(),
            'plan_options'   => array(),
            'size_summary'   => array(),
            'recent_prod'    => array(),
            'machines'       => array(),
            'totals'         => array(
                'plan_count'     => 0,
                'order_mtr'      => 0,
                'produced_mtr'   => 0,
                'pending_mtr'    => 0,
                'total_req_kg'   => 0,
                'rem_req_kg'     => 0,
                'per_day_kg'     => 0,
                'week_req_kg'    => 0,
                'stock_kg'       => 0,
                'balance_kg'     => 0,
                'total_spools'   => 0,
                'bobbins_order'  => 0,
                'bobbins_pend'   => 0,
            ),
        );

        if (!$this->db->table_exists('production_plan')) {
            return $res;
        }

        // 1. Load Machine Map
        $mc_map = array();
        if ($this->db->table_exists('machine_list')) {
            $mcs = $this->db->order_by('order_list', 'ASC')->order_by('mc_id', 'ASC')->get('machine_list')->result_array();
            $res['machines'] = $mcs;
            foreach ($mcs as $m) {
                $mc_map[intval($m['mc_id'])] = $m;
            }
        }

        // 2. Load All Active BOM Designs + Layers
        $boms = array();
        $bom_items_by_design = array();
        if ($this->db->table_exists('product_design')) {
            $d_rows = $this->db->order_by('id', 'ASC')->get('product_design')->result_array();
            foreach ($d_rows as $dr) {
                $boms[intval($dr['id'])] = $dr;
            }
            if ($this->db->table_exists('product_design_items')) {
                $i_rows = $this->db->order_by('design_id', 'ASC')->order_by('layer_order', 'ASC')->get('product_design_items')->result_array();
                foreach ($i_rows as $ir) {
                    $did = intval($ir['design_id']);
                    if (!isset($bom_items_by_design[$did])) $bom_items_by_design[$did] = array();
                    $bom_items_by_design[$did][] = $ir;
                }
            }
        }

        // 3. Load Live RM Store Stock (product_stock + product) & RM WIP (stock)
        $rm_stock_map = array(); // key: "GI|0.30"
        $rm_wip_map   = array();
        $norm_dia = function($val) {
            $v = trim((string)$val);
            if ($v === '') return '';
            if (preg_match('/(\d+(?:\.\d+)?)/', $v, $m)) {
                return number_format(floatval($m[1]), 2, '.', '');
            }
            return '';
        };
        $norm_mat = function($val) {
            $u = strtoupper(trim((string)$val));
            if (strpos($u, 'SS') !== false || strpos($u, '304') !== false || strpos($u, '316') !== false) return 'SS';
            if (strpos($u, 'BLK') !== false || strpos($u, 'BLACK') !== false) return 'BLK';
            return 'GI';
        };

        if ($this->db->table_exists('product_stock') && $this->db->table_exists('product')) {
            $s_rows = $this->db->query("
                SELECT ps.product_id, ps.recive_stock_level AS qty_kg, ps.pkg, ps.lotno,
                       p.name AS prod_name, p.size AS prod_size, p.product_type
                FROM product_stock ps
                INNER JOIN product p ON p.product_id = ps.product_id
                WHERE UPPER(TRIM(COALESCE(p.product_type, ''))) IN ('RM', 'RAW MATERIAL')
            ")->result_array();
            foreach ($s_rows as $sr) {
                $d_key = $norm_dia($sr['prod_size'] !== '' ? $sr['prod_size'] : $sr['prod_name']);
                $m_key = $norm_mat($sr['prod_name']);
                if ($d_key === '') continue;
                $k = $m_key . '|' . $d_key;
                if (!isset($rm_stock_map[$k])) {
                    $rm_stock_map[$k] = array('mat' => $m_key, 'dia' => $d_key, 'store_kg' => 0.0, 'wip_kg' => 0.0, 'label' => $sr['prod_name']);
                }
                $rm_stock_map[$k]['store_kg'] += floatval($sr['qty_kg']);
            }
        }

        if ($this->db->table_exists('stock')) {
            $w_rows = $this->db->query("
                SELECT s.stock_dept, s.spec_label, s.size, s.dia, s.weight,
                       COALESCE(p.product_type, '') AS product_type, COALESCE(p.name, '') AS prod_name
                FROM stock s
                LEFT JOIN product p ON p.product_id = s.product_id
                WHERE UPPER(TRIM(COALESCE(s.stock_dept, ''))) = 'WIP'
                  AND (UPPER(TRIM(COALESCE(p.product_type, ''))) IN ('RM', 'RAW MATERIAL') OR s.spec_label LIKE '%Wire%' OR s.spec_label LIKE 'GI %' OR s.spec_label LIKE 'SS %')
            ")->result_array();
            foreach ($w_rows as $wr) {
                $wt = floatval($wr['weight']);
                if ($wt <= 0) continue;
                $d_key = $norm_dia($wr['size'] !== '' ? $wr['size'] : ($wr['dia'] !== '' ? $wr['dia'] : $wr['spec_label']));
                $m_key = $norm_mat($wr['spec_label'] . ' ' . $wr['prod_name']);
                if ($d_key === '') continue;
                $k = $m_key . '|' . $d_key;
                if (!isset($rm_stock_map[$k])) {
                    $rm_stock_map[$k] = array('mat' => $m_key, 'dia' => $d_key, 'store_kg' => 0.0, 'wip_kg' => 0.0, 'label' => $wr['spec_label'] ?: ($m_key . ' ' . $d_key));
                }
                $rm_stock_map[$k]['wip_kg'] += $wt;
            }
        }

        // 4. Load Actual Production grouped by plan_id & recent 12 entries
        $prod_by_plan = array();
        if ($this->db->table_exists('production_entry')) {
            $pp = $this->db->query("
                SELECT plan_id, SUM(COALESCE(total_qty,0)) AS prod_kg,
                       SUM(COALESCE(qty_in_meter,0)) AS prod_mtr,
                       SUM(COALESCE(scrap_qty,0)) AS scrap_kg
                FROM production_entry
                WHERE plan_id > 0
                GROUP BY plan_id
            ")->result_array();
            foreach ($pp as $p) {
                $prod_by_plan[intval($p['plan_id'])] = $p;
            }

            $res['recent_prod'] = $this->db->query("
                SELECT pe.entry_id, pe.plan_id, pe.entry_date, pe.shift, pe.mc_id,
                       COALESCE(ml.name, CONCAT('M/C #', pe.mc_id)) AS mc_name,
                       pe.size, pe.construction, pe.material_grade, pe.spec_label,
                       pe.total_qty, pe.qty_in_meter, pe.scrap_qty, pe.input_wire_dia
                FROM production_entry pe
                LEFT JOIN machine_list ml ON ml.mc_id = pe.mc_id
                ORDER BY pe.entry_date DESC, pe.entry_id DESC
                LIMIT 15
            ")->result_array();
        }

        // 5. Fetch Plan Options (for filter dropdown)
        $all_plans = $this->db->order_by('plan_id', 'DESC')->get('production_plan')->result_array();
        $res['plan_options'] = $all_plans;

        // Filter Plans
        $filtered_plans = array();
        foreach ($all_plans as $pl) {
            $pid = intval($pl['plan_id']);
            if ($plan_id > 0 && $pid !== $plan_id) continue;
            $st_low = strtolower(trim((string)($pl['status'] ?? '')));
            if ($status_mode === 'active' && in_array($st_low, array('completed', 'closed', 'cancelled', 'cancel'), true)) {
                continue;
            }
            if ($month !== '' && strtolower($month) !== 'all') {
                $dt_ref = (string)(!empty($pl['start_date_time']) ? $pl['start_date_time'] : ($pl['due_date'] ?? ''));
                if ($dt_ref !== '' && substr($dt_ref, 0, 7) !== $month) {
                    continue;
                }
            }
            $filtered_plans[] = $pl;
        }

        // Helper: find matching BOM for a plan
        $find_bom = function($pl) use ($boms, $bom_items_by_design, $norm_dia, $norm_mat) {
            $did = intval($pl['design_id'] ?? 0);
            if ($did > 0 && isset($boms[$did]) && !empty($bom_items_by_design[$did])) {
                return array('design' => $boms[$did], 'items' => $bom_items_by_design[$did], 'matched_by' => 'design_id');
            }
            $p_dia = $norm_dia($pl['size'] ?? '');
            $p_con = strtolower(preg_replace('/\s+/', '', (string)($pl['construction'] ?? '')));
            $p_mat = $norm_mat($pl['material_grade'] ?? '');
            foreach ($boms as $id => $dr) {
                if (empty($bom_items_by_design[$id])) continue;
                $b_dia = $norm_dia($dr['nominal_dia_mm'] ?? '');
                $b_con = strtolower(preg_replace('/\s+/', '', (string)($dr['construction'] ?? '')));
                $b_mat = $norm_mat($dr['material_type'] ?? '');
                if ($p_dia !== '' && $b_dia === $p_dia && $b_con === $p_con && $b_mat === $p_mat) {
                    return array('design' => $dr, 'items' => $bom_items_by_design[$id], 'matched_by' => 'spec');
                }
            }
            return array('design' => null, 'items' => array(), 'matched_by' => 'fallback');
        };

        // 6. Build Plan-Wise & Layer-Wise RM Calculation Matrix
        $size_agg = array();
        foreach ($filtered_plans as $pl) {
            $pid = intval($pl['plan_id']);
            $actual = $prod_by_plan[$pid] ?? array('prod_kg' => 0, 'prod_mtr' => 0, 'scrap_kg' => 0);
            $prod_mtr = max(floatval($pl['produced_mtrs'] ?? 0), floatval($actual['prod_mtr'] ?? 0));
            $prod_kg  = max(floatval($pl['produced_qty'] ?? 0), floatval($actual['prod_kg'] ?? 0));
            $order_mtr = floatval($pl['target_mtrs'] ?? 0);
            $wt_mt_gm  = floatval($pl['wt_mt'] ?? 0); // g/mtr in production_plan
            if ($order_mtr <= 0 && floatval($pl['target_qty'] ?? 0) > 0 && $wt_mt_gm > 0) {
                $order_mtr = (floatval($pl['target_qty']) * 1000.0) / $wt_mt_gm;
            }
            $pend_mtr = max(0, $order_mtr - $prod_mtr);

            $bom_match = $find_bom($pl);
            $design = $bom_match['design'];
            $bom_items = $bom_match['items'];
            $scrap_pct = ($design && floatval($design['scrap_allowance_pct']) > 0) ? floatval($design['scrap_allowance_pct']) : 3.0;
            if ($wt_mt_gm <= 0 && $design && floatval($design['calc_wt_per_mtr_gm']) > 0) {
                $wt_mt_gm = floatval($design['calc_wt_per_mtr_gm']);
            }
            $finish_wt_kg_mtr = $wt_mt_gm / 1000.0;

            // Machine info (from mc_id or mc_start_times JSON)
            $mc_names = array();
            $mc_types = array();
            $mc_ids_used = array();
            $mc_id_int = intval($pl['mc_id'] ?? 0);
            if ($mc_id_int > 0 && isset($mc_map[$mc_id_int])) {
                $mc_ids_used[] = $mc_id_int;
            } elseif (!empty($pl['mc_start_times'])) {
                $mst = json_decode((string)$pl['mc_start_times'], true);
                if (is_array($mst)) {
                    foreach (array_keys($mst) as $mk) {
                        if (isset($mc_map[intval($mk)])) $mc_ids_used[] = intval($mk);
                    }
                }
            }
            foreach ($mc_ids_used as $mid) {
                $mc_names[] = $mc_map[$mid]['name'];
                $mc_types[] = ($mc_map[$mid]['no_of_bobbins'] > 0 ? $mc_map[$mid]['no_of_bobbins'] . '-Spools ' : '') . $mc_map[$mid]['type'];
            }
            $mc_count = max(1, count($mc_ids_used));
            $mc_label = !empty($mc_names) ? implode(', ', $mc_names) : ($design['recommended_machine_type'] ?? 'Tubular Strander');
            $mc_type_label = !empty($mc_types) ? implode(' / ', array_unique($mc_types)) : ($design['recommended_machine_type'] ?? 'Strander');

            // Production speed & 12hr/24hr estimate
            $line_speed = floatval($pl['line_speed'] ?? 0);
            if ($line_speed <= 0) $line_speed = floatval($pl['target_speed'] ?? 0);
            $pitch = floatval($pl['pitch'] ?? 0);
            $mc_rpm = floatval($pl['mc_speed'] ?? 0);
            if ($line_speed <= 0 && $mc_rpm > 0 && $pitch > 0) {
                $line_speed = ($mc_rpm * $pitch) / 1000.0;
            }
            if ($line_speed <= 0) $line_speed = 12.0; // standard safe fallback m/min

            $shift_hrs = floatval($pl['shift_hours'] ?? 11.5);
            if ($shift_hrs <= 0) $shift_hrs = 11.5;
            $shifts_per_day = (strtolower(trim((string)($pl['plan_shift'] ?? 'Both'))) === 'both') ? 2 : 1;
            $est_12hr = round($line_speed * 60 * $shift_hrs, 0);
            $est_24hr = round($est_12hr * $shifts_per_day * $mc_count, 0);

            // Days to complete based on due_date or capacity
            $days_by_cap = ($est_24hr > 0 && $pend_mtr > 0) ? round($pend_mtr / $est_24hr, 1) : 0;
            $days_by_due = 0;
            if (!empty($pl['due_date']) && $pl['due_date'] !== '0000-00-00') {
                $diff_sec = strtotime($pl['due_date']) - strtotime(date('Y-m-d'));
                $days_by_due = max(1, (int)ceil($diff_sec / 86400));
            }
            $eff_days = ($days_by_cap > 0) ? $days_by_cap : ($days_by_due > 0 ? $days_by_due : 1);
            $daily_mtr_plan = ($eff_days > 0 && $pend_mtr > 0) ? min($pend_mtr, $pend_mtr / $eff_days) : 0;
            if ($est_24hr > 0 && $pend_mtr > 0) {
                $daily_mtr_plan = min($pend_mtr, $est_24hr);
            }

            // Bobbin / Reel estimate (standard 1000m per reel, 2000m for <=1.5mm)
            $mtr_per_reel = (floatval($pl['size'] ?? 0) <= 1.50 && floatval($pl['size'] ?? 0) > 0) ? 2000 : 1000;
            $bob_order = ($order_mtr > 0) ? ceil($order_mtr / $mtr_per_reel) : 0;
            $bob_pend  = ($pend_mtr > 0) ? ceil($pend_mtr / $mtr_per_reel) : 0;

            $plan_mat = $norm_mat($pl['material_grade'] ?? ($design['material_type'] ?? 'GI'));
            $layers = array();
            $plan_total_req_kg = 0;
            $plan_rem_req_kg   = 0;
            $plan_daily_kg     = 0;
            $plan_spools       = 0;

            if (!empty($bom_items)) {
                $factor = 1.0 + ($scrap_pct / 100.0);
                foreach ($bom_items as $bi) {
                    $w_dia = number_format(floatval($bi['wire_dia_mm']), 2, '.', '');
                    $w_qty = intval($bi['wire_qty']);
                    $line_wt_gm = floatval($bi['line_wt_per_mtr_gm']); // g/mtr
                    $line_wt_kg_mtr = $line_wt_gm / 1000.0;
                    $tot_kg = round($order_mtr * $line_wt_kg_mtr * $factor, 2);
                    $con_kg = round($prod_mtr * $line_wt_kg_mtr * $factor, 2);
                    $rem_kg = round($pend_mtr * $line_wt_kg_mtr * $factor, 2);
                    $day_kg = round($daily_mtr_plan * $line_wt_kg_mtr * $factor, 2);
                    $wk_kg  = round($day_kg * 7, 2);

                    $layers[] = array(
                        'role'        => $bi['layer_role'] ?: 'Layer',
                        'wire_dia'    => $w_dia,
                        'wire_qty'    => $w_qty,
                        'lay_factor'  => floatval($bi['lay_factor'] ?: 1),
                        'wt_gm_mtr'   => $line_wt_gm,
                        'total_kg'    => $tot_kg,
                        'consumed_kg' => $con_kg,
                        'rem_kg'      => $rem_kg,
                        'per_day_kg'  => $day_kg,
                        'week_kg'     => $wk_kg,
                        'mat'         => $plan_mat,
                        'label'       => $bi['component_label'] ?: ($plan_mat . ' ' . $w_dia . ' mm'),
                    );

                    $plan_total_req_kg += $tot_kg;
                    $plan_rem_req_kg   += $rem_kg;
                    $plan_daily_kg     += $day_kg;
                    $plan_spools       += $w_qty;

                    $sk = $plan_mat . '|' . $w_dia;
                    if (!isset($size_agg[$sk])) {
                        $size_agg[$sk] = array(
                            'mat'         => $plan_mat,
                            'dia'         => $w_dia,
                            'label'       => $plan_mat . ' ' . $w_dia . ' mm',
                            'base_sizes'  => array(),
                            'total_kg'    => 0,
                            'consumed_kg' => 0,
                            'rem_kg'      => 0,
                            'per_day_kg'  => 0,
                            'week_kg'     => 0,
                            'spools'      => 0,
                            'store_kg'    => isset($rm_stock_map[$sk]) ? $rm_stock_map[$sk]['store_kg'] : 0,
                            'wip_kg'      => isset($rm_stock_map[$sk]) ? $rm_stock_map[$sk]['wip_kg'] : 0,
                        );
                    }
                    $size_agg[$sk]['total_kg']    += $tot_kg;
                    $size_agg[$sk]['consumed_kg'] += $con_kg;
                    $size_agg[$sk]['rem_kg']      += $rem_kg;
                    $size_agg[$sk]['per_day_kg']  += $day_kg;
                    $size_agg[$sk]['week_kg']     += $wk_kg;
                    $size_agg[$sk]['spools']      += $w_qty;
                    $bs = trim((string)($pl['size'] ?? ''));
                    if ($bs !== '' && !in_array($bs, $size_agg[$sk]['base_sizes'], true)) {
                        $size_agg[$sk]['base_sizes'][] = $bs;
                    }
                }
            } else {
                // Fallback directly from production_plan input_wire_dia + wire_count + wt_mt
                $w_dia = $norm_dia($pl['input_wire_dia'] ?? '') ?: '0.30';
                $w_qty = max(1, intval($pl['wire_count'] ?? 1));
                $factor = 1.0 + ($scrap_pct / 100.0);
                $tot_kg = round($order_mtr * $finish_wt_kg_mtr * $factor, 2);
                $con_kg = round($prod_mtr * $finish_wt_kg_mtr * $factor, 2);
                $rem_kg = round($pend_mtr * $finish_wt_kg_mtr * $factor, 2);
                $day_kg = round($daily_mtr_plan * $finish_wt_kg_mtr * $factor, 2);
                $wk_kg  = round($day_kg * 7, 2);

                $layers[] = array(
                    'role'        => 'Single / Plan Spec',
                    'wire_dia'    => $w_dia,
                    'wire_qty'    => $w_qty,
                    'lay_factor'  => 1.0,
                    'wt_gm_mtr'   => $wt_mt_gm,
                    'total_kg'    => $tot_kg,
                    'consumed_kg' => $con_kg,
                    'rem_kg'      => $rem_kg,
                    'per_day_kg'  => $day_kg,
                    'week_kg'     => $wk_kg,
                    'mat'         => $plan_mat,
                    'label'       => ($pl['input_wire_dia'] ?: ($plan_mat . ' ' . $w_dia . ' mm')) . ' (Plan Wt)',
                );

                $plan_total_req_kg = $tot_kg;
                $plan_rem_req_kg   = $rem_kg;
                $plan_daily_kg     = $day_kg;
                $plan_spools       = $w_qty;

                $sk = $plan_mat . '|' . $w_dia;
                if (!isset($size_agg[$sk])) {
                    $size_agg[$sk] = array(
                        'mat'         => $plan_mat,
                        'dia'         => $w_dia,
                        'label'       => $plan_mat . ' ' . $w_dia . ' mm',
                        'base_sizes'  => array(),
                        'total_kg'    => 0,
                        'consumed_kg' => 0,
                        'rem_kg'      => 0,
                        'per_day_kg'  => 0,
                        'week_kg'     => 0,
                        'spools'      => 0,
                        'store_kg'    => isset($rm_stock_map[$sk]) ? $rm_stock_map[$sk]['store_kg'] : 0,
                        'wip_kg'      => isset($rm_stock_map[$sk]) ? $rm_stock_map[$sk]['wip_kg'] : 0,
                    );
                }
                $size_agg[$sk]['total_kg']    += $tot_kg;
                $size_agg[$sk]['consumed_kg'] += $con_kg;
                $size_agg[$sk]['rem_kg']      += $rem_kg;
                $size_agg[$sk]['per_day_kg']  += $day_kg;
                $size_agg[$sk]['week_kg']     += $wk_kg;
                $size_agg[$sk]['spools']      += $w_qty;
                $bs = trim((string)($pl['size'] ?? ''));
                if ($bs !== '' && !in_array($bs, $size_agg[$sk]['base_sizes'], true)) {
                    $size_agg[$sk]['base_sizes'][] = $bs;
                }
            }

            $res['plans'][] = array(
                'plan_id'        => $pid,
                'plan_code'      => $pl['plan_code'] ?: ('RP-' . $pid),
                'order_ref'      => $pl['order_ref'] ?: '-',
                'spec_label'     => $pl['spec_label'] ?: ($pl['size'] . ' mm ' . $pl['construction'] . ' ' . $pl['material_grade']),
                'size'           => $pl['size'],
                'construction'   => $pl['construction'],
                'material_grade' => $pl['material_grade'],
                'mat'            => $plan_mat,
                'status'         => $pl['status'],
                'priority'       => $pl['priority'],
                'due_date'       => $pl['due_date'],
                'bom_source'     => $bom_match['matched_by'],
                'bom_code'       => $design ? $design['design_code'] : '',
                'scrap_pct'      => $scrap_pct,
                'order_mtr'      => round($order_mtr, 0),
                'produced_mtr'   => round($prod_mtr, 0),
                'produced_kg'    => round($prod_kg, 2),
                'pending_mtr'    => round($pend_mtr, 0),
                'wt_gm_mtr'      => $wt_mt_gm,
                'mc_label'       => $mc_label,
                'mc_type'        => $mc_type_label,
                'mc_count'       => $mc_count,
                'pitch'          => $pitch,
                'mc_rpm'         => $mc_rpm,
                'line_speed'     => round($line_speed, 2),
                'est_12hr'       => $est_12hr,
                'est_24hr'       => $est_24hr,
                'days_complete'  => $eff_days,
                'total_req_kg'   => round($plan_total_req_kg, 2),
                'rem_req_kg'     => round($plan_rem_req_kg, 2),
                'per_day_kg'     => round($plan_daily_kg, 2),
                'week_req_kg'    => round($plan_daily_kg * 7, 2),
                'total_spools'   => $plan_spools,
                'bob_order'      => $bob_order,
                'bob_pend'       => $bob_pend,
                'layers'         => $layers,
            );

            $res['totals']['plan_count']++;
            $res['totals']['order_mtr']     += $order_mtr;
            $res['totals']['produced_mtr']  += $prod_mtr;
            $res['totals']['pending_mtr']   += $pend_mtr;
            $res['totals']['total_req_kg']  += $plan_total_req_kg;
            $res['totals']['rem_req_kg']    += $plan_rem_req_kg;
            $res['totals']['per_day_kg']    += $plan_daily_kg;
            $res['totals']['week_req_kg']   += ($plan_daily_kg * 7);
            $res['totals']['total_spools']  += $plan_spools;
            $res['totals']['bobbins_order'] += $bob_order;
            $res['totals']['bobbins_pend']  += $bob_pend;
        }

        // Also include RM sizes that are in Store Stock even if not in any active plan
        foreach ($rm_stock_map as $sk => $sm) {
            if (!isset($size_agg[$sk])) {
                $size_agg[$sk] = array(
                    'mat'         => $sm['mat'],
                    'dia'         => $sm['dia'],
                    'label'       => $sm['label'] ?: ($sm['mat'] . ' ' . $sm['dia'] . ' mm'),
                    'base_sizes'  => array('— (Stock Only)'),
                    'total_kg'    => 0,
                    'consumed_kg' => 0,
                    'rem_kg'      => 0,
                    'per_day_kg'  => 0,
                    'week_kg'     => 0,
                    'spools'      => 0,
                    'store_kg'    => $sm['store_kg'],
                    'wip_kg'      => $sm['wip_kg'],
                );
            }
        }

        ksort($size_agg);
        $total_avail_stock = 0;
        $total_balance = 0;
        foreach ($size_agg as $row) {
            $avail = floatval($row['store_kg']) + floatval($row['wip_kg']);
            $bal   = $avail - floatval($row['rem_kg']);
            $days_stock = ($row['per_day_kg'] > 0) ? round($avail / $row['per_day_kg'], 1) : ($avail > 0 ? 999 : 0);
            $row['avail_kg']   = round($avail, 2);
            $row['balance_kg'] = round($bal, 2);
            $row['days_stock'] = $days_stock;
            $row['base_size_str'] = implode(', ', $row['base_sizes']);
            $res['size_summary'][] = $row;
            $total_avail_stock += $avail;
            $total_balance     += $bal;
        }

        $res['totals']['stock_kg']   = round($total_avail_stock, 2);
        $res['totals']['balance_kg'] = round($total_balance, 2);

        return $res;
    }
}
