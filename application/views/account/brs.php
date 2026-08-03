<?php // Views: account/brs.php ?>
<div class="breadcrumb">
    <h1>Bank Reconciliation Statement (BRS)</h1>
    <ul>
        <li><a href="#">Account</a></li>
        <li>BRS</li>
    </ul>
</div>
<div class="separator-breadcrumb border-top"></div>

<div class="row">
    <div class="col-md-12 mb-4">
        <div class="card">
            <div class="card-body">
                <form id="form_filter_brs">
                    <div class="row align-items-end">
                        <div class="col-md-3">
                            <div class="form-group mb-0">
                                <label>Select Bank Ledger</label>
                                <select class="form-control" name="ledger_id" id="brs_ledger_id" required>
                                    <option value="">— Select Ledger —</option>
                                    <?php foreach ($ledgers as $l): ?>
                                    <option value="<?= $l['id'] ?>" <?= ($ledger_id == $l['id']) ? 'selected' : '' ?>><?= $l['name'] ?> (<?= $l['group_name'] ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group mb-0">
                                <label>From Date</label>
                                <input type="date" class="form-control" name="from_date" value="<?= $from_date ?>" required>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group mb-0">
                                <label>To Date</label>
                                <input type="date" class="form-control" name="to_date" value="<?= $to_date ?>" required>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary btn-block">Load Entries</button>
                        </div>
                        <div class="col-md-3 text-right">
                            <button type="button" class="btn btn-success" onclick="fun_export_xls()">Export Excel</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php if (!empty($entries)): ?>
<?php
    $cleared = array_filter($entries, function($e) { return !empty($e['clearance_date']); });
    $uncleared = array_filter($entries, function($e) { return empty($e['clearance_date']); });
    $cleared_dr = array_sum(array_map(function($e) { return $e['entry_type']=='Dr' ? $e['amount'] : 0; }, $cleared));
    $cleared_cr = array_sum(array_map(function($e) { return $e['entry_type']=='Cr' ? $e['amount'] : 0; }, $cleared));
    $uncleared_dr = array_sum(array_map(function($e) { return $e['entry_type']=='Dr' ? $e['amount'] : 0; }, $uncleared));
    $uncleared_cr = array_sum(array_map(function($e) { return $e['entry_type']=='Cr' ? $e['amount'] : 0; }, $uncleared));
?>
<!-- Summary Cards -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card" style="border-left: 4px solid #4caf50;">
            <div class="card-body text-center py-2">
                <div style="font-size: 12px; color: #888;">Cleared Debit</div>
                <div style="font-size: 1.2rem; font-weight: bold; color: #4caf50;"><?= ind_money_format($cleared_dr, true) ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card" style="border-left: 4px solid #f44336;">
            <div class="card-body text-center py-2">
                <div style="font-size: 12px; color: #888;">Cleared Credit</div>
                <div style="font-size: 1.2rem; font-weight: bold; color: #f44336;"><?= ind_money_format($cleared_cr, true) ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card" style="border-left: 4px solid #ff9800;">
            <div class="card-body text-center py-2">
                <div style="font-size: 12px; color: #888;">Uncleared Debit</div>
                <div style="font-size: 1.2rem; font-weight: bold; color: #ff9800;"><?= ind_money_format($uncleared_dr, true) ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card" style="border-left: 4px solid #9c27b0;">
            <div class="card-body text-center py-2">
                <div style="font-size: 12px; color: #888;">Uncleared Credit</div>
                <div style="font-size: 1.2rem; font-weight: bold; color: #9c27b0;"><?= ind_money_format($uncleared_cr, true) ?></div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="card mb-4">
            <div class="card-body">
                <div class="card-title">
                    Bank Entries — Mark Cleared Transactions
                    <span class="badge badge-secondary ml-2"><?= count($entries) ?> entries</span>
                    <span class="badge badge-success ml-1">Cleared: <?= count($cleared) ?></span>
                    <span class="badge badge-warning ml-1">Uncleared: <?= count($uncleared) ?></span>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover table-striped table-bordered" id="tbl_brs">
                        <thead>
                            <tr style="background-color: #34425A; color: white;">
                                <th>#</th>
                                <th>Voucher No</th>
                                <th>Voucher Type</th>
                                <th>Date</th>
                                <th>Narration</th>
                                <th>Dr / Cr</th>
                                <th class="text-right">Amount (₹)</th>
                                <th>Clearance Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $i = 1; foreach ($entries as $e): ?>
                                <tr class="<?= !empty($e['clearance_date']) ? 'table-success' : '' ?>">
                                    <td><?= $i++ ?></td>
                                    <td><span class="badge badge-primary"><?= $e['voucher_no'] ?></span></td>
                                    <td><span class="badge badge-secondary"><?= $e['type'] ?></span></td>
                                    <td><?= date('d-m-Y', strtotime($e['date'])) ?></td>
                                    <td style="font-size: 12px;"><?= htmlspecialchars($e['narration']) ?></td>
                                    <td><span class="badge badge-<?= $e['entry_type']=='Dr'?'success':'danger' ?>"><?= $e['entry_type'] ?></span></td>
                                    <td class="text-right" style="font-weight: bold;"><?= ind_money_format($e['amount'], true) ?></td>
                                    <td>
                                        <input type="date" class="form-control form-control-sm brs-clearance-input"
                                            data-entry-id="<?= $e['entry_id'] ?>"
                                            value="<?= $e['clearance_date'] ?>"
                                            style="min-width: 130px;">
                                    </td>
                                    <td>
                                        <?php if (!empty($e['clearance_date'])): ?>
                                            <span class="badge badge-success">✓ Cleared</span>
                                        <?php else: ?>
                                            <span class="badge badge-warning">Pending</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php else: ?>
<div class="row">
    <div class="col-md-12">
        <div class="alert alert-info">Select a bank ledger and date range to load BRS entries.</div>
    </div>
</div>
<?php endif; ?>

<script>
$('#form_filter_brs').on('submit', function(e) {
    e.preventDefault();
    var data = $(this).serialize();
    $('.loader').show();
    $.post('<?= base_url("index.php/account/brs/filter") ?>', data, function(res) {
        $('.loader').hide();
        $('#page_show').html(res);
    });
});

$(document).on('change', '.brs-clearance-input', function() {
    var entry_id    = $(this).data('entry-id');
    var clearance_date = $(this).val();
    var $row = $(this).closest('tr');
    $.post('<?= base_url("index.php/account/brs/save_clearance") ?>', {
        entry_id: entry_id,
        clearance_date: clearance_date
    }, function(res) {
        if (res === 'Saved') {
            toastr.success('Clearance date saved.');
            if (clearance_date) {
                $row.addClass('table-success');
                $row.find('.badge-warning').removeClass('badge-warning').addClass('badge-success').text('✓ Cleared');
            } else {
                $row.removeClass('table-success');
                $row.find('.badge-success:last').removeClass('badge-success').addClass('badge-warning').text('Pending');
            }
        } else {
            toastr.error('Failed to save.');
        }
    });
});

function fun_export_xls() {
    var table = document.getElementById('tbl_brs');
    var wb = XLSX.utils.table_to_book(table, { sheet: "BRS" });
    XLSX.writeFile(wb, 'bank_reconciliation.xlsx');
}
</script>
