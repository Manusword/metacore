<?php // Views: account/voucher_edit.php ?>
<div class="breadcrumb">
    <h1>Edit Voucher #<?= $voucher_id ?></h1>
    <ul>
        <li><a href="#">Account</a></li>
        <li><a href="<?= base_url('index.php/account/voucher/voucher_list') ?>">Voucher List</a></li>
        <li>Edit</li>
    </ul>
</div>
<div class="separator-breadcrumb border-top"></div>

<?php $v = $detail['voucher']; $entries = $detail['entries']; ?>

<div class="row">
    <div class="col-md-12">
        <div class="card mb-4">
            <div class="card-body">
                <div class="card-title">Edit Voucher <span class="badge badge-primary"><?= $v['voucher_no'] ?></span>
                    <span class="badge badge-<?= $v['type'] == 'Receipt' ? 'success' : ($v['type'] == 'Payment' ? 'danger' : 'warning') ?>"><?= $v['type'] ?></span>
                </div>

                <?php if ($v['status'] === 'Cancelled'): ?>
                <div class="alert alert-danger"><strong>This voucher is Cancelled.</strong> It cannot be edited.</div>
                <?php else: ?>

                <form id="form_edit_voucher">
                    <input type="hidden" name="voucher_id" value="<?= $v['id'] ?>">
                    <input type="hidden" id="edit_voucher_type" value="<?= $v['type'] ?>">

                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Voucher Date</label>
                                <input type="date" class="form-control" name="date" id="edit_voucher_date" value="<?= $v['date'] ?>" required>
                            </div>
                        </div>
                        <div class="col-md-9">
                            <div class="form-group">
                                <label>Narration</label>
                                <textarea class="form-control" name="narration" rows="2"><?= htmlspecialchars($v['narration']) ?></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive mt-3">
                        <table class="table table-bordered table-striped" id="table_edit_entries">
                            <thead>
                                <tr style="background-color: #34425A; color: white;">
                                    <th style="width: 12%;">Dr / Cr</th>
                                    <th style="width: 38%;">Ledger Account</th>
                                    <th style="width: 22%;">Amount (₹)</th>
                                    <th style="width: 10%;">Action</th>
                                </tr>
                            </thead>
                            <tbody id="tbody_edit_rows">
                                <?php foreach ($entries as $e): ?>
                                <tr>
                                    <td>
                                        <select class="form-control edit-entry-type" name="entries[][type]">
                                            <option value="Dr" <?= $e['entry_type'] == 'Dr' ? 'selected' : '' ?>>Dr (Debit)</option>
                                            <option value="Cr" <?= $e['entry_type'] == 'Cr' ? 'selected' : '' ?>>Cr (Credit)</option>
                                        </select>
                                    </td>
                                    <td>
                                        <select class="form-control edit-entry-ledger" name="entries[][ledger_id]">
                                            <?php foreach ($ledgers as $l): ?>
                                            <option value="<?= $l['id'] ?>" <?= $l['id'] == $e['ledger_id'] ? 'selected' : '' ?>><?= $l['name'] ?> (<?= $l['group_name'] ?>)</option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td><input type="number" class="form-control edit-entry-amount" name="entries[][amount]" step="0.01" min="0.01" value="<?= $e['amount'] ?>" required></td>
                                    <td><button type="button" class="btn btn-sm btn-outline-danger btn-remove-edit-row"><i class="i-Trash"></i></button></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="2" class="text-right"><strong>Total Dr:</strong></td>
                                    <td><input type="text" class="form-control" id="edit_total_dr" readonly value="0.00"></td>
                                    <td></td>
                                </tr>
                                <tr>
                                    <td colspan="2" class="text-right"><strong>Total Cr:</strong></td>
                                    <td><input type="text" class="form-control" id="edit_total_cr" readonly value="0.00"></td>
                                    <td></td>
                                </tr>
                                <tr style="background-color: #fff3cd;">
                                    <td colspan="2" class="text-right"><strong>Difference:</strong></td>
                                    <td><input type="text" class="form-control" id="edit_diff" readonly value="0.00"></td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <button type="button" class="btn btn-secondary btn-sm mb-3" id="btn_add_edit_row">
                        <i class="i-Add"></i> Add Row
                    </button>

                    <div class="row mt-3">
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-primary btn-block" id="btn_update_voucher">Update Voucher</button>
                        </div>
                        <div class="col-md-3">
                            <a href="<?= base_url('index.php/account/voucher/voucher_list') ?>" class="btn btn-secondary btn-block">Back to List</a>
                        </div>
                    </div>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
var ledgerOptions = [
    <?php foreach ($ledgers as $l): ?>
    { id: "<?= $l['id'] ?>", name: "<?= addslashes($l['name']) ?>", group_name: "<?= addslashes($l['group_name']) ?>" },
    <?php endforeach; ?>
];

function calcEditTotals() {
    var dr = 0, cr = 0;
    $('#tbody_edit_rows tr').each(function() {
        var t = $(this).find('.edit-entry-type').val();
        var a = parseFloat($(this).find('.edit-entry-amount').val()) || 0;
        if (t === 'Dr') dr += a; else cr += a;
    });
    $('#edit_total_dr').val(dr.toFixed(2));
    $('#edit_total_cr').val(cr.toFixed(2));
    var diff = Math.abs(dr - cr);
    $('#edit_diff').val(diff.toFixed(2));
    $('#edit_diff').css('color', diff < 0.001 ? 'green' : 'red');
}

$(document).on('change input', '.edit-entry-amount, .edit-entry-type', calcEditTotals);
calcEditTotals();

$(document).on('click', '.btn-remove-edit-row', function() {
    if ($('#tbody_edit_rows tr').length <= 2) { toastr.warning('Minimum 2 entries required.'); return; }
    $(this).closest('tr').remove();
    calcEditTotals();
});

$('#btn_add_edit_row').on('click', function() {
    var opts = ledgerOptions.map(l => `<option value="${l.id}">${l.name} (${l.group_name})</option>`).join('');
    var row = `<tr>
        <td><select class="form-control edit-entry-type" name="entries[][type]">
            <option value="Dr">Dr (Debit)</option><option value="Cr">Cr (Credit)</option>
        </select></td>
        <td><select class="form-control edit-entry-ledger" name="entries[][ledger_id]">${opts}</select></td>
        <td><input type="number" class="form-control edit-entry-amount" name="entries[][amount]" step="0.01" min="0.01" value="0" required></td>
        <td><button type="button" class="btn btn-sm btn-outline-danger btn-remove-edit-row"><i class="i-Trash"></i></button></td>
    </tr>`;
    $('#tbody_edit_rows').append(row);
    calcEditTotals();
});

$('#form_edit_voucher').on('submit', function(e) {
    e.preventDefault();
    var diff = Math.abs(parseFloat($('#edit_total_dr').val()) - parseFloat($('#edit_total_cr').val()));
    if (diff > 0.001) { toastr.error('Debit must equal Credit! Difference: ₹' + diff.toFixed(2)); return; }
    var data = $(this).serialize();
    // Add total amount
    data += '&amount=' + $('#edit_total_dr').val();
    $('#btn_update_voucher').prop('disabled', true).text('Updating...');
    $.post('<?= base_url("index.php/account/voucher/update") ?>', data, function(res) {
        $('#btn_update_voucher').prop('disabled', false).text('Update Voucher');
        if (res === 'Updated') {
            toastr.success('Voucher updated successfully!');
            setTimeout(function() { window.location.href = '<?= base_url("index.php/account/voucher/voucher_list") ?>'; }, 1200);
        } else {
            toastr.error(res);
        }
    });
});
</script>
