<div class="breadcrumb">
    <h1>Account Ledgers</h1>
    <ul>
        <li><a href="#">Account</a></li>
        <li>Ledgers</li>
    </ul>
</div>
<div class="separator-breadcrumb border-top"></div>

<div class="row">
    <!-- Add Ledger Form -->
    <div class="col-md-4">
        <div class="card mb-4">
            <div class="card-body">
                <div class="card-title">Create Account Ledger</div>
                <form id="form_create_ledger">
                    <div class="form-group">
                        <label for="ledger_name">Ledger Name</label>
                        <input type="text" class="form-control" id="ledger_name" name="name" required placeholder="e.g. SBI Bank Account" autocomplete="off">
                    </div>
                    <div class="form-group">
                        <label for="group_id">Under Group</label>
                        <select class="form-control" id="group_id" name="group_id" required>
                            <option value="">-- Select Group --</option>
                            <?php foreach ($groups as $g): ?>
                                <option value="<?= $g['id'] ?>"><?= $g['name'] ?> (<?= $g['type'] ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-7">
                            <div class="form-group">
                                <label for="opening_balance">Opening Balance</label>
                                <input type="number" step="0.01" class="form-control" id="opening_balance" name="opening_balance" value="0.00">
                            </div>
                        </div>
                        <div class="col-md-5">
                            <div class="form-group">
                                <label for="opening_type">Type</label>
                                <select class="form-control" id="opening_type" name="opening_type">
                                    <option value="Dr">Debit (Dr)</option>
                                    <option value="Cr">Credit (Cr)</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="description">Description/Notes</label>
                        <textarea class="form-control" id="description" name="description" rows="2" placeholder="Account details, account number etc."></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">Save Ledger</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Ledgers List Table -->
    <div class="col-md-8">
        <div class="card mb-4">
            <div class="card-body">
                <div class="card-title">Account Ledgers List</div>
                <div class="table-responsive" style="max-height: 500px; overflow-y: auto;">
                    <table class="table table-hover table-striped">
                        <thead>
                            <tr style="background-color: #34425A; color: white;">
                                <th>#</th>
                                <th>Ledger Name</th>
                                <th>Group (Under)</th>
                                <th>Opening Balance</th>
                                <th>Description</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $gt_badge = ['Asset'=>'badge-info','Liability'=>'badge-danger','Income'=>'badge-success','Expense'=>'badge-warning'];
                            $i = 1; foreach ($ledgers as $l): ?>
                                <tr>
                                    <td><?= $i++ ?></td>
                                    <td style="font-weight: bold;"><?= $l['name'] ?></td>
                                    <td>
                                        <?php $gbt = isset($gt_badge[$l['group_type']]) ? $gt_badge[$l['group_type']] : 'badge-secondary'; ?>
                                        <span class="badge <?= $gbt ?>"><?= $l['group_name'] ?></span>
                                    </td>
                                    <td style="font-weight: 500;">
                                        <?= ind_money_format($l['opening_balance'], true) ?> 
                                        <span class="text-small text-muted"><?= $l['opening_type'] ?></span>
                                    </td>
                                    <td style="font-size: 13px;"><?= $l['description'] ?></td>
                                    <td>
                                        <?php if (empty($l['customer_id']) && empty($l['supplier_id'])): ?>
                                            <button class="btn btn-outline-primary btn-sm btn-edit-ledger"
                                                data-id="<?= $l['id'] ?>"
                                                data-name="<?= htmlspecialchars($l['name']) ?>"
                                                data-group="<?= $l['group_id'] ?>"
                                                data-ob="<?= $l['opening_balance'] ?>"
                                                data-obtype="<?= $l['opening_type'] ?>"
                                                data-desc="<?= htmlspecialchars($l['description']) ?>" title="Edit">
                                                <i class="i-Edit"></i>
                                            </button>
                                        <?php else: ?>
                                            <span class="text-muted" style="font-size:11px;">Auto</span>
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

<!-- Edit Ledger Modal -->
<div class="modal fade" id="modal_edit_ledger" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header" style="background:#34425A;color:white;">
                <h5 class="modal-title">Edit Account Ledger</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <form id="form_edit_ledger">
                    <input type="hidden" id="edit_ledger_id" name="id">
                    <div class="form-group">
                        <label>Ledger Name</label>
                        <input type="text" class="form-control" id="edit_ledger_name" name="name" required>
                    </div>
                    <div class="form-group">
                        <label>Under Group</label>
                        <select class="form-control" id="edit_ledger_group" name="group_id" required>
                            <?php foreach ($groups as $g): ?>
                                <option value="<?= $g['id'] ?>"><?= $g['name'] ?> (<?= $g['type'] ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-7">
                            <div class="form-group">
                                <label>Opening Balance</label>
                                <input type="number" step="0.01" class="form-control" id="edit_ledger_ob" name="opening_balance">
                            </div>
                        </div>
                        <div class="col-md-5">
                            <div class="form-group">
                                <label>Type</label>
                                <select class="form-control" id="edit_ledger_obtype" name="opening_type">
                                    <option value="Dr">Debit (Dr)</option>
                                    <option value="Cr">Credit (Cr)</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Description/Notes</label>
                        <textarea class="form-control" id="edit_ledger_desc" name="description" rows="2"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="btn_save_edit_ledger">Save Changes</button>
            </div>
        </div>
    </div>
</div>

<script>
    $('#form_create_ledger').on('submit', function(e) {
        e.preventDefault();
        var data = $(this).serialize();
        $('.loader').show();
        $.post('<?= base_url("index.php/account/ledgers/save") ?>', data, function(res) {
            $('.loader').hide();
            if(res.trim() == 'Save') {
                fun_message('success', 'Ledger Created', 'Account Ledger successfully created.', 'toast-bottom-right');
                showPage('account/ledgers');
            } else {
                fun_message('error', 'Error', res, 'toast-bottom-right');
            }
        });
    });

    // Open edit modal
    $(document).on('click', '.btn-edit-ledger', function() {
        var btn = $(this);
        $('#edit_ledger_id').val(btn.data('id'));
        $('#edit_ledger_name').val(btn.data('name'));
        $('#edit_ledger_group').val(btn.data('group'));
        $('#edit_ledger_ob').val(btn.data('ob'));
        $('#edit_ledger_obtype').val(btn.data('obtype'));
        $('#edit_ledger_desc').val(btn.data('desc'));
        $('#modal_edit_ledger').modal('show');
    });

    // Save edit
    $('#btn_save_edit_ledger').on('click', function() {
        var data = $('#form_edit_ledger').serialize();
        $('.loader').show();
        $.post('<?= base_url("index.php/account/ledgers/update") ?>', data, function(res) {
            $('.loader').hide();
            $('#modal_edit_ledger').modal('hide');
            if(res.trim() == 'Updated') {
                fun_message('success', 'Updated', 'Ledger updated successfully.', 'toast-bottom-right');
                showPage('account/ledgers');
            } else {
                fun_message('error', 'Error', res, 'toast-bottom-right');
            }
        });
    });
</script>
