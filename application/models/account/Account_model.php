<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Account_model extends CI_Model {

    public function __construct() {
        parent::__construct();
    }

    // ---------------------------------------------------- Groups
    public function get_groups() {
        $sql = "
            SELECT G.*, P.name as parent_name 
            FROM acc_groups G 
            LEFT JOIN acc_groups P ON G.parent_id = P.id 
            ORDER BY G.id ASC
        ";
        return $this->db->query($sql)->result_array();
    }

    public function add_group($data) {
        return $this->db->insert('acc_groups', $data);
    }

    // ---------------------------------------------------- Ledgers
    public function get_ledgers() {
        $sql = "
            SELECT L.*, COALESCE(C.name, S.name, L.name) as name, G.name as group_name, G.type as group_type 
            FROM acc_ledgers L 
            INNER JOIN acc_groups G ON L.group_id = G.id 
            LEFT JOIN customer C ON L.customer_id = C.id
            LEFT JOIN supplier S ON L.supplier_id = S.id
            ORDER BY name ASC
        ";
        return $this->db->query($sql)->result_array();
    }

    public function add_ledger($data) {
        return $this->db->insert('acc_ledgers', $data);
    }

    // ---------------------------------------------------- Audit Trail Logger
    public function log_audit($action, $table_name, $record_id, $old_data = null, $new_data = null) {
        $user_id = $this->session->userdata('login_id');
        $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
        $this->db->insert('acc_audit_log', [
            'user_id'    => $user_id,
            'action'     => $action,
            'table_name' => $table_name,
            'record_id'  => $record_id,
            'old_data'   => $old_data ? json_encode($old_data) : null,
            'new_data'   => $new_data ? json_encode($new_data) : null,
            'ip_address' => $ip
        ]);
    }

    // ---------------------------------------------------- Period Lock Check
    public function is_date_locked($date) {
        $company_id = $this->session->userdata('company_id');
        $row = $this->db->query("SELECT accounts_lock_date FROM company WHERE company_id = ?", [$company_id])->row_array();
        if (!empty($row) && !empty($row['accounts_lock_date'])) {
            return (strtotime($date) <= strtotime($row['accounts_lock_date']));
        }
        return false;
    }

    // ---------------------------------------------------- Vouchers (Save with Double Entry check)
    public function save_voucher($date, $type, $narration, $entries) {

        // Period lock check
        if ($this->is_date_locked($date)) {
            return ['status' => 'error', 'message' => 'Period is locked. This date is locked by the administrator. Please contact admin.'];
        }

        $this->db->trans_start();

        // 1. Generate unique voucher number
        $prefix = strtoupper(substr($type, 0, 3));
        $count_sql = "SELECT COUNT(*) as cnt FROM acc_vouchers WHERE type = ?";
        $cnt = intval($this->db->query($count_sql, [$type])->row()->cnt) + 1;
        $voucher_no = $prefix . '-' . str_pad($cnt, 4, '0', STR_PAD_LEFT);
        while ($this->db->query("SELECT id FROM acc_vouchers WHERE voucher_no = ?", [$voucher_no])->num_rows() > 0) {
            $cnt++;
            $voucher_no = $prefix . '-' . str_pad($cnt, 4, '0', STR_PAD_LEFT);
        }

        // 2. Validate debits = credits
        $total_dr = 0;
        $total_cr = 0;
        foreach ($entries as $entry) {
            if ($entry['type'] === 'Dr') { $total_dr += floatval($entry['amount']); }
            else { $total_cr += floatval($entry['amount']); }
        }

        if (abs($total_dr - $total_cr) > 0.001) {
            return ['status' => 'error', 'message' => 'Total Debit must equal Total Credit. Dr: ' . $total_dr . ', Cr: ' . $total_cr];
        }
        if ($total_dr <= 0) {
            return ['status' => 'error', 'message' => 'Voucher amount must be greater than zero.'];
        }

        // 3. Insert Voucher Header
        $voucher = ['voucher_no' => $voucher_no, 'date' => $date, 'type' => $type, 'narration' => $narration, 'total_amount' => $total_dr];
        $this->db->insert('acc_vouchers', $voucher);
        $voucher_id = $this->db->insert_id();

        // 4. Insert Entries
        foreach ($entries as $entry) {
            $this->db->insert('acc_voucher_entries', [
                'voucher_id'  => $voucher_id,
                'ledger_id'   => $entry['ledger_id'],
                'entry_type'  => $entry['type'],
                'amount'      => floatval($entry['amount'])
            ]);
        }

        $this->db->trans_complete();

        if ($this->db->trans_status() === FALSE) {
            return ['status' => 'error', 'message' => 'Database transaction failed.'];
        }

        // Audit log
        $this->log_audit('INSERT', 'acc_vouchers', $voucher_id, null, array_merge($voucher, ['entries' => $entries]));

        return ['status' => 'success', 'voucher_no' => $voucher_no, 'voucher_id' => $voucher_id];
    }


    // ---------------------------------------------------- Reports
    public function get_daybook($from_date = null, $to_date = null) {
        $where = "";
        $params = array();
        if ($from_date && $to_date) {
            $where = " WHERE V.date BETWEEN ? AND ? ";
            $params = array($from_date, $to_date);
        }

        $sql = "
            SELECT V.*, 
                   GROUP_CONCAT(CONCAT(COALESCE(C.name, S.name, L.name), ' (', E.entry_type, ': ', E.amount, ')') SEPARATOR '<br>') as entry_details
            FROM acc_vouchers V
            INNER JOIN acc_voucher_entries E ON V.id = E.voucher_id
            INNER JOIN acc_ledgers L ON E.ledger_id = L.id
            LEFT JOIN customer C ON L.customer_id = C.id
            LEFT JOIN supplier S ON L.supplier_id = S.id
            $where
            GROUP BY V.id
            ORDER BY V.date DESC, V.id DESC
        ";
        return $this->db->query($sql, $params)->result_array();
    }

    public function get_ledger_statement($ledger_id, $from_date = null, $to_date = null) {
        // Fetch opening balance + sum of Dr/Cr transactions before from_date
        $ledger = $this->db->query("
            SELECT L.*, COALESCE(C.name, S.name, L.name) as name
            FROM acc_ledgers L
            LEFT JOIN customer C ON L.customer_id = C.id
            LEFT JOIN supplier S ON L.supplier_id = S.id
            WHERE L.id = ?
        ", array($ledger_id))->row_array();
        if (!$ledger) return array();

        $opening_bal = floatval($ledger['opening_balance']);
        $opening_type = $ledger['opening_type'];

        // Get Dr/Cr sum before $from_date (exclude cancelled vouchers)
        if ($from_date) {
            $sql_prev = "
                SELECT 
                    SUM(CASE WHEN entry_type = 'Dr' THEN amount ELSE 0 END) as dr_sum,
                    SUM(CASE WHEN entry_type = 'Cr' THEN amount ELSE 0 END) as cr_sum
                FROM acc_voucher_entries E
                INNER JOIN acc_vouchers V ON E.voucher_id = V.id AND COALESCE(V.status, 'Active') != 'Cancelled'
                WHERE E.ledger_id = ? AND V.date < ?
            ";
            $prev = $this->db->query($sql_prev, array($ledger_id, $from_date))->row_array();
            
            $dr_prev = floatval($prev['dr_sum']);
            $cr_prev = floatval($prev['cr_sum']);

            // Adjust opening balance with previous transactions
            if ($opening_type === 'Dr') {
                $net = $opening_bal + $dr_prev - $cr_prev;
            } else {
                $net = -$opening_bal + $dr_prev - $cr_prev;
            }
            if ($net >= 0) {
                $opening_bal = $net;
                $opening_type = 'Dr';
            } else {
                $opening_bal = abs($net);
                $opening_type = 'Cr';
            }
        }

        // Fetch transaction entries within date range
        $where = " WHERE E.ledger_id = ? ";
        $params = array($ledger_id);
        if ($from_date && $to_date) {
            $where .= " AND V.date BETWEEN ? AND ? ";
            $params[] = $from_date;
            $params[] = $to_date;
        }

        $sql_entries = "
            SELECT V.date, V.voucher_no, V.type as voucher_type, V.narration, E.entry_type, E.amount
            FROM acc_voucher_entries E
            INNER JOIN acc_vouchers V ON E.voucher_id = V.id AND COALESCE(V.status, 'Active') != 'Cancelled'
            $where
            ORDER BY V.date ASC, V.id ASC
        ";
        $entries = $this->db->query($sql_entries, $params)->result_array();

        return array(
            'ledger' => $ledger,
            'opening_balance' => $opening_bal,
            'opening_type' => $opening_type,
            'entries' => $entries
        );
    }

    public function get_trial_balance() {
        $sql = "
            SELECT 
                L.id, COALESCE(C.name, S.name, L.name) as name, L.opening_balance, L.opening_type, 
                G.name as group_name, G.type as group_type,
                COALESCE(SUM(CASE WHEN V.id IS NOT NULL AND E.entry_type = 'Dr' THEN E.amount ELSE 0 END), 0) as dr_total,
                COALESCE(SUM(CASE WHEN V.id IS NOT NULL AND E.entry_type = 'Cr' THEN E.amount ELSE 0 END), 0) as cr_total
            FROM acc_ledgers L
            INNER JOIN acc_groups G ON L.group_id = G.id
            LEFT JOIN customer C ON L.customer_id = C.id
            LEFT JOIN supplier S ON L.supplier_id = S.id
            LEFT JOIN acc_voucher_entries E ON L.id = E.ledger_id
            LEFT JOIN acc_vouchers V ON V.id = E.voucher_id AND COALESCE(V.status, 'Active') != 'Cancelled'
            GROUP BY L.id
            ORDER BY G.name, name
        ";
        $ledgers = $this->db->query($sql)->result_array();

        $rows = array();
        $total_dr = 0;
        $total_cr = 0;

        foreach ($ledgers as $l) {
            $op_dr = ($l['opening_type'] === 'Dr') ? floatval($l['opening_balance']) : 0;
            $op_cr = ($l['opening_type'] === 'Cr') ? floatval($l['opening_balance']) : 0;

            $dr_sum = $op_dr + floatval($l['dr_total']);
            $cr_sum = $op_cr + floatval($l['cr_total']);

            $closing_balance = $dr_sum - $cr_sum;
            $closing_type = ($closing_balance >= 0) ? 'Dr' : 'Cr';
            $closing_amount = abs($closing_balance);

            if ($closing_type === 'Dr') {
                $total_dr += $closing_amount;
            } else {
                $total_cr += $closing_amount;
            }

            $rows[] = array(
                'name'         => $l['name'],
                'group'        => $l['group_name'],
                'group_type'   => $l['group_type'],
                'opening'      => $l['opening_balance'] . ' ' . $l['opening_type'],
                'dr_total'     => $l['dr_total'],
                'cr_total'     => $l['cr_total'],
                'closing_amount' => $closing_amount,
                'closing_type'   => $closing_type
            );
        }

        return array(
            'rows'     => $rows,
            'total_dr' => $total_dr,
            'total_cr' => $total_cr
        );
    }

    public function get_profit_loss() {
        // Fetch all ledgers that belong to Income (type = 'Income') and Expense (type = 'Expense')
        $sql = "
            SELECT 
                L.id, COALESCE(C.name, S.name, L.name) as name, G.type as group_type, L.opening_balance, L.opening_type,
                COALESCE(SUM(CASE WHEN V.id IS NOT NULL AND E.entry_type = 'Dr' THEN E.amount ELSE 0 END), 0) as dr_total,
                COALESCE(SUM(CASE WHEN V.id IS NOT NULL AND E.entry_type = 'Cr' THEN E.amount ELSE 0 END), 0) as cr_total
            FROM acc_ledgers L
            INNER JOIN acc_groups G ON L.group_id = G.id
            LEFT JOIN customer C ON L.customer_id = C.id
            LEFT JOIN supplier S ON L.supplier_id = S.id
            LEFT JOIN acc_voucher_entries E ON L.id = E.ledger_id
            LEFT JOIN acc_vouchers V ON V.id = E.voucher_id AND COALESCE(V.status, 'Active') != 'Cancelled'
            WHERE G.type IN ('Income', 'Expense')
            GROUP BY L.id
            ORDER BY G.type, name
        ";
        $ledgers = $this->db->query($sql)->result_array();

        $incomes = array();
        $expenses = array();
        $total_income = 0;
        $total_expense = 0;

        foreach ($ledgers as $l) {
            $op_dr = ($l['opening_type'] === 'Dr') ? floatval($l['opening_balance']) : 0;
            $op_cr = ($l['opening_type'] === 'Cr') ? floatval($l['opening_balance']) : 0;

            $dr_sum = $op_dr + floatval($l['dr_total']);
            $cr_sum = $op_cr + floatval($l['cr_total']);

            $net = $cr_sum - $dr_sum; // Revenue usually has Cr balance

            if ($l['group_type'] === 'Income') {
                if ($net != 0) {
                    $incomes[] = array('name' => $l['name'], 'amount' => $net);
                    $total_income += $net;
                }
            } else {
                // Expenses usually Dr balance, so Dr - Cr
                $net_exp = $dr_sum - $cr_sum;
                if ($net_exp != 0) {
                    $expenses[] = array('name' => $l['name'], 'amount' => $net_exp);
                    $total_expense += $net_exp;
                }
            }
        }

        $net_profit = $total_income - $total_expense;

        return array(
            'incomes' => $incomes,
            'expenses' => $expenses,
            'total_income' => $total_income,
            'total_expense' => $total_expense,
            'net_profit' => $net_profit
        );
    }

    public function get_balance_sheet() {
        // Assets and Liabilities
        $sql = "
            SELECT 
                L.id, COALESCE(C.name, S.name, L.name) as name, G.type as group_type, L.opening_balance, L.opening_type,
                COALESCE(SUM(CASE WHEN V.id IS NOT NULL AND E.entry_type = 'Dr' THEN E.amount ELSE 0 END), 0) as dr_total,
                COALESCE(SUM(CASE WHEN V.id IS NOT NULL AND E.entry_type = 'Cr' THEN E.amount ELSE 0 END), 0) as cr_total
            FROM acc_ledgers L
            INNER JOIN acc_groups G ON L.group_id = G.id
            LEFT JOIN customer C ON L.customer_id = C.id
            LEFT JOIN supplier S ON L.supplier_id = S.id
            LEFT JOIN acc_voucher_entries E ON L.id = E.ledger_id
            LEFT JOIN acc_vouchers V ON V.id = E.voucher_id AND COALESCE(V.status, 'Active') != 'Cancelled'
            WHERE G.type IN ('Asset', 'Liability')
            GROUP BY L.id
            ORDER BY G.type, name
        ";
        $ledgers = $this->db->query($sql)->result_array();

        $assets = array();
        $liabilities = array();
        $total_assets = 0;
        $total_liabilities = 0;

        foreach ($ledgers as $l) {
            $op_dr = ($l['opening_type'] === 'Dr') ? floatval($l['opening_balance']) : 0;
            $op_cr = ($l['opening_type'] === 'Cr') ? floatval($l['opening_balance']) : 0;

            $dr_sum = $op_dr + floatval($l['dr_total']);
            $cr_sum = $op_cr + floatval($l['cr_total']);

            if ($l['group_type'] === 'Asset') {
                $net = $dr_sum - $cr_sum; // Assets usually Dr
                if ($net != 0) {
                    $assets[] = array('name' => $l['name'], 'amount' => $net);
                    $total_assets += $net;
                }
            } else {
                $net = $cr_sum - $dr_sum; // Liabilities usually Cr
                if ($net != 0) {
                    $liabilities[] = array('name' => $l['name'], 'amount' => $net);
                    $total_liabilities += $net;
                }
            }
        }

        // Add Net Profit from P&L to Capital/Liabilities
        $pl = $this->get_profit_loss();
        $net_profit = $pl['net_profit'];
        $liabilities[] = array('name' => 'Profit & Loss A/c (Current Period Net Profit)', 'amount' => $net_profit);
        $total_liabilities += $net_profit;

        return array(
            'assets' => $assets,
            'liabilities' => $liabilities,
            'total_assets' => $total_assets,
            'total_liabilities' => $total_liabilities
        );
    }

    // ---------------------------------------------------- Dashboard helpers
    public function get_cash_bank_balances() {
        $sql = "
            SELECT 
                COALESCE(C.name, S.name, L.name) as name, L.opening_balance, L.opening_type,
                COALESCE(SUM(CASE WHEN V.id IS NOT NULL AND E.entry_type = 'Dr' THEN E.amount ELSE 0 END), 0) as dr_total,
                COALESCE(SUM(CASE WHEN V.id IS NOT NULL AND E.entry_type = 'Cr' THEN E.amount ELSE 0 END), 0) as cr_total
            FROM acc_ledgers L
            INNER JOIN acc_groups G ON L.group_id = G.id
            LEFT JOIN customer C ON L.customer_id = C.id
            LEFT JOIN supplier S ON L.supplier_id = S.id
            LEFT JOIN acc_voucher_entries E ON L.id = E.ledger_id
            LEFT JOIN acc_vouchers V ON V.id = E.voucher_id AND COALESCE(V.status, 'Active') != 'Cancelled'
            WHERE G.id IN (12, 13) OR G.parent_id IN (12, 13) -- Cash-in-hand (12), Bank Accounts (13)
            GROUP BY L.id
            ORDER BY name ASC
        ";
        $results = $this->db->query($sql)->result_array();
        
        $balances = array();
        foreach ($results as $r) {
            $op_dr = ($r['opening_type'] === 'Dr') ? floatval($r['opening_balance']) : 0;
            $op_cr = ($r['opening_type'] === 'Cr') ? floatval($r['opening_balance']) : 0;
            $bal = $op_dr + floatval($r['dr_total']) - $op_cr - floatval($r['cr_total']);
            $balances[] = array('name' => $r['name'], 'balance' => $bal);
        }
        return $balances;
    }

    public function get_recent_vouchers($limit = 5) {
        $sql = "
            SELECT V.*, 
                   GROUP_CONCAT(CONCAT(COALESCE(C.name, S.name, L.name), ' (', E.entry_type, ': ', E.amount, ')') SEPARATOR '<br>') as entry_details
            FROM acc_vouchers V
            INNER JOIN acc_voucher_entries E ON V.id = E.voucher_id
            INNER JOIN acc_ledgers L ON E.ledger_id = L.id
            LEFT JOIN customer C ON L.customer_id = C.id
            LEFT JOIN supplier S ON L.supplier_id = S.id
            GROUP BY V.id
            ORDER BY V.date DESC, V.id DESC
            LIMIT ?
        ";
        return $this->db->query($sql, array($limit))->result_array();
    }

    public function get_chart_totals($from_date, $to_date, $group_by) {
        $group_col = "";
        if ($group_by === 'weekly') {
            $group_col = "DATE_FORMAT(V.date, '%Y-W%u')";
        } elseif ($group_by === 'quarterly') {
            $group_col = "CONCAT(YEAR(V.date), '-Q', QUARTER(V.date))";
        } elseif ($group_by === 'yearly') {
            $group_col = "DATE_FORMAT(V.date, '%Y')";
        } else { // default monthly
            $group_col = "DATE_FORMAT(V.date, '%Y-%m')";
        }

        $sql = "
            SELECT 
                $group_col as label,
                COALESCE(SUM(CASE WHEN G.id = 15 AND E.entry_type = 'Cr' THEN E.amount 
                             WHEN G.id = 15 AND E.entry_type = 'Dr' THEN -E.amount ELSE 0 END), 0) as sales_total,
                COALESCE(SUM(CASE WHEN G.id = 17 AND E.entry_type = 'Dr' THEN E.amount 
                             WHEN G.id = 17 AND E.entry_type = 'Cr' THEN -E.amount ELSE 0 END), 0) as purchase_total,
                COALESCE(SUM(CASE WHEN G.id IN (18, 19) AND E.entry_type = 'Dr' THEN E.amount 
                             WHEN G.id IN (18, 19) AND E.entry_type = 'Cr' THEN -E.amount ELSE 0 END), 0) as expense_total
            FROM acc_voucher_entries E
            INNER JOIN acc_vouchers V ON E.voucher_id = V.id AND COALESCE(V.status, 'Active') != 'Cancelled'
            INNER JOIN acc_ledgers L ON E.ledger_id = L.id
            INNER JOIN acc_groups G ON L.group_id = G.id
            WHERE V.date BETWEEN ? AND ?
            GROUP BY label
            ORDER BY label ASC
        ";

        return $this->db->query($sql, array($from_date, $to_date))->result_array();
    }

    public function get_expense_breakdown($from_date, $to_date) {
        $sql = "
            SELECT 
                COALESCE(C.name, S.name, L.name) as name,
                COALESCE(SUM(CASE WHEN E.entry_type = 'Dr' THEN E.amount ELSE -E.amount END), 0) as amount
            FROM acc_voucher_entries E
            INNER JOIN acc_vouchers V ON E.voucher_id = V.id AND COALESCE(V.status, 'Active') != 'Cancelled'
            INNER JOIN acc_ledgers L ON E.ledger_id = L.id
            LEFT JOIN customer C ON L.customer_id = C.id
            LEFT JOIN supplier S ON L.supplier_id = S.id
            INNER JOIN acc_groups G ON L.group_id = G.id
            WHERE G.id IN (18, 19) AND V.date BETWEEN ? AND ?
            GROUP BY L.id
            HAVING amount > 0
            ORDER BY amount DESC
        ";
        return $this->db->query($sql, array($from_date, $to_date))->result_array();
    }

    public function get_suppliers_summary() {
        $sql = "
            SELECT 
                L.id,
                COALESCE(C.name, S.name, L.name) as name,
                L.opening_balance,
                L.opening_type,
                COALESCE(SUM(CASE WHEN V.id IS NOT NULL AND E.entry_type = 'Cr' THEN E.amount ELSE 0 END), 0) as total_purchase,
                COALESCE(SUM(CASE WHEN V.id IS NOT NULL AND E.entry_type = 'Dr' THEN E.amount ELSE 0 END), 0) as total_payment
            FROM acc_ledgers L
            INNER JOIN acc_groups G ON L.group_id = G.id
            LEFT JOIN customer C ON L.customer_id = C.id
            LEFT JOIN supplier S ON L.supplier_id = S.id
            LEFT JOIN acc_voucher_entries E ON L.id = E.ledger_id
            LEFT JOIN acc_vouchers V ON V.id = E.voucher_id AND COALESCE(V.status, 'Active') != 'Cancelled'
            WHERE G.id = 8 OR G.parent_id = 8
            GROUP BY L.id
            ORDER BY name ASC
        ";
        $results = $this->db->query($sql)->result_array();
        foreach ($results as &$r) {
            $op_bal = floatval($r['opening_balance']);
            $op_type = $r['opening_type'];
            $pur = floatval($r['total_purchase']);
            $pay = floatval($r['total_payment']);
            
            if ($op_type === 'Cr') {
                $bal = $op_bal + $pur - $pay;
            } else {
                $bal = -$op_bal + $pur - $pay;
            }
            $r['balance'] = $bal;
        }
        return $results;
    }

    public function get_customers_summary() {
        $sql = "
            SELECT 
                L.id,
                COALESCE(C.name, S.name, L.name) as name,
                L.opening_balance,
                L.opening_type,
                COALESCE(SUM(CASE WHEN V.id IS NOT NULL AND E.entry_type = 'Dr' THEN E.amount ELSE 0 END), 0) as total_sales,
                COALESCE(SUM(CASE WHEN V.id IS NOT NULL AND E.entry_type = 'Cr' THEN E.amount ELSE 0 END), 0) as total_received
            FROM acc_ledgers L
            INNER JOIN acc_groups G ON L.group_id = G.id
            LEFT JOIN customer C ON L.customer_id = C.id
            LEFT JOIN supplier S ON L.supplier_id = S.id
            LEFT JOIN acc_voucher_entries E ON L.id = E.ledger_id
            LEFT JOIN acc_vouchers V ON V.id = E.voucher_id AND COALESCE(V.status, 'Active') != 'Cancelled'
            WHERE G.id = 11 OR G.parent_id = 11
            GROUP BY L.id
            ORDER BY name ASC
        ";
        $results = $this->db->query($sql)->result_array();
        foreach ($results as &$r) {
            $op_bal = floatval($r['opening_balance']);
            $op_type = $r['opening_type'];
            $sal = floatval($r['total_sales']);
            $rec = floatval($r['total_received']);
            
            if ($op_type === 'Dr') {
                $bal = $op_bal + $sal - $rec;
            } else {
                $bal = -$op_bal + $sal - $rec;
            }
            $r['balance'] = $bal;
        }
        return $results;
    }

    public function get_financial_metrics() {
        $sql = "
            SELECT 
                L.group_id, COALESCE(G.parent_id, 0) as parent_id, L.opening_balance, L.opening_type,
                COALESCE(SUM(CASE WHEN V.id IS NOT NULL AND E.entry_type = 'Dr' THEN E.amount ELSE 0 END), 0) as dr_total,
                COALESCE(SUM(CASE WHEN V.id IS NOT NULL AND E.entry_type = 'Cr' THEN E.amount ELSE 0 END), 0) as cr_total
            FROM acc_ledgers L
            INNER JOIN acc_groups G ON L.group_id = G.id
            LEFT JOIN acc_voucher_entries E ON L.id = E.ledger_id
            LEFT JOIN acc_vouchers V ON V.id = E.voucher_id AND COALESCE(V.status, 'Active') != 'Cancelled'
            GROUP BY L.id
        ";
        $ledgers = $this->db->query($sql)->result_array();
        
        $current_assets = 0;
        $current_liabilities = 0;
        $total_receivables = 0;
        $total_payables = 0;
        
        foreach ($ledgers as $l) {
            $gid = intval($l['group_id']);
            $pid = intval($l['parent_id']);
            $op_dr = ($l['opening_type'] === 'Dr') ? floatval($l['opening_balance']) : 0;
            $op_cr = ($l['opening_type'] === 'Cr') ? floatval($l['opening_balance']) : 0;
            $dr = floatval($l['dr_total']);
            $cr = floatval($l['cr_total']);
            
            $net_dr = ($op_dr + $dr) - ($op_cr + $cr);
            
            if ($gid === 11 || $pid === 11) {
                $total_receivables += $net_dr;
            }
            if ($gid === 8 || $pid === 8) {
                $total_payables += -$net_dr;
            }
            
            if (in_array($gid, array(10, 11, 12, 13, 14), true) || in_array($pid, array(10, 11, 12, 13, 14), true)) {
                $current_assets += $net_dr;
            }
            if (in_array($gid, array(7, 8, 9), true) || in_array($pid, array(7, 8, 9), true)) {
                $current_liabilities += -$net_dr;
            }
        }
        
        return array(
            'current_assets' => $current_assets,
            'current_liabilities' => $current_liabilities,
            'total_receivables' => $total_receivables,
            'total_payables' => $total_payables
        );
    }

    public function get_tax_balance() {
        $sql = "
            SELECT 
                COALESCE(SUM(CASE WHEN E.entry_type = 'Cr' THEN E.amount 
                             WHEN E.entry_type = 'Dr' THEN -E.amount ELSE 0 END), 0) as tax_bal
            FROM acc_voucher_entries E
            INNER JOIN acc_vouchers V ON V.id = E.voucher_id AND COALESCE(V.status, 'Active') != 'Cancelled'
            INNER JOIN acc_ledgers L ON E.ledger_id = L.id
            WHERE L.group_id = 9 OR L.group_id IN (SELECT id FROM acc_groups WHERE parent_id = 9)
        ";
        $row = $this->db->query($sql)->row_array();
        return floatval($row['tax_bal']);
    }

    public function get_cash_flow($from_date, $to_date) {
        $sql = "
            SELECT 
                COALESCE(SUM(CASE WHEN E.entry_type = 'Dr' THEN E.amount ELSE 0 END), 0) as inflow,
                COALESCE(SUM(CASE WHEN E.entry_type = 'Cr' THEN E.amount ELSE 0 END), 0) as outflow
            FROM acc_voucher_entries E
            INNER JOIN acc_ledgers L ON E.ledger_id = L.id
            INNER JOIN acc_vouchers V ON E.voucher_id = V.id AND COALESCE(V.status, 'Active') != 'Cancelled'
            WHERE (L.group_id IN (12, 13) OR L.group_id IN (SELECT id FROM acc_groups WHERE parent_id IN (12, 13)))
              AND V.date BETWEEN ? AND ?
        ";
        return $this->db->query($sql, array($from_date, $to_date))->row_array();
    }

    public function update_voucher($voucher_id, $date, $narration, $amount, $entries) {

        // Period lock check
        if ($this->is_date_locked($date)) {
            return false; // blocked by period lock
        }

        // Fetch old data for audit
        $old_v = $this->db->get_where('acc_vouchers', ['id' => $voucher_id])->row_array();
        $old_e = $this->db->get_where('acc_voucher_entries', ['voucher_id' => $voucher_id])->result_array();

        $this->db->trans_start();

        $voucher = ['date' => $date, 'narration' => $narration, 'total_amount' => $amount];
        $this->db->where('id', $voucher_id);
        $this->db->update('acc_vouchers', $voucher);

        $this->db->where('voucher_id', $voucher_id);
        $this->db->delete('acc_voucher_entries');

        foreach ($entries as $entry) {
            $this->db->insert('acc_voucher_entries', [
                'voucher_id'  => $voucher_id,
                'ledger_id'   => $entry['ledger_id'],
                'entry_type'  => $entry['type'],
                'amount'      => floatval($entry['amount'])
            ]);
        }

        $this->db->trans_complete();
        $ok = $this->db->trans_status();

        if ($ok) {
            $this->log_audit('UPDATE', 'acc_vouchers', $voucher_id,
                array_merge($old_v ?: [], ['entries' => $old_e]),
                array_merge($voucher,      ['entries' => $entries])
            );
        }
        return $ok;
    }

    // ---------------------------------------------------- Cancel Voucher (Reverse Entries)
    public function cancel_voucher($voucher_id) {
        $old_v = $this->db->get_where('acc_vouchers', ['id' => $voucher_id])->row_array();
        if (empty($old_v)) return false;

        if ($this->is_date_locked($old_v['date'])) return false;

        $this->db->where('id', $voucher_id)->update('acc_vouchers', ['status' => 'Cancelled']);

        $this->log_audit('CANCEL', 'acc_vouchers', $voucher_id, $old_v, ['status' => 'Cancelled']);
        return true;
    }

    // ---------------------------------------------------- Delete Voucher (Hard Delete - manual vouchers only)
    public function delete_voucher_by_id($voucher_id) {
        $old_v = $this->db->get_where('acc_vouchers', ['id' => $voucher_id])->row_array();
        if (empty($old_v)) return false;

        if ($this->is_date_locked($old_v['date'])) return false;

        $old_e = $this->db->get_where('acc_voucher_entries', ['voucher_id' => $voucher_id])->result_array();

        $this->db->where('voucher_id', $voucher_id)->delete('acc_voucher_entries');
        $this->db->where('id', $voucher_id)->delete('acc_vouchers');

        $this->log_audit('DELETE', 'acc_vouchers', $voucher_id,
            array_merge($old_v, ['entries' => $old_e]), null
        );
        return true;
    }

    // ---------------------------------------------------- Get Voucher List
    public function get_voucher_list($from_date = null, $to_date = null, $type = null) {
        $where = "WHERE 1=1";
        $params = [];
        if ($from_date && $to_date) {
            $where .= " AND V.date BETWEEN ? AND ?";
            $params[] = $from_date;
            $params[] = $to_date;
        }
        if ($type) {
            $where .= " AND V.type = ?";
            $params[] = $type;
        }
        $sql = "
            SELECT V.*,
                   GROUP_CONCAT(CONCAT(COALESCE(C.name, S.name, L.name), ' (', E.entry_type, ': ₹', FORMAT(E.amount,2), ')') SEPARATOR '<br>') as entry_details
            FROM acc_vouchers V
            INNER JOIN acc_voucher_entries E ON V.id = E.voucher_id
            INNER JOIN acc_ledgers L ON E.ledger_id = L.id
            LEFT JOIN customer C ON L.customer_id = C.id
            LEFT JOIN supplier S ON L.supplier_id = S.id
            $where
            GROUP BY V.id
            ORDER BY V.date DESC, V.id DESC
        ";
        return $this->db->query($sql, $params)->result_array();
    }

    // ---------------------------------------------------- Get Single Voucher for Edit
    public function get_voucher_detail($voucher_id) {
        $voucher = $this->db->get_where('acc_vouchers', ['id' => $voucher_id])->row_array();
        if (!$voucher) return null;
        $entries = $this->db->query("
            SELECT E.*, COALESCE(C.name, S.name, L.name) as ledger_name, G.name as group_name
            FROM acc_voucher_entries E
            INNER JOIN acc_ledgers L ON E.ledger_id = L.id
            INNER JOIN acc_groups G ON L.group_id = G.id
            LEFT JOIN customer C ON L.customer_id = C.id
            LEFT JOIN supplier S ON L.supplier_id = S.id
            WHERE E.voucher_id = ?
        ", [$voucher_id])->result_array();
        return ['voucher' => $voucher, 'entries' => $entries];
    }

    // ---------------------------------------------------- Audit Log List
    public function get_audit_log($limit = 200) {
        $sql = "
            SELECT A.*, U.first_name, U.last_name
            FROM acc_audit_log A
            LEFT JOIN employee U ON A.user_id = U.id
            ORDER BY A.timestamp DESC
            LIMIT ?
        ";
        return $this->db->query($sql, [$limit])->result_array();
    }

    // ---------------------------------------------------- Closing Stock Valuation
    public function get_closing_stock_value() {
        // Store stock (product_stock) - company's raw material store
        $store_sql = "
            SELECT COALESCE(SUM(ps.recive_stock_level * ps.recive_stock_level_cost), 0) as store_value
            FROM product_stock ps
            WHERE ps.status = 1 AND ps.recive_stock_level > 0
        ";
        $store = $this->db->query($store_sql)->row_array();
        $store_value = floatval($store['store_value']);

        // WIP stock (stock table) - weight-based, use avg purchase cost from product_stock
        $wip_sql = "
            SELECT s.product_id, SUM(CAST(s.weight AS DECIMAL(15,3))) as total_weight,
                   COALESCE(AVG(ps.recive_stock_level_cost), 0) as avg_cost
            FROM stock s
            LEFT JOIN product_stock ps ON s.product_id = ps.product_id AND ps.status = 1
            GROUP BY s.product_id
        ";
        $wip_rows = $this->db->query($wip_sql)->result_array();
        $wip_value = 0;
        foreach ($wip_rows as $r) {
            $wip_value += floatval($r['total_weight']) * floatval($r['avg_cost']);
        }

        return [
            'store_value' => round($store_value, 2),
            'wip_value'   => round($wip_value, 2),
            'total_value' => round($store_value + $wip_value, 2)
        ];
    }

    // ---------------------------------------------------- GST B2B Summary (for GSTR-1)
    public function get_gst_b2b_summary($from_date, $to_date) {
        // Get dispatch invoices (sales) with customer GSTIN
        // dispatch_details columns: hsn, rate, total_amt, qty
        // No dedicated cgst/sgst/igst columns — calculate from total_amt * gst rate if needed
        $sql = "
            SELECT
                c.name as customer_name,
                c.gst_no as customer_gstin,
                c.state as place_of_supply,
                d.dispatch_id,
                d.entry_date as invoice_date,
                dd.hsn as hsn_code,
                SUM(CAST(dd.total_amt AS DECIMAL(15,2))) as taxable_value,
                COUNT(DISTINCT d.dispatch_id) as invoice_count
            FROM dispatch d
            INNER JOIN dispatch_details dd ON d.dispatch_id = dd.dispatch_id
            INNER JOIN customer c ON d.customer_id = c.id
            WHERE d.entry_date BETWEEN ? AND ?
              AND COALESCE(d.is_it_cancel, 0) = 0
            GROUP BY c.id, dd.hsn
            ORDER BY c.name, dd.hsn
        ";
        return $this->db->query($sql, [$from_date, $to_date])->result_array();
    }

    // ---------------------------------------------------- GST HSN Wise Summary
    public function get_gst_hsn_summary($from_date, $to_date) {
        // dispatch_details columns: hsn, qty, total_amt (no gst_per, cgst, sgst, igst columns)
        $sql = "
            SELECT
                dd.hsn as hsn_code,
                COUNT(DISTINCT d.dispatch_id) as no_of_invoices,
                SUM(CAST(dd.qty AS DECIMAL(15,3))) as total_qty,
                SUM(CAST(dd.total_amt AS DECIMAL(15,2))) as taxable_value
            FROM dispatch d
            INNER JOIN dispatch_details dd ON d.dispatch_id = dd.dispatch_id
            WHERE d.entry_date BETWEEN ? AND ?
              AND COALESCE(d.is_it_cancel, 0) = 0
            GROUP BY dd.hsn
            ORDER BY dd.hsn
        ";
        return $this->db->query($sql, [$from_date, $to_date])->result_array();
    }

    // ---------------------------------------------------- BRS - Get Bank Entries
    public function get_brs_entries($ledger_id, $from_date = null, $to_date = null) {
        $where = " WHERE E.ledger_id = ? ";
        $params = [$ledger_id];
        if ($from_date && $to_date) {
            $where .= " AND V.date BETWEEN ? AND ? ";
            $params[] = $from_date;
            $params[] = $to_date;
        }
        $sql = "
            SELECT V.id as voucher_id, V.voucher_no, V.date, V.narration, V.type,
                   E.id as entry_id, E.entry_type, E.amount, E.clearance_date
            FROM acc_voucher_entries E
            INNER JOIN acc_vouchers V ON E.voucher_id = V.id
            $where
            ORDER BY V.date ASC, V.id ASC
        ";
        return $this->db->query($sql, $params)->result_array();
    }

    // ---------------------------------------------------- BRS - Save Clearance Date
    public function save_brs_clearance($entry_id, $clearance_date) {
        $this->db->where('id', $entry_id)->update('acc_voucher_entries', [
            'clearance_date' => $clearance_date ?: null
        ]);
        return $this->db->affected_rows() > 0;
    }

    // ---------------------------------------------------- Sync Invoice Voucher
    public function sync_invoice_voucher($invoice_id, $supplier_id, $date, $invoice_no, $amount) {
        $query = $this->db->get_where('acc_ledgers', array('supplier_id' => $supplier_id));
        $ledger = $query->row_array();
        if (!empty($ledger)) {
            $supplier_ledger_id = $ledger['id'];
        } else {
            $ledger_data = array(
                'name' => null, 'group_id' => 8, 'opening_balance' => 0.00,
                'opening_type' => 'Cr', 'description' => 'Auto-created supplier account',
                'customer_id' => null, 'supplier_id' => $supplier_id
            );
            $this->db->insert('acc_ledgers', $ledger_data);
            $supplier_ledger_id = $this->db->insert_id();
        }

        $entries = [
            ['ledger_id' => 5, 'type' => 'Dr', 'amount' => $amount],
            ['ledger_id' => $supplier_ledger_id, 'type' => 'Cr', 'amount' => $amount]
        ];
        $narration = "Purchase Invoice Entry No: " . $invoice_no . " / Date: " . $date;

        $inv_query = $this->db->get_where('product_invoice_entry', array('product_invoice_entry_id' => $invoice_id));
        $invoice = $inv_query->row_array();

        if (!empty($invoice) && !empty($invoice['voucher_id'])) {
            $this->update_voucher($invoice['voucher_id'], $date, $narration, $amount, $entries);
        } else {
            $res = $this->save_voucher($date, 'Purchase', $narration, $entries);
            if ($res['status'] === 'success') {
                $v_query = $this->db->get_where('acc_vouchers', array('voucher_no' => $res['voucher_no']));
                $voucher = $v_query->row_array();
                if (!empty($voucher)) {
                    $this->db->where('product_invoice_entry_id', $invoice_id);
                    $this->db->update('product_invoice_entry', array('voucher_id' => $voucher['id']));
                }
            }
        }
    }

    // ---------------------------------------------------- Delete Invoice Voucher
    public function delete_invoice_voucher($invoice_id) {
        $query = $this->db->query("SELECT voucher_id FROM product_invoice_entry WHERE product_invoice_entry_id = ?", array($invoice_id));
        $res = $query->result_array();
        if (!empty($res) && !empty($res[0]['voucher_id'])) {
            $voucher_id = intval($res[0]['voucher_id']);
            $old = $this->db->get_where('acc_vouchers', ['id' => $voucher_id])->row_array();
            $this->db->query("DELETE FROM acc_voucher_entries WHERE voucher_id = ?", array($voucher_id));
            $this->db->query("DELETE FROM acc_vouchers WHERE id = ?", array($voucher_id));
            $this->db->where('product_invoice_entry_id', $invoice_id)->update('product_invoice_entry', array('voucher_id' => null));
            $this->log_audit('DELETE', 'acc_vouchers', $voucher_id, $old, null);
        }
    }

    // ---------------------------------------------------- Supplier Ledger Helpers (Purchase Returns & Refunds)
    public function ensure_supplier_ledger($supplier_id) {
        $supplier_id = intval($supplier_id);
        if ($supplier_id <= 0) return 0;
        $ledger = $this->db->get_where('acc_ledgers', array('supplier_id' => $supplier_id))->row_array();
        if (!empty($ledger)) return intval($ledger['id']);
        $this->db->insert('acc_ledgers', array(
            'name' => null, 'group_id' => 8, 'opening_balance' => 0.00,
            'opening_type' => 'Cr', 'description' => 'Auto-created supplier account',
            'customer_id' => null, 'supplier_id' => $supplier_id
        ));
        return intval($this->db->insert_id());
    }

    public function get_supplier_ledger_balance($supplier_id) {
        $supplier_id = intval($supplier_id);
        if ($supplier_id <= 0) return array('ledger_id' => 0, 'payable' => 0.0, 'dr_total' => 0.0, 'cr_total' => 0.0);
        $led = $this->db->get_where('acc_ledgers', array('supplier_id' => $supplier_id))->row_array();
        if (empty($led)) return array('ledger_id' => 0, 'payable' => 0.0, 'dr_total' => 0.0, 'cr_total' => 0.0);
        $lid = intval($led['id']);
        $op = floatval($led['opening_balance']) * ($led['opening_type'] === 'Cr' ? 1 : -1);
        $agg = $this->db->query("
            SELECT COALESCE(SUM(CASE WHEN E.entry_type='Dr' THEN E.amount ELSE 0 END),0) AS dr_sum,
                   COALESCE(SUM(CASE WHEN E.entry_type='Cr' THEN E.amount ELSE 0 END),0) AS cr_sum
            FROM acc_voucher_entries E
            INNER JOIN acc_vouchers V ON V.id = E.voucher_id
            WHERE E.ledger_id = ? AND COALESCE(V.status,'Active') != 'Cancelled'
        ", array($lid))->row_array();
        $dr = floatval($agg['dr_sum']);
        $cr = floatval($agg['cr_sum']);
        // Positive payable = Cr > Dr (We owe Supplier); <= 0 means Paid / Advance to Supplier
        return array(
            'ledger_id' => $lid,
            'dr_total'  => round($dr, 2),
            'cr_total'  => round($cr, 2),
            'payable'   => round($op + $cr - $dr, 2),
        );
    }

    // Post or update Debit Note Journal Voucher for Purchase Return (Dr Supplier Ledger, Cr Purchase Account #5)
    public function sync_purchase_return_debit_note($coil_id, $supplier_id, $date, $dn_no, $amount, $narration = '') {
        $coil_id = intval($coil_id);
        $amount  = round(floatval($amount), 2);
        if ($coil_id <= 0 || $amount <= 0) return array('status' => 'error', 'message' => 'Invalid debit note amount.');

        $sup_ledger_id = $this->ensure_supplier_ledger($supplier_id);
        if ($sup_ledger_id <= 0) return array('status' => 'error', 'message' => 'Supplier ledger missing.');

        $entries = array(
            array('ledger_id' => $sup_ledger_id, 'type' => 'Dr', 'amount' => $amount),
            array('ledger_id' => 5, 'type' => 'Cr', 'amount' => $amount),
        );
        if ($narration === '') {
            $narration = 'Purchase Return Debit Note ' . $dn_no;
        }

        $coil = $this->db->get_where('qc_rm_inspection_coils', array('id' => $coil_id))->row_array();
        $existing_vid = !empty($coil) ? intval($coil['debit_note_voucher_id']) : 0;

        if ($existing_vid > 0 && $this->db->get_where('acc_vouchers', array('id' => $existing_vid))->num_rows() > 0) {
            $ok = $this->update_voucher($existing_vid, $date, $narration, $amount, $entries);
            return array('status' => $ok ? 'success' : 'error', 'voucher_id' => $existing_vid);
        } else {
            $res = $this->save_voucher($date, 'Journal', $narration, $entries);
            if ($res['status'] === 'success' && !empty($res['voucher_id'])) {
                $this->db->where('id', $coil_id)->update('qc_rm_inspection_coils', array('debit_note_voucher_id' => intval($res['voucher_id'])));
            }
            return $res;
        }
    }

    // Delete Debit Note & Supplier Refund vouchers linked to a returned RM coil
    public function delete_purchase_return_vouchers($coil_id) {
        $coil_id = intval($coil_id);
        $coil = $this->db->get_where('qc_rm_inspection_coils', array('id' => $coil_id))->row_array();
        if (empty($coil)) return;
        foreach (array('debit_note_voucher_id', 'supplier_refund_voucher_id') as $col) {
            $vid = intval($coil[$col]);
            if ($vid > 0) {
                $old = $this->db->get_where('acc_vouchers', array('id' => $vid))->row_array();
                $this->db->where('voucher_id', $vid)->delete('acc_voucher_entries');
                $this->db->where('id', $vid)->delete('acc_vouchers');
                if (!empty($old)) $this->log_audit('DELETE', 'acc_vouchers', $vid, $old, null);
            }
        }
        $this->db->where('id', $coil_id)->update('qc_rm_inspection_coils', array(
            'debit_note_voucher_id'      => 0,
            'supplier_refund_voucher_id' => 0,
        ));
    }

    // Post Supplier Refund Receipt Voucher (Dr Cash/Bank Ledger, Cr Supplier Ledger)
    public function post_supplier_refund_receipt($coil_id, $supplier_id, $bank_cash_ledger_id, $date, $amount, $narration = '') {
        $coil_id = intval($coil_id);
        $amount  = round(floatval($amount), 2);
        $bank_id = intval($bank_cash_ledger_id);
        if ($coil_id <= 0 || $amount <= 0 || $bank_id <= 0) {
            return array('status' => 'error', 'message' => 'Valid Bank/Cash ledger and refund amount required.');
        }
        $sup_ledger_id = $this->ensure_supplier_ledger($supplier_id);
        $entries = array(
            array('ledger_id' => $bank_id, 'type' => 'Dr', 'amount' => $amount),
            array('ledger_id' => $sup_ledger_id, 'type' => 'Cr', 'amount' => $amount),
        );
        $coil = $this->db->get_where('qc_rm_inspection_coils', array('id' => $coil_id))->row_array();
        $existing_vid = !empty($coil) ? intval($coil['supplier_refund_voucher_id']) : 0;
        if ($existing_vid > 0 && $this->db->get_where('acc_vouchers', array('id' => $existing_vid))->num_rows() > 0) {
            $ok = $this->update_voucher($existing_vid, $date, $narration, $amount, $entries);
            return array('status' => $ok ? 'success' : 'error', 'voucher_id' => $existing_vid);
        } else {
            $res = $this->save_voucher($date, 'Receipt', $narration, $entries);
            if ($res['status'] === 'success' && !empty($res['voucher_id'])) {
                $this->db->where('id', $coil_id)->update('qc_rm_inspection_coils', array('supplier_refund_voucher_id' => intval($res['voucher_id'])));
            }
            return $res;
        }
    }

    // ---------------------------------------------------- Sync Dispatch Voucher
    public function sync_dispatch_voucher($dispatch_id, $customer_id, $date, $dispatch_no, $amount) {
        $query = $this->db->get_where('acc_ledgers', array('customer_id' => $customer_id));
        $ledger = $query->row_array();
        if (!empty($ledger)) {
            $customer_ledger_id = $ledger['id'];
        } else {
            $ledger_data = array(
                'name' => null, 'group_id' => 11, 'opening_balance' => 0.00,
                'opening_type' => 'Dr', 'description' => 'Auto-created customer account',
                'customer_id' => $customer_id, 'supplier_id' => null
            );
            $this->db->insert('acc_ledgers', $ledger_data);
            $customer_ledger_id = $this->db->insert_id();
        }

        $entries = [
            ['ledger_id' => $customer_ledger_id, 'type' => 'Dr', 'amount' => $amount],
            ['ledger_id' => 4, 'type' => 'Cr', 'amount' => $amount]
        ];
        $narration = "Sales Dispatch Invoice No: " . $dispatch_no . " / Date: " . $date;

        $disp_query = $this->db->get_where('dispatch', array('dispatch_id' => $dispatch_id));
        $dispatch = $disp_query->row_array();

        if (!empty($dispatch) && !empty($dispatch['voucher_id'])) {
            $this->update_voucher($dispatch['voucher_id'], $date, $narration, $amount, $entries);
        } else {
            $res = $this->save_voucher($date, 'Sales', $narration, $entries);
            if ($res['status'] === 'success') {
                $v_query = $this->db->get_where('acc_vouchers', array('voucher_no' => $res['voucher_no']));
                $voucher = $v_query->row_array();
                if (!empty($voucher)) {
                    $this->db->where('dispatch_id', $dispatch_id);
                    $this->db->update('dispatch', array('voucher_id' => $voucher['id']));
                }
            }
        }
    }

    // ---------------------------------------------------- Delete Dispatch Voucher
    public function delete_dispatch_voucher($dispatch_id) {
        $query = $this->db->query("SELECT voucher_id FROM dispatch WHERE dispatch_id = ?", array($dispatch_id));
        $res = $query->result_array();
        if (!empty($res) && !empty($res[0]['voucher_id'])) {
            $voucher_id = $res[0]['voucher_id'];
            $old = $this->db->get_where('acc_vouchers', ['id' => $voucher_id])->row_array();
            $this->db->query("DELETE FROM acc_voucher_entries WHERE voucher_id = ?", array($voucher_id));
            $this->db->query("DELETE FROM acc_vouchers WHERE id = ?", array($voucher_id));
            $this->log_audit('DELETE', 'acc_vouchers', $voucher_id, $old, null);
        }
    }
}
