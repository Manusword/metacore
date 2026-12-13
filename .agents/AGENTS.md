# Metalcore Project Specific Rules

## Company & Settings Configuration
- **Company Settings Source:** Do NOT use the `company_profile` table anymore. All company settings (like `po_expire_after_days`, `po_approval_limit_amt_for_gm`, dispatch settings, print templates, and email lists) are now saved and fetched from the `company` table with proper column names.
- **Company ID Matching:** The active company details must always be filtered/fetched matching the session's active company ID (`$this->session->userdata('company_id')`).

## Purchase Orders (PO) Flow
- **Approval Logic:** When a PO is approved at stage 2 (`stage` => "2", GM Approval), it must ALWAYS bypass stage 11 (MD Approval) and go straight to stage 4 (Approved / Direct Approved).

## Business Domain — Wire Rope & Strand Manufacturing (NOT Wet Block)
- **Factory Shift:** The factory is NO LONGER a wet-block wire drawing plant. It is a **Wire Rope & Strand manufacturing factory**. All future work across **Machines, Production, QC, Stock, and Dispatch** must follow Wire Rope & Strand manufacturing workflows and terminology.
- **Raw Material (Purchased):** Fine wire in **0.30 mm to 0.60 mm** diameter, in **SS (Stainless Steel)** and **GI (Galvanized Iron)** grades:
  - **SS RM Naming & Grade:** `SS 0.30 G304` to `SS 0.60 G304` (Grade: `G304`, HSN `7223`)
  - **GI RM Naming & Grades:** `GI 0.30` to `GI 0.60` (Grades: **`38B`**, **`51A`**, **`52B`**, **`62A`**, **`62B`**, HSN `7217`)
- **Finished Products (Manufactured & Sold):** Wire strands and wire ropes (SS / GI), with core sample specifications:
  - `1.20 mm strand (3x9) SS/GI`
  - `1.50 mm strand (1x19) SS/GI`
  - `2.00 mm strand (1x19) SS/GI`
  - `2.50 mm strand (1x19) SS/GI`
  - `3.00 mm rope (7x7) SS/GI`
  - `3.10 mm rope (7x7) SS/GI`
- **Core Production Stages:** Bobbin Winding (winding purchased 0.30–0.60 mm wire onto bobbins) → Stranding (Tubular Strander / Double Twist Buncher making 1x7, 1x19, 3x9 strands) → Rope Closing (Rope Closer closing strands into 7x7 ropes) → Rewinding / Spooling & Packing → QC Inspection (dia, construction, lay length, breaking load / tensile, surface/zinc/SS grade) → FG Stock & Dispatch.
