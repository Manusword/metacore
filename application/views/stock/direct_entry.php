<?php
$rec = (!empty($res2) && isset($res2[0])) ? $res2[0] : array();
$stock_id = !empty($rec['stock_id']) ? intval($rec['stock_id']) : 0;
$cur_dept = !empty($rec['stock_dept']) ? strtoupper(trim((string)$rec['stock_dept'])) : 'WIP';
$cur_pid  = !empty($rec['product_id']) ? intval($rec['product_id']) : 0;
$cur_spec = !empty($rec['spec_label']) ? trim((string)$rec['spec_label']) : '';
if ($cur_spec === '' && $cur_pid > 0) {
    $p_det = $this->db->select('name')->get_where('product', array('product_id' => $cur_pid))->row_array();
    if (!empty($p_det['name'])) $cur_spec = $p_det['name'];
}
$cur_pack  = !empty($rec['spool_coil']) ? trim((string)$rec['spool_coil']) : ($cur_dept === 'FG' ? 'Wooden Reel' : 'Bobbin');
$cur_size  = isset($rec['size']) ? trim((string)$rec['size']) : '';
$cur_dia   = isset($rec['dia']) ? trim((string)$rec['dia']) : $cur_size;
$cur_grade = !empty($rec['grade_id']) ? intval($rec['grade_id']) : 0;
$cur_coils = isset($rec['no_of_coils']) ? max(0, intval($rec['no_of_coils'])) : 0;
$cur_wt    = isset($rec['weight']) ? max(0, floatval($rec['weight'])) : 0;
$cur_unit  = !empty($rec['unit']) ? intval($rec['unit']) : 1;
$products_list = (isset($products) && is_array($products)) ? $products : array();
$packs = array('Wooden Reel', 'Reel', 'Spool', 'Bobbin', 'Coil', 'Bundle');
if ($cur_pack !== '' && !in_array($cur_pack, $packs, true)) $packs[] = $cur_pack;
?>

