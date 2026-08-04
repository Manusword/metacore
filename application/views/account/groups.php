<div class="breadcrumb">
    <h1>Account Groups</h1>
    <ul>
        <li><a href="#">Account</a></li>
        <li>Groups</li>
    </ul>
</div>
<div class="separator-breadcrumb border-top"></div>

<div class="row">
    <!-- Add Group Form -->
    <div class="col-md-4">
        <div class="card mb-4">
            <div class="card-body">
                <div class="card-title">Create Account Group</div>
                <form id="form_create_group">
                    <div class="form-group">
                        <label for="group_name">Group Name</label>
                        <input type="text" class="form-control" id="group_name" name="name" required placeholder="e.g. Indirect Expenses" autocomplete="off">
                    </div>
                    <div class="form-group">
                        <label for="parent_id">Parent Group (Under)</label>
                        <select class="form-control" id="parent_id" name="parent_id">
                            <option value="">-- Primary Group --</option>
                            <?php foreach ($groups as $g): ?>
                                <option value="<?= $g['id'] ?>"><?= $g['name'] ?> (<?= $g['type'] ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="group_type">Group Type</label>
                        <select class="form-control" id="group_type" name="type" required>
                            <option value="Asset">Asset</option>
                            <option value="Liability">Liability</option>
                            <option value="Income">Income</option>
                            <option value="Expense">Expense</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">Save Group</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Groups List Table -->
    <div class="col-md-8">
        <div class="card mb-4">
            <div class="card-body">
                <div class="card-title">Account Groups List</div>
                <div class="table-responsive" style="max-height: 500px; overflow-y: auto;">
                    <table class="table table-hover table-striped">
                        <thead>
                            <tr style="background-color: #34425A; color: white;">
                                <th>#</th>
                                <th>Group Name</th>
                                <th>Parent Group</th>
                                <th>Nature / Type</th>
                                <th>System Group</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $type_badge = ['Asset'=>'badge-info','Liability'=>'badge-danger','Income'=>'badge-success','Expense'=>'badge-warning'];
                            $i = 1; foreach ($groups as $g): ?>
                                <tr>
                                    <td><?= $i++ ?></td>
                                    <td style="font-weight: bold;"><?= $g['name'] ?></td>
                                    <td><?= $g['parent_name'] ? $g['parent_name'] : '<span class="text-muted">Primary</span>' ?></td>
                                    <td>
                                        <?php $tb = isset($type_badge[$g['type']]) ? $type_badge[$g['type']] : 'badge-secondary'; ?>
                                        <span class="badge <?= $tb ?> text-12"><?= $g['type'] ?></span>
                                    </td>
                                    <td>
                                        <?php if ($g['system_group']): ?>
                                            <span class="badge badge-success">Yes</span>
                                        <?php else: ?>
                                            <span class="badge badge-secondary">No</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!$g['system_group']): ?>
                                            <button class="btn btn-outline-primary btn-sm btn-edit-group"
                                                data-id="<?= $g['id'] ?>"
                                                data-name="<?= htmlspecialchars($g['name']) ?>"
                                                data-parent="<?= $g['parent_id'] ?>"
                                                data-type="<?= $g['type'] ?>" title="Edit">
                                                <i class="i-Edit"></i>
                                            </button>
                                        <?php else: ?>
                                            <span class="text-muted" style="font-size:11px;">System</span>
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

<!-- Edit Group Modal -->
<div class="modal fade" id="modal_edit_group" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header" style="background:#34425A;color:white;">
                <h5 class="modal-title">Edit Account Group</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <form id="form_edit_group">
                    <input type="hidden" id="edit_group_id" name="id">
                    <div class="form-group">
                        <label>Group Name</label>
                        <input type="text" class="form-control" id="edit_group_name" name="name" required>
                    </div>
                    <div class="form-group">
                        <label>Parent Group (Under)</label>
                        <select class="form-control" id="edit_parent_id" name="parent_id">
                            <option value="">-- Primary Group --</option>
                            <?php foreach ($groups as $g): ?>
                                <option value="<?= $g['id'] ?>"><?= $g['name'] ?> (<?= $g['type'] ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Group Type</label>
                        <select class="form-control" id="edit_group_type" name="type" required>
                            <option value="Asset">Asset</option>
                            <option value="Liability">Liability</option>
                            <option value="Income">Income</option>
                            <option value="Expense">Expense</option>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="btn_save_edit_group">Save Changes</button>
            </div>
        </div>
    </div>
</div>

<script>
    $('#form_create_group').on('submit', function(e) {
        e.preventDefault();
        var data = $(this).serialize();
        $('.loader').show();
        $.post('<?= base_url("index.php/account/groups/save") ?>', data, function(res) {
            $('.loader').hide();
            if(res.trim() == 'Save') {
                fun_message('success', 'Group Created', 'Account Group successfully created.', 'toast-bottom-right');
                showPage('account/groups');
            } else {
                fun_message('error', 'Error', res, 'toast-bottom-right');
            }
        });
    });

    // Open edit modal
    $(document).on('click', '.btn-edit-group', function() {
        $('#edit_group_id').val($(this).data('id'));
        $('#edit_group_name').val($(this).data('name'));
        $('#edit_parent_id').val($(this).data('parent'));
        $('#edit_group_type').val($(this).data('type'));
        $('#modal_edit_group').modal('show');
    });

    // Save edit
    $('#btn_save_edit_group').on('click', function() {
        var data = $('#form_edit_group').serialize();
        $('.loader').show();
        $.post('<?= base_url("index.php/account/groups/update") ?>', data, function(res) {
            $('.loader').hide();
            $('#modal_edit_group').modal('hide');
            if(res.trim() == 'Updated') {
                fun_message('success', 'Updated', 'Account Group updated successfully.', 'toast-bottom-right');
                showPage('account/groups');
            } else {
                fun_message('error', 'Error', res, 'toast-bottom-right');
            }
        });
    });
</script>
