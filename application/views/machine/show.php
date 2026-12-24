<?php
$machine_types = array('Tubular Strander', 'Double Twist Buncher', 'Wire Rope Closer', 'Planetary Strander', 'Bobbin Winder', 'Rewinding / Spooler', 'Testing / QC Machine', 'Utility / Compressor', 'Pre-forming / Auxiliary', 'Other');
$process_stages = array('Bobbin Winding', 'Stranding', 'Rope Closing', 'Rewinding / Packing', 'Testing / QC', 'Utility / Auxiliary');
?>

<style>
    .mc-rep-wrap { color: var(--erp-text); }
    .mc-rep-head {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
        gap: 12px; margin-bottom: 16px; padding-bottom: 12px; border-bottom: 1px solid var(--erp-border);
    }
    .mc-rep-title { margin: 0; font-size: 20px; font-weight: 700; color: var(--erp-text-strong); }
    .mc-rep-sub { font-size: 12px; color: var(--erp-text-muted); margin-top: 2px; }
    .mc-rep-actions { display: flex; flex-wrap: wrap; gap: 8px; }
    .mc-act-btn {
        display: inline-flex; align-items: center; gap: 6px;
        padding: 7px 14px; border-radius: 6px; font-size: 12px; font-weight: 600;
        text-decoration: none !important; cursor: pointer; border: 1px solid var(--erp-border-strong);
        background: var(--erp-surface-raised); color: var(--erp-text-strong) !important; transition: all 0.15s ease;
    }
    .mc-act-btn:hover { background: var(--erp-row-hover); border-color: #e37209; color: var(--erp-text-strong) !important; }
    .mc-act-btn.primary { background: #e37209; border-color: #e37209; color: #ffffff !important; }
    .mc-act-btn.primary:hover { background: #cf6506; }
    .mc-act-btn.excel { background: #14532d; border-color: #166534; color: #dcfce7 !important; }
    .mc-act-btn.excel:hover { background: #166534; color: #ffffff !important; }

    .mc-filter-card {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-radius: 10px;
        padding: 16px 18px; margin-bottom: 16px; box-shadow: 0 4px 14px rgba(0,0,0,0.22);
    }
    .mc-f-lbl { display: block; font-size: 11px; font-weight: 600; color: var(--erp-text-label); margin-bottom: 4px; }
    .mc-filter-card .form-control {
        background-color: var(--erp-surface-2) !important; border: 1px solid var(--erp-border-strong) !important;
        color: var(--erp-text-strong) !important; border-radius: 6px !important;
        height: 34px; font-size: 12px; padding: 4px 9px;
    }
    .mc-btn-search {
        background: #e37209; border: 1px solid #e37209; color: #ffffff !important;
        padding: 6px 18px; border-radius: 6px; font-size: 12px; font-weight: 700; cursor: pointer; height: 34px;
    }
    .mc-btn-reset {
        background: var(--erp-surface-raised); border: 1px solid var(--erp-border-strong); color: var(--erp-text) !important;
        padding: 6px 14px; border-radius: 6px; font-size: 12px; font-weight: 600; cursor: pointer; height: 34px;
    }
</style>

<div class="main-content mc-rep-wrap">
    <div class="mc-rep-head">
        <div>
            <h1 class="mc-rep-title">Rope &amp; Strand Machine Master</h1>
            <div class="mc-rep-sub">All winding, stranding, rope closing &amp; spooling machines with dia ranges, bobbins &amp; constructions</div>
        </div>
        <div class="mc-rep-actions">
            <a class="iso-link-btn" href="<?php echo base_url() . 'index.php/Iso/qms_machine_labels'; ?>" target="_blank" title="Open Printable Machine Board Labels">&#128424; Machine Labels</a>
            <a class="mc-act-btn" href="<?php echo base_url() . 'index.php/Welcome/home?Maintenance/list_breakdown'; ?>">
                <i class="i-Wrench"></i> Breakdown Register
            </a>
            <button type="button" class="mc-act-btn excel" onClick="fun_export_xls();">
                <i class="i-File-Excel"></i> Export Excel
            </button>
            <a class="mc-act-btn primary" href="<?php echo base_url() . 'index.php/Welcome/home?Machine/add'; ?>">
                <i class="i-Add"></i> + Add New Machine
            </a>
        </div>
    </div>

    <div class="mc-filter-card">
        <div class="form-row align-items-end">
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="mc-f-lbl">Department</label>
                <select class="form-control" id="dept">
                    <option value="">All Departments</option>
                    <?php foreach ($dept as $d) { ?>
                        <option value="<?php echo $d['department_id']; ?>"><?php echo htmlspecialchars($d['name']); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="mc-f-lbl">Process Stage</label>
                <select class="form-control" id="process_stage">
                    <option value="">All Stages</option>
                    <?php foreach ($process_stages as $ps) { ?>
                        <option value="<?php echo htmlspecialchars($ps); ?>"><?php echo htmlspecialchars($ps); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="mc-f-lbl">Machine Type</label>
                <select class="form-control" id="type">
                    <option value="">All Types</option>
                    <?php foreach ($machine_types as $mt) { ?>
                        <option value="<?php echo htmlspecialchars($mt); ?>"><?php echo htmlspecialchars($mt); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="mc-f-lbl">Search (M/C / Construction)</label>
                <input type="text" class="form-control mc-enter-search" id="name" placeholder="STR-01, 1x19, 7x7...">
            </div>
            <div class="col-md-1 col-sm-6 mb-2">
                <label class="mc-f-lbl">Status</label>
                <select class="form-control" id="status">
                    <option value="" selected>All</option>
                    <option value="Working">Working</option>
                    <option value="Under Maintenance">Breakdown / Maint</option>
                    <option value="Idle / Standby">Idle</option>
                    <option value="Rejected">Rejected</option>
                </select>
            </div>
            <div class="col-md-1 col-sm-6 mb-2">
                <label class="mc-f-lbl">Prod. List</label>
                <select class="form-control" id="hide_status">
                    <option value="">All</option>
                    <option value="0" selected>Show</option>
                    <option value="1">Hidden</option>
                </select>
            </div>
            <div class="col-md-2 col-sm-12 mb-2 d-flex justify-content-end" style="gap:6px;">
                <button type="button" class="mc-btn-reset" id="machine_reset">Reset</button>
                <button type="button" class="mc-btn-search" id="machine_search">Search</button>
            </div>
        </div>
    </div>

    <div id="table_show">
        <?php $this->load->view('machine/show_table'); ?>
    </div>
</div>

<?php $this->load->view('js/machine_js'); ?>