<style>
    .dse-wrap { color: var(--erp-text); max-width: 780px; margin: 0 auto; }
    .dse-head {
        display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;
        margin-bottom: 16px; padding-bottom: 12px; border-bottom: 1px solid var(--erp-border);
    }
    .dse-title { margin: 0; font-size: 20px; font-weight: 800; color: var(--erp-text-strong); }
    .dse-sub { font-size: 12px; color: var(--erp-text-muted); margin-top: 2px; }
    .dse-card {
        background: var(--erp-surface-raised); border: 1px solid var(--erp-border);
        border-radius: 12px; padding: 20px 22px; box-shadow: var(--erp-shadow);
    }
    .dse-card label { font-size: 12px; font-weight: 700; color: var(--erp-text-label); margin-bottom: 5px; display: block; }
    .dse-btn {
        display: inline-flex; align-items: center; gap: 6px; padding: 8px 18px;
        border-radius: 7px; font-size: 13px; font-weight: 700; cursor: pointer;
        border: 1px solid var(--erp-border-strong); background: var(--erp-surface-2);
        color: var(--erp-text-strong) !important; text-decoration: none !important;
    }
    .dse-btn:hover { border-color: #e37209; color: var(--erp-accent-text) !important; }
    .dse-btn.primary { background: #e37209 !important; border-color: #e37209 !important; color: #ffffff !important; }
    .dse-btn.primary:hover { background: #c96205 !important; border-color: #c96205 !important; color: #ffffff !important; }
    .dse-prod-dd { position: relative; }
    .dse-prod-menu {
        display: none; position: absolute; left: 0; right: 0; top: 100%; z-index: 1060;
        max-height: 230px; overflow-y: auto; margin-top: 3px;
        background: var(--erp-surface-raised); border: 1px solid var(--erp-border-strong);
        border-radius: 8px; box-shadow: 0 12px 28px rgba(0,0,0,0.3);
    }
    .dse-prod-item {
        padding: 7px 11px; cursor: pointer; font-size: 12.5px;
        border-bottom: 1px solid var(--erp-border-soft); color: var(--erp-text-strong);
        display: flex; align-items: center; justify-content: space-between; gap: 8px;
    }
    .dse-prod-item:hover { background: rgba(227,114,9,0.14); color: var(--erp-accent-text); }
    .dse-prod-item small { color: var(--erp-text-muted); font-size: 11px; }
</style>

<div class="main-content dse-wrap">
    <div class="dse-head">
        <div>
            <h1 class="dse-title">
                <?php echo $stock_id > 0 ? ('Correct / Adjust Stock Record #' . $stock_id) : 'Direct FG / WIP Stock Entry'; ?>
            </h1>
            <div class="dse-sub">Wire Rope &amp; Strand Stock Adjustment &mdash; automatically synced with FG / WIP Stock &amp; Movement Ledger</div>
        </div>
        <a href="<?php echo base_url() . 'index.php/Welcome/home?Store/stocklist'; ?>" class="dse-btn">&larr; Back to FG / WIP Stock</a>
    </div>

    <div class="dse-card">
        <form id="direct_stock_form" onsubmit="return false;">
            <input type="hidden" id="dse_stock_id" value="<?php echo $stock_id; ?>" />
            <input type="hidden" id="dse_product_id" value="<?php echo $cur_pid; ?>" />

            <div class="form-row">
                <div class="col-md-6 mb-3">
                    <label>Department (FG / WIP) <span style="color:#ef4444;">*</span></label>
                    <select class="form-control" id="dse_dept">
                        <option value="FG" <?php echo ($cur_dept === 'FG') ? 'selected' : ''; ?>>FG &mdash; Finished Goods (Ready Stock)</option>
                        <option value="WIP" <?php echo ($cur_dept === 'WIP') ? 'selected' : ''; ?>>WIP &mdash; Work In Progress (On Floor)</option>
                    </select>
                </div>

                <div class="col-md-6 mb-3">
                    <label>Packing Type <span style="color:#ef4444;">*</span></label>
                    <select class="form-control" id="dse_spool_coil">
                        <?php foreach ($packs as $pk) { ?>
                            <option value="<?php echo htmlspecialchars($pk); ?>" <?php echo ($cur_pack === $pk) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($pk); ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>

                <div class="col-md-12 mb-3 dse-prod-dd">
                    <label>Product / Wire &amp; Rope Spec <span style="color:#ef4444;">*</span></label>
                    <input type="text" class="form-control" id="dse_product_search" autocomplete="off"
                           value="<?php echo htmlspecialchars($cur_spec); ?>"
                           placeholder="Type to search product e.g. 1.50 mm Strand, SS 0.30, GI 0.40..."
                           onfocus="dseFilterProducts()" oninput="dseOnProdInput()" />
                    <div id="dse_prod_menu" class="dse-prod-menu"></div>
                    <small id="dse_prod_hint" style="font-size:11px; color:var(--erp-text-muted); display:block; margin-top:3px;">
                        <?php echo $cur_pid > 0 ? ('Linked Product ID #' . $cur_pid) : 'Select from master list or type a custom spec label.'; ?>
                    </small>
                </div>

                <div class="col-md-6 mb-3">
                    <label>Grade (SS / GI)</label>
                    <select class="form-control" id="dse_grade_id">
                        <option value="0">-- Auto / Unspecified --</option>
                        <?php if (!empty($grade)) { foreach ($grade as $g) { ?>
                            <option value="<?php echo (int)$g['id']; ?>" <?php echo ($cur_grade === (int)$g['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($g['name']); ?>
                            </option>
                        <?php } } ?>
                    </select>
                </div>

                <div class="col-md-3 mb-3">
                    <label>Size (mm)</label>
                    <input type="text" class="form-control" id="dse_size" placeholder="e.g. 1.50" value="<?php echo htmlspecialchars($cur_size); ?>" />
                </div>

                <div class="col-md-3 mb-3">
                    <label>Dia (mm)</label>
                    <input type="text" class="form-control" id="dse_dia" placeholder="e.g. 1.50" value="<?php echo htmlspecialchars($cur_dia); ?>" />
                </div>

                <div class="col-md-4 mb-3">
                    <label>Reels / Spools / Coils</label>
                    <input type="number" min="0" step="1" class="form-control" id="dse_coils" value="<?php echo $cur_coils; ?>" />
                </div>

                <div class="col-md-4 mb-3">
                    <label>Weight (Kg) <span style="color:#ef4444;">*</span></label>
                    <input type="number" min="0" step="0.01" class="form-control" id="dse_weight" value="<?php echo $cur_wt; ?>" />
                </div>

                <div class="col-md-4 mb-3">
                    <label>Unit</label>
                    <select class="form-control" id="dse_unit">
                        <?php if (!empty($unit)) { foreach ($unit as $u) { ?>
                            <option value="<?php echo (int)$u['unit_id']; ?>" <?php echo ($cur_unit === (int)$u['unit_id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($u['name']); ?>
                            </option>
                        <?php } } else { ?>
                            <option value="1">Kg</option>
                        <?php } ?>
                    </select>
                </div>

                <div class="col-md-12 mb-3">
                    <label>Adjustment Remarks (Optional)</label>
                    <input type="text" class="form-control" id="dse_remarks" placeholder="e.g. Physical stock audit / Opening WIP stock..." />
                </div>

                <div class="col-md-12 mt-2 d-flex justify-content-end" style="gap:10px;">
                    <a href="<?php echo base_url() . 'index.php/Welcome/home?Store/stocklist'; ?>" class="dse-btn">Cancel</a>
                    <button type="button" class="dse-btn primary" id="dse_save_btn" onclick="dseSaveStock()">
                        &#10003; <?php echo $stock_id > 0 ? 'Update Stock Record' : 'Save Stock Record'; ?>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
    var DSE_PRODUCTS = <?php echo json_encode($products_list); ?>;
    var DSE_GRADES = <?php echo json_encode(!empty($grade) ? $grade : array()); ?>;

    function dseOnProdInput() {
        $('#dse_product_id').val(0);
        $('#dse_prod_hint').text('Click a matching product below, or keep as custom spec label.');
        dseFilterProducts();
    }

    function dseFilterProducts() {
        var q = ($('#dse_product_search').val() || '').trim().toLowerCase();
        var matches = [];
        for (var i = 0; i < DSE_PRODUCTS.length; i++) {
            var p = DSE_PRODUCTS[i];
            if (q === '' || (p.name || '').toLowerCase().indexOf(q) !== -1 || (p.size || '').toLowerCase().indexOf(q) !== -1) {
                matches.push(p);
                if (matches.length >= 30) break;
            }
        }
        var $menu = $('#dse_prod_menu');
        if (!matches.length) { $menu.hide(); return; }
        var html = '';
        for (var j = 0; j < matches.length; j++) {
            var it = matches[j];
            var badge = it.product_type ? ('[' + it.product_type + '] ') : '';
            var szTxt = it.size ? (it.size + ' mm') : '';
            html += '<div class="dse-prod-item" onmousedown="dseSelectProduct(' + it.product_id + ')">'
                  + '<span>' + $('<div>').text(it.name || '').html() + '</span>'
                  + '<small>' + $('<div>').text(badge + szTxt).html() + '</small>'
                  + '</div>';
        }
        $menu.html(html).show();
    }

    function dseSelectProduct(pid) {
        for (var i = 0; i < DSE_PRODUCTS.length; i++) {
            var p = DSE_PRODUCTS[i];
            if (parseInt(p.product_id, 10) === parseInt(pid, 10)) {
                $('#dse_product_id').val(p.product_id);
                $('#dse_product_search').val(p.name || '');
                $('#dse_prod_hint').text('Linked Product ID #' + p.product_id);
                if (p.size) { $('#dse_size').val(p.size); $('#dse_dia').val(p.outer_dia_1 || p.size); }
                if (p.unit_id && $('#dse_unit option[value="' + p.unit_id + '"]').length) $('#dse_unit').val(p.unit_id);
                var up = String(p.name || '').toUpperCase();
                for (var g = 0; g < DSE_GRADES.length; g++) {
                    var gn = String(DSE_GRADES[g].name || '').toUpperCase().trim();
                    if (gn && up.indexOf(gn) !== -1) { $('#dse_grade_id').val(DSE_GRADES[g].id); break; }
                }
                break;
            }
        }
        $('#dse_prod_menu').hide();
    }

    $(document).off('click.dseProdDd').on('click.dseProdDd', function(e) {
        if (!$(e.target).closest('.dse-prod-dd').length) $('#dse_prod_menu').hide();
    });

    function dseSaveStock() {
        var stock_id = parseInt($('#dse_stock_id').val(), 10) || 0;
        var product_id = parseInt($('#dse_product_id').val(), 10) || 0;
        var spec_label = ($('#dse_product_search').val() || '').trim();
        var wt = parseFloat($('#dse_weight').val());
        if (product_id <= 0 && spec_label === '') {
            alert('Please select a Product or enter an Item / Spec Name.');
            return;
        }
        if (isNaN(wt) || wt < 0) {
            alert('Weight must be 0 or greater.');
            return;
        }
        $('#dse_save_btn').prop('disabled', true).text('Saving...');
        jQuery.post("<?php echo base_url() . 'index.php/Store/direct_stock_save'; ?>",
        {
            stock_id: stock_id,
            product_id: product_id,
            spec_label: spec_label,
            dept: $('#dse_dept').val(),
            spool_coil: $('#dse_spool_coil').val(),
            size: ($('#dse_size').val() || '').trim(),
            dia: ($('#dse_dia').val() || '').trim(),
            oil: '',
            grade_id: parseInt($('#dse_grade_id').val(), 10) || 0,
            no_of_coils: Math.max(0, parseInt($('#dse_coils').val(), 10) || 0),
            weight: wt,
            unit: parseInt($('#dse_unit').val(), 10) || 1,
            remarks: ($('#dse_remarks').val() || '').trim()
        },
        function(data) {
            var txt = String(data || '').trim();
            if (txt === 'Save' || txt === 'Update') {
                if (typeof fun_message === 'function') {
                    fun_message('success', 'Success', 'Stock saved successfully.', 'toast-bottom-right');
                }
                setTimeout(function() {
                    window.location.href = "<?php echo base_url() . 'index.php/Welcome/home?Store/stocklist'; ?>";
                }, 700);
            } else {
                alert(txt || 'Failed to save stock record.');
                $('#dse_save_btn').prop('disabled', false).html('&#10003; Save Stock Record');
            }
        }).fail(function() {
            alert('Network error while saving stock.');
            $('#dse_save_btn').prop('disabled', false).html('&#10003; Save Stock Record');
        });
    }
</script>
