<?php
$doc_no = !empty($doc['doc_no']) ? $doc['doc_no'] : 'MCI-PROD-RWP-01';
$list   = (isset($rows) && is_array($rows)) ? $rows : array();
$tot_mtr = 0; $tot_kg = 0; $tot_scr = 0;
foreach ($list as $r) {
    $tot_mtr += floatval($r['qty_mtr'] ?? 0);
    $tot_kg  += floatval($r['consumed_kg'] ?? 0);
    $tot_scr += floatval($r['scrap_gi'] ?? 0) + floatval($r['scrap_ss'] ?? 0) + floatval($r['scrap_blk'] ?? 0);
}
?>
<div class="main-content" style="color:var(--erp-text);">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap:8px;">
        <div>
            <h2 style="margin:0; font-size:1.35rem; font-weight:800; color:var(--erp-text-strong);">&#128260; Rewinding Machine Production Entry</h2>
            <div style="font-size:12px; color:var(--erp-text-muted);">Doc No.: <strong><?php echo htmlspecialchars($doc_no); ?></strong> &bull; Total: <strong><?php echo number_format($tot_mtr); ?> mtr</strong> | <strong><?php echo number_format($tot_kg, 2); ?> kg</strong> | Scrap: <strong><?php echo number_format($tot_scr, 2); ?> kg</strong></div>
        </div>
        <a href="<?php echo base_url('index.php/Iso/qms_daily_prod_report'); ?>" target="_blank" rel="noopener" class="iso-btn iso-btn-print">&#128424; Print Daily Production Report</a>
    </div>

    <div style="background:var(--erp-surface-raised); border:1px solid var(--erp-border-strong); border-radius:10px; padding:14px; margin-bottom:14px;">
        <div style="font-size:12px; font-weight:800; color:#e37209; margin-bottom:10px;">&#10133; Add Rewinding Production Entry (Auto Consumed kg &amp; Eff %)</div>
        <form id="rwProdForm" onsubmit="return saveRwProd(event);">
            <div class="form-row">
                <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">M/C No.</label><input name="mc_no" class="form-control form-control-sm" value="R-01"></div>
                <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">Date *</label><input type="date" name="prod_date" class="form-control form-control-sm" value="<?php echo date('Y-m-d'); ?>" required></div>
                <div class="col-md-1 mb-2"><label style="font-size:11px;font-weight:700;">Shift</label><select name="shift" class="form-control form-control-sm"><option>A</option><option>B</option></select></div>
                <div class="col-md-3 mb-2"><label style="font-size:11px;font-weight:700;">Operator Name</label><input name="operator_name" class="form-control form-control-sm" placeholder="Operator name"></div>
                <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">Size (mm)</label><input name="size_mm" class="form-control form-control-sm" placeholder="e.g. 3.10"></div>
                <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">Construction</label><input name="construction" class="form-control form-control-sm" placeholder="e.g. 7x7"></div>
                <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">Grade</label><select name="grade" class="form-control form-control-sm"><option>GI</option><option>SS 304</option><option>BLK GI</option></select></div>
                <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">Wt / Mtr (g)</label><input type="number" step="0.001" id="rwp_wt" name="wt_per_mtr" class="form-control form-control-sm" value="0" oninput="calcRwProd()"></div>
                <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">Target 12 Hrs (Mtr)</label><input type="number" step="1" id="rwp_tgt" name="target_12hr" class="form-control form-control-sm" value="0" oninput="calcRwProd()"></div>
                <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">Qty Produced (Mtr) *</label><input type="number" step="1" id="rwp_qty" name="qty_mtr" class="form-control form-control-sm" value="0" oninput="calcRwProd()" required></div>
                <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">Consumed (kg)</label><input type="text" id="rwp_kg_prev" class="form-control form-control-sm" readonly style="background:var(--erp-surface-2);font-weight:700;" value="0.00"></div>
                <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">No. of Bobbins</label><input type="number" name="bobbins" class="form-control form-control-sm" value="0"></div>
                <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">Scrap GI (kg)</label><input type="number" step="0.01" name="scrap_gi" class="form-control form-control-sm" value="0"></div>
                <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">Scrap SS (kg)</label><input type="number" step="0.01" name="scrap_ss" class="form-control form-control-sm" value="0"></div>
                <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">Scrap BLK GI (kg)</label><input type="number" step="0.01" name="scrap_blk" class="form-control form-control-sm" value="0"></div>
                <div class="col-md-3 mb-2"><label style="font-size:11px;font-weight:700;">Remarks</label><input name="remarks" class="form-control form-control-sm" placeholder="e.g. 05-Bobbin"></div>
                <div class="col-md-3 mb-2 d-flex align-items-end"><button type="submit" class="iso-btn iso-btn-primary w-100">&#128190; Save Entry</button></div>
            </div>
        </form>
    </div>

    <div style="background:var(--erp-surface-raised); border:1px solid var(--erp-border-strong); border-radius:10px; padding:12px;">
        <div class="table-responsive">
            <table class="table table-sm table-bordered mb-0" style="font-size:11.5px;">
                <thead style="background:var(--erp-surface-2);">
                    <tr>
                        <th>M/C</th><th>Date</th><th>Shift</th><th>Operator</th><th>Size</th><th>Const.</th>
                        <th>Grade</th><th>Wt/Mtr</th><th>Qty (Mtr)</th><th>Cons. (kg)</th><th>Eff %</th>
                        <th>Bobbins</th><th>Scrap (GI/SS/BLK)</th><th>Remarks</th><th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($list)): ?>
                    <tr><td colspan="15" class="text-center text-muted py-3">No rewinding production entries yet. Add your first entry above!</td></tr>
                <?php else: foreach ($list as $r): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($r['mc_no']); ?></strong></td>
                        <td><?php echo !empty($r['prod_date']) ? date('d-m-Y', strtotime($r['prod_date'])) : ''; ?></td>
                        <td class="text-center"><?php echo htmlspecialchars($r['shift']); ?></td>
                        <td><?php echo htmlspecialchars($r['operator_name']); ?></td>
                        <td class="text-center"><?php echo htmlspecialchars($r['size_mm']); ?></td>
                        <td class="text-center"><?php echo htmlspecialchars($r['construction']); ?></td>
                        <td class="text-center"><?php echo htmlspecialchars($r['grade']); ?></td>
                        <td class="text-right"><?php echo number_format(floatval($r['wt_per_mtr']), 1); ?></td>
                        <td class="text-right"><strong><?php echo number_format(floatval($r['qty_mtr'])); ?></strong></td>
                        <td class="text-right"><strong><?php echo number_format(floatval($r['consumed_kg']), 2); ?></strong></td>
                        <td class="text-right"><?php echo number_format(floatval($r['eff_pct']), 1); ?>%</td>
                        <td class="text-center"><?php echo intval($r['bobbins']); ?></td>
                        <td class="text-center"><?php echo floatval($r['scrap_gi']).' / '.floatval($r['scrap_ss']).' / '.floatval($r['scrap_blk']); ?></td>
                        <td><?php echo htmlspecialchars($r['remarks']); ?></td>
                        <td class="text-center"><button type="button" class="iso-btn iso-btn-sm iso-btn-del" onclick="delRwProd(<?php echo intval($r['id']); ?>)">&#128465;</button></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<script>
function calcRwProd(){
    var wt = parseFloat($('#rwp_wt').val()) || 0;
    var qty = parseFloat($('#rwp_qty').val()) || 0;
    $('#rwp_kg_prev').val(((qty * wt) / 1000).toFixed(2));
}
function saveRwProd(e){
    e.preventDefault();
    $.post('<?php echo base_url('index.php/Iso/save_rewinding_prod'); ?>', $('#rwProdForm').serialize(), function(r){
        if(r && r.status==='success'){ loadPage('Iso/rewinding_production'); }
        else { alert('Error saving entry.'); }
    }, 'json');
    return false;
}
function delRwProd(id){
    if(!confirm('Delete this rewinding production entry?')) return;
    $.post('<?php echo base_url('index.php/Iso/delete_rewinding_prod'); ?>', {id:id}, function(){ loadPage('Iso/rewinding_production'); }, 'json');
}
</script>
