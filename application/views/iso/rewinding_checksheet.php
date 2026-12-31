<?php
$doc_no = !empty($doc['doc_no']) ? $doc['doc_no'] : 'MCI-PROD-WR-02';
$list = (isset($rows) && is_array($rows)) ? $rows : array();
?>
<div class="main-content" style="color:var(--erp-text);">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap:8px;">
        <div>
            <h2 style="margin:0; font-size:1.35rem; font-weight:800; color:var(--erp-text-strong);">&#9989; Rewinding Machine Daily Check Sheet</h2>
            <div style="font-size:12px; color:var(--erp-text-muted);">Doc No.: <strong><?php echo htmlspecialchars($doc_no); ?></strong> &bull; Daily inspection log for Traverse, Killing Plate, M/C Cleaning &amp; Killing Roll Greasing</div>
        </div>
        <div style="display:flex; gap:6px; flex-wrap:wrap;">
            <a href="<?php echo site_url('Iso/daily_shopfloor_entry'); ?>" target="_blank" rel="noopener" class="iso-btn" style="background:#16a34a;color:#fff;font-weight:800;">&#9889; Date-Wise All-Machine Entry &#8599;</a>
            <a href="<?php echo base_url('index.php/Iso/print_rewinding_check'); ?>" target="_blank" rel="noopener" class="iso-btn iso-btn-print">&#128424; Print A4 Sheet</a>
        </div>
    </div>

    <div style="background:var(--erp-surface-raised); border:1px solid var(--erp-border-strong); border-radius:10px; padding:14px; margin-bottom:14px;">
        <div style="font-size:12px; font-weight:800; color:#e37209; margin-bottom:10px;">&#10133; Add Daily Inspection Entry</div>
        <form id="rwCheckForm" onsubmit="return saveRwCheck(event);">
            <div class="form-row">
                <div class="col-md-2 mb-2">
                    <label style="font-size:11px;font-weight:700;">Date *</label>
                    <input type="date" name="check_date" class="form-control form-control-sm" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
                <div class="col-md-2 mb-2">
                    <label style="font-size:11px;font-weight:700;">Time *</label>
                    <input type="time" name="check_time" class="form-control form-control-sm" value="<?php echo date('H:i'); ?>" required>
                </div>
                <div class="col-md-2 mb-2">
                    <label style="font-size:11px;font-weight:700;">Traverse</label>
                    <select name="traverse_ok" class="form-control form-control-sm">
                        <option value="OK">OK</option><option value="Not OK">Not OK</option><option value="Adjusted">Adjusted</option>
                    </select>
                </div>
                <div class="col-md-2 mb-2">
                    <label style="font-size:11px;font-weight:700;">Killing Plate</label>
                    <select name="killing_plate" class="form-control form-control-sm">
                        <option value="OK">OK</option><option value="Not OK">Not OK</option><option value="Cleaned">Cleaned</option>
                    </select>
                </div>
                <div class="col-md-2 mb-2">
                    <label style="font-size:11px;font-weight:700;">M/C Cleaning</label>
                    <select name="mc_cleaning" class="form-control form-control-sm">
                        <option value="OK">OK</option><option value="Pending">Pending</option><option value="Done">Done</option>
                    </select>
                </div>
                <div class="col-md-2 mb-2">
                    <label style="font-size:11px;font-weight:700;">Killing Roll Greasing</label>
                    <select name="roll_greasing" class="form-control form-control-sm">
                        <option value="OK">OK</option><option value="Done">Done</option><option value="Pending">Pending</option>
                    </select>
                </div>
                <div class="col-md-3 mb-2">
                    <label style="font-size:11px;font-weight:700;">Checked By / Signature</label>
                    <input type="text" name="checked_by" class="form-control form-control-sm" placeholder="Operator / Supervisor">
                </div>
                <div class="col-md-6 mb-2">
                    <label style="font-size:11px;font-weight:700;">Remarks (optional)</label>
                    <input type="text" name="remarks" class="form-control form-control-sm" placeholder="Any adjustment or observation...">
                </div>
                <div class="col-md-3 mb-2 d-flex align-items-end">
                    <button type="submit" class="iso-btn iso-btn-primary w-100">&#128190; Save Entry</button>
                </div>
            </div>
        </form>
    </div>

    <div style="background:var(--erp-surface-raised); border:1px solid var(--erp-border-strong); border-radius:10px; padding:12px;">
        <div class="table-responsive">
            <table class="table table-sm table-bordered mb-0" style="font-size:12px;">
                <thead style="background:var(--erp-surface-2);">
                    <tr>
                        <th>#</th><th>Date</th><th>Time</th><th>Traverse</th><th>Killing Plate</th>
                        <th>M/C Cleaning</th><th>Killing Roll Greasing</th><th>Checked By</th><th>Remarks</th><th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($list)): ?>
                    <tr><td colspan="10" class="text-center text-muted py-3">No check sheet entries yet. Add your first entry above!</td></tr>
                <?php else: $i = 1; foreach ($list as $r): ?>
                    <tr>
                        <td><?php echo $i++; ?></td>
                        <td><strong><?php echo !empty($r['check_date']) ? date('d-m-Y', strtotime($r['check_date'])) : ''; ?></strong></td>
                        <td><?php echo htmlspecialchars($r['check_time']); ?></td>
                        <td><span class="iso-pill <?php echo $r['traverse_ok']==='Not OK'?'iso-pill-err':'iso-pill-ok'; ?>"><?php echo htmlspecialchars($r['traverse_ok']); ?></span></td>
                        <td><span class="iso-pill <?php echo $r['killing_plate']==='Not OK'?'iso-pill-err':'iso-pill-ok'; ?>"><?php echo htmlspecialchars($r['killing_plate']); ?></span></td>
                        <td><span class="iso-pill <?php echo $r['mc_cleaning']==='Pending'?'iso-pill-warn':'iso-pill-ok'; ?>"><?php echo htmlspecialchars($r['mc_cleaning']); ?></span></td>
                        <td><span class="iso-pill <?php echo $r['roll_greasing']==='Pending'?'iso-pill-warn':'iso-pill-ok'; ?>"><?php echo htmlspecialchars($r['roll_greasing']); ?></span></td>
                        <td><?php echo htmlspecialchars($r['checked_by']); ?></td>
                        <td><?php echo htmlspecialchars($r['remarks']); ?></td>
                        <td class="text-center">
                            <button type="button" class="iso-btn iso-btn-sm iso-btn-del" onclick="delRwCheck(<?php echo intval($r['id']); ?>)">&#128465;</button>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<script>
function saveRwCheck(e){
    e.preventDefault();
    $.post('<?php echo base_url('index.php/Iso/save_rewinding_check'); ?>', $('#rwCheckForm').serialize(), function(r){
        if(r && r.status==='success'){ loadPage('Iso/rewinding_checksheet'); }
        else { alert('Error saving entry.'); }
    }, 'json');
    return false;
}
function delRwCheck(id){
    if(!confirm('Delete this check sheet entry?')) return;
    $.post('<?php echo base_url('index.php/Iso/delete_rewinding_check'); ?>', {id:id}, function(){ loadPage('Iso/rewinding_checksheet'); }, 'json');
}
</script>
