<div class="main-content" style="color:var(--erp-text);">
    <!-- Header Bar -->
    <div style="background:var(--erp-surface-raised); border:1px solid var(--erp-border-strong); border-radius:12px; padding:13px 16px; margin-bottom:14px; display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px;">
        <div>
            <h3 style="margin:0; font-size:1.3rem; font-weight:800; color:var(--erp-text-strong);">📋 Daily Production Detail Report</h3>
            <div style="font-size:12px; color:var(--erp-text-muted);">Date-wise shift output, machine, operator, input wire, scrap, downtime &amp; efficiency summary</div>
        </div>
        <div style="display:flex; gap:7px; align-items:center; flex-wrap:wrap;">
            <button type="button" onClick="fun_export_xls()" class="btn btn-sm btn-outline-success" style="font-weight:700;">⬇ Export Excel</button>
            <button type="button" onClick="window.print()" class="btn btn-sm btn-outline-secondary" style="font-weight:700;">🖨 Print</button>
        </div>
    </div>

    <!-- Filter Bar -->
    <div style="background:var(--erp-surface-raised); border:1px solid var(--erp-border-strong); border-radius:10px; padding:12px 14px; margin-bottom:14px; display:flex; flex-wrap:wrap; align-items:flex-end; gap:10px;">
        <div>
            <label style="font-size:11px; font-weight:700; color:var(--erp-text-muted); margin-bottom:3px; display:block;">Production Date</label>
            <input type="text" class="form-control form-control-sm" id="search_date1" name="search_date1" style="width:155px;"
                   value="<?php echo isset($search_date1) ? htmlspecialchars($search_date1) : $this->Base->change_date_dmy($search_date); ?>" required>
        </div>
        <button type="button" id="production_search2" class="btn btn-sm btn-primary" style="font-weight:700; padding:5px 18px;">🔍 Search</button>
        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="$('#search_date1').val('<?php echo date('d-m-Y'); ?>'); $('#production_search2').click();">Today</button>
        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="$('#search_date1').val('<?php echo date('d-m-Y', strtotime('-1 day')); ?>'); $('#production_search2').click();">Yesterday</button>
    </div>

    <!-- Report Card -->
    <div style="background:var(--erp-surface-raised); border:1px solid var(--erp-border-strong); border-radius:10px; padding:14px;">
        <div id="table_show">
            <?php echo $this->Productionmodel->create_production_report_on_date($search_date); ?>
        </div>
    </div>
</div>
<?php $this->load->view('js/production_js'); ?>
