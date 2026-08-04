<?php // Views: account/voucher_list.php ?>
<div class="breadcrumb">
    <h1>Voucher List</h1>
    <ul>
        <li><a href="#">Account</a></li>
        <li>Voucher List</li>
    </ul>
</div>
<div class="separator-breadcrumb border-top"></div>

<div class="row">
    <!-- Filter Card -->
    <div class="col-md-12 mb-4">
        <div class="card">
            <div class="card-body">
                <form id="form_filter_vouchers">
                    <div class="row align-items-end">
                        <div class="col-md-2">
                            <div class="form-group mb-0">
                                <label for="vlist_from_date">From Date</label>
                                <input type="date" class="form-control" id="vlist_from_date" name="from_date" value="<?= $from_date ?>" required>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group mb-0">
                                <label for="vlist_to_date">To Date</label>
                                <input type="date" class="form-control" id="vlist_to_date" name="to_date" value="<?= $to_date ?>" required>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group mb-0">
                                <label for="vlist_type">Voucher Type</label>
                                <select class="form-control" id="vlist_type" name="vtype">
                                    <option value="">All Types</option>
                                    <option value="Receipt"   <?= $vtype=='Receipt'?'selected':'' ?>>Receipt</option>
                                    <option value="Payment"   <?= $vtype=='Payment'?'selected':'' ?>>Payment</option>
                                    <option value="Contra"    <?= $vtype=='Contra'?'selected':'' ?>>Contra</option>
                                    <option value="Journal"   <?= $vtype=='Journal'?'selected':'' ?>>Journal</option>
                                    <option value="Sales"     <?= $vtype=='Sales'?'selected':'' ?>>Sales</option>
                                    <option value="Purchase"  <?= $vtype=='Purchase'?'selected':'' ?>>Purchase</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary btn-block">Filter</button>
                        </div>
                        <div class="col-md-2">
                            <a href="<?= base_url('index.php/account/voucher') ?>" class="btn btn-success btn-block">+ New Voucher</a>
                        </div>
                        <div class="col-md-2 text-right">
                            <button type="button" class="btn btn-secondary" onclick="fun_export_xls()">Export Excel</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="card mb-4">
            <div class="card-body">
                <div class="card-title">Vouchers (<?= count($vouchers) ?> records)</div>
                <div class="table-responsive">
                    <table class="table table-hover table-striped" id="printed_table">
                        <thead>
                            <tr style="background-color: #34425A; color: white;">
                                <th>#</th>
                                <th>Date</th>
                                <th>Voucher No</th>
                                <th>Type</th>
                                <th>Entries</th>
                                <th>Narration</th>
                                <th class="text-right">Amount (₹)</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($vouchers)): ?>
                                <?php $i = 1; foreach ($vouchers as $v): ?>
                                    <?php $is_cancelled = (isset($v['status']) && $v['status'] === 'Cancelled'); ?>
                                    <tr <?= $is_cancelled ? 'style="opacity:0.5; text-decoration:line-through;"' : '' ?>>
                                        <td><?= $i++ ?></td>
                                        <td><?= date('d-m-Y', strtotime($v['date'])) ?></td>
                                        <td><span class="badge badge-primary text-13"><?= $v['voucher_no'] ?></span></td>
                                        <td>
                                            <?php
                                            $type_colors = ['Receipt'=>'success','Payment'=>'danger','Contra'=>'info','Journal'=>'warning','Sales'=>'primary','Purchase'=>'secondary'];
                                            $tc = isset($type_colors[$v['type']]) ? $type_colors[$v['type']] : 'dark';
                                            ?>
                                            <span class="badge badge-<?= $tc ?> text-13"><?= $v['type'] ?></span>
                                        </td>
                                        <td style="font-size: 12px; color: #555;"><?= $v['entry_details'] ?></td>
                                        <td style="font-size: 12px;"><?= htmlspecialchars($v['narration']) ?></td>
                                        <td class="text-right" style="font-weight: bold;"><?= ind_money_format($v['total_amount'], true) ?></td>
                                        <td>
                                            <?php if ($is_cancelled): ?>
                                                <span class="badge badge-danger">Cancelled</span>
                                            <?php else: ?>
                                                <span class="badge badge-success">Active</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!$is_cancelled): ?>
                                            <div class="btn-group btn-group-sm">
                                                <?php
                                                $is_auto = (strpos($v['voucher_no'], 'SAL-') === 0 || strpos($v['voucher_no'], 'PUR-') === 0);
                                                if ($is_auto): ?>
                                                    <span style="display:inline-block; font-size:10px; padding:3px 7px; border-radius:4px; background:#1a2e3a; color:#90caf9; border:1px solid #2196f3; cursor:help;" title="Auto-generated from Dispatch/Invoice. Edit from that module.">
                                                        <i class="i-Information"></i> Edit from source
                                                    </span>
                                                <?php else: ?>
                                                    <a href="javascript:void(0)" onclick="showPage('account/voucher/edit/<?= $v['id'] ?>')" class="btn btn-outline-primary" title="Edit"><i class="i-Edit"></i></a>
                                                <?php endif; ?>
                                                <button class="btn btn-outline-warning btn-cancel-voucher" data-id="<?= $v['id'] ?>" title="Cancel"><i class="i-Close-Window"></i></button>
                                                <?php if (!$is_auto): ?>
                                                <button class="btn btn-outline-danger btn-delete-voucher" data-id="<?= $v['id'] ?>" title="Delete"><i class="i-Trash"></i></button>
                                                <?php endif; ?>
                                            </div>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="9" class="text-center">No vouchers found in this date range.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Filter form
$('#form_filter_vouchers').on('submit', function(e) {
    e.preventDefault();
    var data = $(this).serialize();
    $('.loader').show();
    $.post('<?= base_url("index.php/account/voucher/voucher_list") ?>', data, function(res) {
        $('.loader').hide();
        $('#page_show').html(res);
    });
});

// Cancel voucher
$(document).on('click', '.btn-cancel-voucher', function() {
    var id = $(this).data('id');
    if (!confirm('Cancel this voucher? It will remain in records as Cancelled.')) return;
    $.post('<?= base_url("index.php/account/voucher/cancel") ?>', { voucher_id: id }, function(res) {
        if (res === 'Cancelled') {
            toastr.success('Voucher cancelled successfully.');
            $('#form_filter_vouchers').submit();
        } else {
            toastr.error(res);
        }
    });
});

// Delete voucher
$(document).on('click', '.btn-delete-voucher', function() {
    var id = $(this).data('id');
    if (!confirm('PERMANENTLY DELETE this voucher? This cannot be undone.')) return;
    $.post('<?= base_url("index.php/account/voucher/delete") ?>', { voucher_id: id }, function(res) {
        if (res === 'Deleted') {
            toastr.success('Voucher deleted.');
            $('#form_filter_vouchers').submit();
        } else {
            toastr.error(res);
        }
    });
});

function fun_export_xls() {
    var table = document.getElementById('printed_table');
    var wb = XLSX.utils.table_to_book(table, { sheet: "Vouchers" });
    XLSX.writeFile(wb, 'voucher_list.xlsx');
}
</script>
