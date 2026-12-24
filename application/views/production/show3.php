<div class="main-content" style="color:var(--erp-text);">
    <!-- Header Bar -->
    <div style="background:var(--erp-surface-raised); border:1px solid var(--erp-border-strong); border-radius:12px; padding:13px 16px; margin-bottom:14px; display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px;">
        <div>
            <h3 style="margin:0; font-size:1.3rem; font-weight:800; color:var(--erp-text-strong);">👷 Operator-Wise Efficiency &amp; Output Matrix</h3>
            <div style="font-size:12px; color:var(--erp-text-muted);">Monthly day-by-day (01–31) operator efficiency (%) &amp; production output (Kg) report</div>
        </div>
        <div style="display:flex; gap:7px; align-items:center; flex-wrap:wrap;">
            <button type="button" onclick="fun_export_xls()" class="btn btn-sm btn-outline-success" style="font-weight:700;">⬇ Export Excel</button>
            <button type="button" onclick="window.print()" class="btn btn-sm btn-outline-secondary" style="font-weight:700;">🖨 Print</button>
        </div>
    </div>

    <!-- Filter Bar (Theme-Aware Light & Dark) -->
    <div style="background:var(--erp-surface-raised); border:1px solid var(--erp-border-strong); border-radius:10px; padding:12px 14px; margin-bottom:14px; display:flex; flex-wrap:wrap; align-items:flex-end; gap:10px;">
        <div>
            <label style="font-size:11px; font-weight:700; color:var(--erp-text-muted); margin-bottom:3px; display:block;">Year</label>
            <select class="form-control form-control-sm" id="year_sel3" style="width:110px;">
                <?php for ($y = intval(date('Y')); $y >= 2022; $y--): ?>
                    <option value="<?php echo $y; ?>" <?php echo ($y == intval($year)) ? 'selected' : ''; ?>><?php echo $y; ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <div>
            <label style="font-size:11px; font-weight:700; color:var(--erp-text-muted); margin-bottom:3px; display:block;">Month</label>
            <select class="form-control form-control-sm" id="month_sel3" style="width:140px;">
                <?php
                $months = array('01'=>'January','02'=>'February','03'=>'March','04'=>'April','05'=>'May','06'=>'June',
                                '07'=>'July','08'=>'August','09'=>'September','10'=>'October','11'=>'November','12'=>'December');
                $sel_m = intval($month) > 0 ? intval($month) : intval(date('m'));
                foreach ($months as $mv => $mn): ?>
                    <option value="<?php echo $mv; ?>" <?php echo (intval($mv) === $sel_m) ? 'selected' : ''; ?>><?php echo $mn; ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label style="font-size:11px; font-weight:700; color:var(--erp-text-muted); margin-bottom:3px; display:block;">Metric</label>
            <select class="form-control form-control-sm" id="view_type3" style="width:155px;">
                <option value="EFF" <?php echo ($view_type === 'EFF') ? 'selected' : ''; ?>>Efficiency (%)</option>
                <option value="KG" <?php echo ($view_type === 'KG') ? 'selected' : ''; ?>>Production (Kg)</option>
            </select>
        </div>
        <button type="button" id="production_search3" class="btn btn-sm btn-primary" style="font-weight:700; padding:5px 18px;">🔍 Search</button>
    </div>

    <!-- Report Card -->
    <div style="background:var(--erp-surface-raised); border:1px solid var(--erp-border-strong); border-radius:10px; padding:14px;">
        <div id="table_show">
            <div class="text-center p-4" style="color:var(--erp-text-muted);">Loading operator report...</div>
        </div>
    </div>
</div>

<?php $this->load->view('js/production_js'); ?>
<script type="text/javascript">
$(document).ready(function() { doSearch3(); });
function doSearch3() {
    $('.loader').show();
    jQuery.post("<?php echo base_url('index.php/Production/list3'); ?>", {
        year: $('#year_sel3').val(),
        month: $('#month_sel3').val(),
        view_type: $('#view_type3').val(),
        search1: '1'
    }, function(data) {
        $('#table_show').html(data);
        $('.loader').hide();
    });
}
$('#production_search3').click(function() { doSearch3(); });
</script>
