# Metalcore Project Specific Rules

## Company & Settings Configuration
- **Company Settings Source:** Do NOT use the `company_profile` table anymore. All company settings (like `po_expire_after_days`, `po_approval_limit_amt_for_gm`, dispatch settings, print templates, and email lists) are now saved and fetched from the `company` table with proper column names.
- **Company ID Matching:** The active company details must always be filtered/fetched matching the session's active company ID (`$this->session->userdata('company_id')`).

## Purchase Orders (PO) Flow
- **Approval Logic:** When a PO is approved at stage 2 (`stage` => "2", GM Approval), it must ALWAYS bypass stage 11 (MD Approval) and go straight to stage 4 (Approved / Direct Approved).
