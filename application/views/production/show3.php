   

<!-- ============ Body content start ============= -->
<div class="main-content">
    <div class="breadcrumb">
        <h1>Operator-wise Efficiency / Production Report</h1>
        <ul>
            <li>Production</li>
            <li>Operator Report</li>
        </ul>
    </div>

    <!-- Filter Bar -->
    <div class="row mb-3 align-items-end" style="background:#1a2030; padding:12px 15px; border-radius:8px; margin:0 0 16px 0; border:1px solid #2d3a4a;">
        
        <div class="col-md-2">
            <label style="color:#90caf9; font-size:12px; margin-bottom:4px;">Year</label>
            <select class="form-control form-control-sm" id="year_sel3">
                <?php for($y = date('Y'); $y >= 2021; $y--): ?>
                    <option value="<?= $y ?>" <?= ($y == date('Y')) ? 'selected' : '' ?>><?= $y ?></option>
                <?php endfor; ?>
            </select>
        </div>

        <div class="col-md-2">
            <label style="color:#90caf9; font-size:12px; margin-bottom:4px;">Month</label>
            <select class="form-control form-control-sm" id="month_sel3">
                <?php
                $months = ['01'=>'January','02'=>'February','03'=>'March','04'=>'April','05'=>'May','06'=>'June',
                           '07'=>'July','08'=>'August','09'=>'September','10'=>'October','11'=>'November','12'=>'December'];
                foreach($months as $mv => $mn): ?>
                    <option value="<?= $mv ?>" <?= ($mv == date('m')) ? 'selected' : '' ?>><?= $mn ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-2">
            <label style="color:#90caf9; font-size:12px; margin-bottom:4px;">View Type</label>
            <select class="form-control form-control-sm" id="view_type3">
                <option value="EFF">Efficiency (%)</option>
                <option value="KG">Production (KG)</option>
            </select>
        </div>

        <div class="col-md-2 d-flex align-items-end">
            <button id="production_search3" class="btn btn-sm btn-primary px-4" style="background:<?php echo $this->Company->table_bg_color();?>; border-color:<?php echo $this->Company->table_bg_color();?>; color:<?php echo $this->Company->table_ft_color();?>; height:36px;">
                <i class="i-Search-1 mr-1"></i> Search
            </button>
        </div>

        <div class="col-md-4 d-flex align-items-end justify-content-end">
            <button onclick="fun_export_xls()" class="btn btn-sm btn-outline-success px-3" style="height:36px;">
                <i class="i-File-Excel mr-1"></i> Export Excel
            </button>
        </div>
    </div>

    <div class="separator-breadcrumb border-top"></div>

    <div class="row">
        <div class="col-md-12">
            <div class="card mb-4">
                <div class="card-body">
                    <div id="table_show">
                        <div class="text-center p-5" style="color:#64748b;">
                            <i class="i-Loading" style="font-size:32px;"></i>
                            <p class="mt-2">Loading report...</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div><!-- end of main-content -->

<?php $this->load->view('js/production_js');?>

<script type="text/javascript">
// Auto-load on page open with current month/year
$(document).ready(function() {
    doSearch3();
});

function doSearch3() {
    var year  = $('#year_sel3').val();
    var month = $('#month_sel3').val();
    var view_type = $('#view_type3').val();
    $('.loader').show();
    setTimeout(function() {
        jQuery.post("<?php echo base_url().'index.php/Production/list3';?>", 
        {
            year: year,
            month: month,
            view_type: view_type,
            search1: '1',
        }, 
        function(data) {
            $('#table_show').html(data);
            $('.loader').hide();
        });
    }, 100);
}

$('#production_search3').click(function() {
    doSearch3();
});
</script>
