<?php // Views: account/gst_reports.php ?>
<div class="breadcrumb">
    <h1>GST Reports (GSTR-1 Summary)</h1>
    <ul>
        <li><a href="#">Account</a></li>
        <li>GST Reports</li>
    </ul>
</div>
<div class="separator-breadcrumb border-top"></div>

<div class="row">
    <div class="col-md-12 mb-4">
        <div class="card">
            <div class="card-body">
                <form id="form_filter_gst">
                    <div class="row align-items-end">
                        <div class="col-md-3">
                            <div class="form-group mb-0">
                                <label>From Date</label>
                                <input type="date" class="form-control" name="from_date" value="<?= $from_date ?>" required>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group mb-0">
                                <label>To Date</label>
                                <input type="date" class="form-control" name="to_date" value="<?= $to_date ?>" required>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary btn-block">Generate Report</button>
                        </div>
                        <div class="col-md-2">
                            <button type="button" class="btn btn-success" onclick="fun_export_xls('tbl_b2b','gst_b2b.xlsx')">Export B2B</button>
                        </div>
                        <div class="col-md-2">
                            <button type="button" class="btn btn-info" onclick="fun_export_xls('tbl_hsn','gst_hsn.xlsx')">Export HSN</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- GSTR-1 B2B Summary -->
<div class="row">
    <div class="col-md-12">
        <div class="card mb-4">
            <div class="card-body">
                <div class="card-title">
                    <i class="i-File-Clipboard-File--Text"></i>
                    GSTR-1 B2B Invoices (Outward Sales with GSTIN Customers)
                    <span class="badge badge-primary ml-2"><?= count($b2b) ?> records</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover table-striped table-bordered" id="tbl_b2b">
                        <thead>
                            <tr style="background-color: #34425A; color: white;">
                                <th>#</th>
                                <th>Customer Name</th>
                                <th>GSTIN</th>
                                <th>Place of Supply</th>
                                <th>Invoice Date</th>
                                <th>HSN Code</th>
                                <th class="text-right"># Invoices</th>
                                <th class="text-right">Taxable Value (₹)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($b2b)): ?>
                                <?php $i = 1; $tv = 0; foreach ($b2b as $r): ?>
                                    <?php $tv += $r['taxable_value']; ?>
                                    <tr>
                                        <td><?= $i++ ?></td>
                                        <td><?= htmlspecialchars($r['customer_name']) ?></td>
                                        <td><code><?= $r['customer_gstin'] ?: '—' ?></code></td>
                                        <td><?= $r['place_of_supply'] ?></td>
                                        <td><?= date('d-m-Y', strtotime($r['invoice_date'])) ?></td>
                                        <td><?= $r['hsn_code'] ?></td>
                                        <td class="text-right"><?= $r['invoice_count'] ?></td>
                                        <td class="text-right" style="font-weight:bold;"><?= ind_money_format($r['taxable_value'], true) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <tr style="background-color: #34425A; color: white; font-weight: bold;">
                                    <td colspan="7" class="text-right">Total Taxable Value:</td>
                                    <td class="text-right"><?= ind_money_format($tv, true) ?></td>
                                </tr>
                            <?php else: ?>
                                <tr><td colspan="8" class="text-center">No sales data found for this period.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- HSN Summary -->
<div class="row">
    <div class="col-md-12">
        <div class="card mb-4">
            <div class="card-body">
                <div class="card-title">
                    <i class="i-Tag-5"></i>
                    HSN / SAC Wise Summary
                    <span class="badge badge-info ml-2"><?= count($hsn) ?> HSN codes</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover table-striped table-bordered" id="tbl_hsn">
                        <thead>
                            <tr style="background-color: #1a3a5c; color: white;">
                                <th>#</th>
                                <th>HSN Code</th>
                                <th class="text-right">No. of Invoices</th>
                                <th class="text-right">Total Qty</th>
                                <th class="text-right">Taxable Value (₹)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($hsn)): ?>
                                <?php $i = 1; $htv = 0; foreach ($hsn as $h): ?>
                                    <?php $htv += $h['taxable_value']; ?>
                                    <tr>
                                        <td><?= $i++ ?></td>
                                        <td><strong><?= $h['hsn_code'] ?></strong></td>
                                        <td class="text-right"><?= $h['no_of_invoices'] ?></td>
                                        <td class="text-right"><?= number_format($h['total_qty'], 3) ?></td>
                                        <td class="text-right" style="font-weight:bold;"><?= ind_money_format($h['taxable_value'], true) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <tr style="background-color: #1a3a5c; color: white; font-weight: bold;">
                                    <td colspan="4" class="text-right">Total Taxable Value:</td>
                                    <td class="text-right"><?= ind_money_format($htv, true) ?></td>
                                </tr>
                            <?php else: ?>
                                <tr><td colspan="5" class="text-center">No HSN data found for this period.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
$('#form_filter_gst').on('submit', function(e) {
    e.preventDefault();
    var data = $(this).serialize();
    $('.loader').show();
    $.post('<?= base_url("index.php/account/gst_reports/gstr1") ?>', data, function(res) {
        $('.loader').hide();
        $('#page_show').html(res);
    });
});

function fun_export_xls(tableId, fileName) {
    var table = document.getElementById(tableId);
    var wb = XLSX.utils.table_to_book(table, { sheet: "GST" });
    XLSX.writeFile(wb, fileName);
}
</script>
