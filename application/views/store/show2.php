<style>
.su-wrap { padding: 14px 16px 32px; color: var(--erp-text, #1e293b); }
.su-top {
    display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;
    padding: 14px 18px; border-radius: 12px; margin-bottom: 14px;
    background: var(--erp-surface, #fff); border: 1px solid var(--erp-border, #e2e8f0);
}
.su-title { margin: 0; font-size: 19px; font-weight: 800; color: var(--erp-text-strong, #0f172a); display: flex; align-items: center; gap: 9px; }
.su-sub { font-size: 12px; color: var(--erp-text-muted, #64748b); margin-top: 3px; }
.su-card {
    background: var(--erp-surface, #fff); border: 1px solid var(--erp-border, #e2e8f0);
    border-radius: 12px; padding: 14px 16px; margin-bottom: 14px;
}
.su-lbl { display: block; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.3px; color: var(--erp-text-muted, #64748b); margin-bottom: 4px; }
.su-wrap .form-control, .su-wrap select.form-control {
    background-color: var(--erp-input-bg, #f8fafc) !important;
    border: 1px solid var(--erp-border-strong, #cbd5e1) !important;
    color: var(--erp-text-strong, #0f172a) !important;
    border-radius: 7px !important; height: 34px; font-size: 12.5px; padding: 4px 9px;
}
html[data-theme="dark"] .su-wrap .form-control, html[data-theme="dark"] .su-wrap select.form-control {
    background-color: var(--erp-surface-2, #1e293b) !important;
    color: var(--erp-text-strong, #f8fafc) !important;
}
.su-btn {
    display: inline-flex; align-items: center; gap: 6px; padding: 7px 13px; border-radius: 8px;
    font-size: 12px; font-weight: 700; cursor: pointer; text-decoration: none !important;
    border: 1px solid var(--erp-border-strong, #cbd5e1);
    background: var(--erp-surface-2, #f8fafc); color: var(--erp-text-strong, #1e293b) !important;
}
.su-btn:hover { border-color: #e37209; color: #e37209 !important; }
.su-btn-primary { background: #e37209; border-color: #e37209; color: #fff !important; }
.su-btn-primary:hover { background: #c85f04; color: #fff !important; }
</style>

<div class="main-content su-wrap">
    <div class="su-top">
        <div>
            <h1 class="su-title">
                <i class="i-Data-Settings" style="color:#e37209;"></i>
                Store Stock Value &amp; Qty Adjustment
            </h1>
            <div class="su-sub">Directly adjust Lot-wise Stock Qty, Valuation (₹), Packages/Coils, Grade or Status — every update is logged to Stock Movement Ledger</div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a class="su-btn" href="<?php echo base_url('index.php/Welcome/home?Store/list_stock'); ?>"><i class="i-Box-Full"></i> Store Stock</a>
            <button type="button" class="su-btn" onclick="fun_export_xls()"><i class="i-File-Excel"></i> Export Excel</button>
        </div>
    </div>

    <div class="su-card">
        <div class="row align-items-end" style="row-gap:10px;">
            <div class="col-md-2 col-sm-6">
                <label class="su-lbl" for="su_product_type">Product Type</label>
                <select class="form-control" id="su_product_type" onchange="suSearchStock()">
                    <option value="">All Types</option>
                    <option value="RM">Raw Material (RM)</option>
                    <option value="Consumable">Consumable</option>
                    <option value="FG">Finished Goods (FG)</option>
                    <option value="Other">Other</option>
                </select>
            </div>
            <div class="col-md-2 col-sm-6">
                <label class="su-lbl" for="cat">Category</label>
                <select class="form-control" name="cat" id="cat" onchange="suSearchStock()">
                    <option value="">All Categories</option>
                    <?php foreach ($cat2 as $d): ?>
                        <option value="<?php echo intval($d['category_id']); ?>"><?php echo htmlspecialchars($d['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 col-sm-6">
                <label class="su-lbl" for="su_search_text">Search Product / Lot No.</label>
                <input type="text" class="form-control" id="su_search_text" placeholder="Type product name or lot no..." onkeydown="if(event.key==='Enter'){suSearchStock();}">
            </div>
            <div class="col-md-2 col-sm-6">
                <label style="display:flex;align-items:center;gap:7px;font-size:12px;font-weight:700;cursor:pointer;margin:0 0 6px;">
                    <input type="checkbox" id="su_hide_zero" value="1" onchange="suSearchStock()" style="width:15px;height:15px;accent-color:#e37209;">
                    Hide Zero Stock
                </label>
            </div>
            <div class="col-md-3 col-sm-12" style="display:flex;gap:8px;justify-content:flex-end;">
                <button type="button" class="su-btn su-btn-primary" onclick="suSearchStock()">🔍 Search</button>
                <button type="button" class="su-btn" onclick="suResetFilters()">↺ Reset</button>
            </div>
        </div>
    </div>

    <div class="su-card" style="padding:12px;">
        <div id="table_show"><?php $this->load->view('store/show_table2', array('res2' => $res2, 'grade' => $grade)); ?></div>
    </div>
</div>

<?php $this->load->view('js/product_js'); ?>
<script>
window.suSearchStock = function() {
    $('.loader').show();
    jQuery.post("<?php echo base_url('index.php/Store/list_stock_update'); ?>", {
        product_type: $('#su_product_type').val() || '',
        cat: $('#cat').val() || '',
        search_text: $('#su_search_text').val() || '',
        hide_zero: $('#su_hide_zero').is(':checked') ? 1 : 0,
        search1: 1
    }, function(html) {
        $('#table_show').html(html);
        $('.loader').hide();
    });
};

window.suResetFilters = function() {
    $('#su_product_type').val('');
    $('#cat').val('');
    $('#su_search_text').val('');
    $('#su_hide_zero').prop('checked', false);
    suSearchStock();
};

window.suSaveStockRow = function(idx) {
    var btn = $('#storeupdaterow_' + idx);
    var row = $('#fullrowid_' + idx);
    var origTxt = btn.text();
    btn.prop('disabled', true).text('Saving...');

    jQuery.post("<?php echo base_url('index.php/Store/stock_update_direct_save'); ?>", {
        stock_id: $('#stockid_' + idx).val() || 0,
        productid_id: $('#productid_' + idx).val() || 0,
        lotno_val: $('#lotno_' + idx).val() || '',
        totalgrade_val: $('#totalgrade_' + idx).val() || '',
        totalqty_val: $('#totalqty_' + idx).val() || 0,
        totalcost_val: $('#totalcost_' + idx).val() || 0,
        totalpkg_val: $('#totalpkg_' + idx).val() || 0,
        status_val: $('#status_' + idx).val() || 0,
        remark_val: $('#remark_' + idx).val() || ''
    }, function(data) {
        btn.prop('disabled', false);
        if ($.trim(data) === 'Save') {
            btn.text('✓ Saved').addClass('su-saved-btn');
            row.addClass('su-row-saved');
            if (typeof fun_message === 'function') {
                fun_message('success', 'Stock Updated', 'Row updated & logged to Store Ledger!', 'toast-bottom-right');
            }
            setTimeout(function() {
                btn.text(origTxt).removeClass('su-saved-btn');
                row.removeClass('su-row-saved');
            }, 2200);
        } else {
            btn.text(origTxt);
            alert(data || 'Failed to update stock row.');
        }
    }).fail(function() {
        btn.prop('disabled', false).text(origTxt);
        alert('Server error while updating stock.');
    });
};
</script>
