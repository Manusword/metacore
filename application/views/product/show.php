<?php
$tc = isset($type_counts) && is_array($type_counts) ? $type_counts : array();
$all_cnt = (int)($tc['all_cnt'] ?? 0);
$fg_cnt  = (int)($tc['fg_cnt'] ?? 0);
$rm_cnt  = (int)($tc['rm_cnt'] ?? 0);
$con_cnt = (int)($tc['con_cnt'] ?? 0);
$oth_cnt = (int)($tc['oth_cnt'] ?? 0);
?>
<style>
.pl-page { padding: 4px 2px 26px; color: var(--erp-text); }
.pl-hero {
    background: var(--erp-surface);
    border: 1px solid var(--erp-border);
    border-radius: 14px;
    padding: 15px 20px;
    margin-bottom: 14px;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    box-shadow: var(--erp-shadow);
}
.pl-hero h1 {
    margin: 0;
    font-size: 19px;
    font-weight: 800;
    color: var(--erp-text-strong);
    display: flex;
    align-items: center;
    gap: 9px;
}
.pl-hero .sub { font-size: 12px; color: var(--erp-text-muted); margin-top: 3px; }
.pl-btn-row { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
.pl-btn {
    display: inline-flex; align-items: center; justify-content: center; gap: 6px;
    padding: 7px 14px; border-radius: 8px; font-size: 12px; font-weight: 700;
    cursor: pointer; text-decoration: none !important;
    border: 1px solid var(--erp-border-strong);
    background: var(--erp-surface-raised); color: var(--erp-text-strong) !important;
    transition: all 0.15s ease;
}
.pl-btn:hover { border-color: #e37209; color: var(--erp-accent-text) !important; }
.pl-btn.primary { background: #e37209 !important; border-color: #e37209 !important; color: #ffffff !important; }
.pl-btn.primary:hover { filter: brightness(1.07); color: #ffffff !important; }
.pl-btn.success { background: #15803d !important; border-color: #166534 !important; color: #ffffff !important; }
.pl-btn.info    { background: #0284c7 !important; border-color: #0369a1 !important; color: #ffffff !important; }

/* Type Tabs + Filters Card */
.pl-control-card {
    background: var(--erp-surface);
    border: 1px solid var(--erp-border);
    border-radius: 14px;
    padding: 13px 16px 14px;
    margin-bottom: 14px;
    box-shadow: var(--erp-shadow);
}
.pl-tabs {
    display: flex; flex-wrap: wrap; gap: 7px;
    padding-bottom: 11px; margin-bottom: 12px;
    border-bottom: 1px dashed var(--erp-border);
}
.pl-tab {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 6px 13px; border-radius: 9px; font-size: 12px; font-weight: 700;
    background: var(--erp-surface-2); border: 1px solid var(--erp-border-strong);
    color: var(--erp-text); cursor: pointer; transition: all 0.15s ease;
}
.pl-tab:hover { border-color: #e37209; color: var(--erp-accent-text); }
.pl-tab.active {
    background: #e37209 !important; border-color: #e37209 !important; color: #ffffff !important;
    box-shadow: 0 3px 10px rgba(227, 114, 9, 0.25);
}
.pl-tab .cnt {
    padding: 1px 6px; border-radius: 999px; font-size: 10.5px; font-weight: 800;
    background: rgba(148, 163, 184, 0.2);
}
.pl-tab.active .cnt { background: rgba(255, 255, 255, 0.24); color: #fff; }

.pl-fgrid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(175px, 1fr));
    gap: 10px 12px;
    align-items: end;
}
.pl-fgrid .fg.wide { grid-column: span 2; }
@media (max-width: 768px) { .pl-fgrid .fg.wide { grid-column: span 1; } }
.pl-fgrid label {
    display: block; font-size: 10.5px; text-transform: uppercase; letter-spacing: 0.4px;
    color: var(--erp-text-label); font-weight: 700; margin-bottom: 4px;
}
.pl-fgrid .form-control {
    height: 35px; font-size: 12.5px; border-radius: 8px;
    background: var(--erp-input-bg) !important;
    color: var(--erp-text-strong) !important;
    border: 1px solid var(--erp-border-strong) !important;
}
.pl-fgrid .form-control:focus {
    border-color: #e37209 !important;
    box-shadow: 0 0 0 2px rgba(227, 114, 9, 0.18) !important;
}

.pl-table-card {
    background: var(--erp-surface);
    border: 1px solid var(--erp-border);
    border-radius: 14px;
    padding: 15px 16px;
    box-shadow: var(--erp-shadow);
}
</style>

<div class="main-content pl-page">
    <!-- Hero Bar -->
    <div class="pl-hero">
        <div>
            <h1><i class="i-Box-Full text-warning"></i> Product Master Catalog</h1>
            <div class="sub">Wire Rope &amp; Strand Finished Goods (FG), Raw Material Wires (0.30–0.60 mm SS/GI), Consumables, Live Stock &amp; Linked 3-Stage Designs.</div>
        </div>
        <div class="pl-btn-row">
            <a href="<?php echo base_url(); ?>index.php/Welcome/home?Productdesign/list_all" class="pl-btn info">
                🌳 Product Designs
            </a>
            <button type="button" onclick="fun_export_xls()" class="pl-btn success">
                📥 Export Excel
            </button>
            <a href="<?php echo base_url(); ?>index.php/Welcome/home?Product/add" class="pl-btn primary">
                ＋ Add New Product
            </a>
        </div>
    </div>

    <!-- Product Type Tabs + Filter Bar -->
    <div class="pl-control-card">
        <input type="hidden" id="filter_product_type" value="">
        <div class="pl-tabs" id="plTypeTabs">
            <button type="button" class="pl-tab active" data-pt="" onclick="selectProductTypeTab(this)">
                All Products <span class="cnt"><?php echo $all_cnt; ?></span>
            </button>
            <button type="button" class="pl-tab" data-pt="FG" onclick="selectProductTypeTab(this)">
                🏷 Finished Goods (FG) <span class="cnt"><?php echo $fg_cnt; ?></span>
            </button>
            <button type="button" class="pl-tab" data-pt="RM" onclick="selectProductTypeTab(this)">
                🧵 Raw Material (RM) <span class="cnt"><?php echo $rm_cnt; ?></span>
            </button>
            <button type="button" class="pl-tab" data-pt="Consumable" onclick="selectProductTypeTab(this)">
                ⚙ Consumable <span class="cnt"><?php echo $con_cnt; ?></span>
            </button>
            <button type="button" class="pl-tab" data-pt="Other" onclick="selectProductTypeTab(this)">
                📦 Other <span class="cnt"><?php echo $oth_cnt; ?></span>
            </button>
        </div>

        <div class="pl-fgrid">
            <div class="fg wide">
                <label for="name2_">Search Product / Size / HSN / Brand</label>
                <input type="text" class="form-control" id="name2_" placeholder="Type e.g. 1.50, 0.30, G304, 62A, 7217..." autocomplete="off">
                <input type="hidden" id="name_">
            </div>
            <div class="fg">
                <label for="cat">Category</label>
                <select class="form-control pl-auto-filter" name="cat" id="cat">
                    <option value="">All Categories</option>
                    <?php foreach ($cat2 as $d): ?>
                        <option value="<?php echo (int)$d['category_id']; ?>" data-product-type="<?php echo isset($d['product_type']) ? htmlspecialchars($d['product_type'], ENT_QUOTES, 'UTF-8') : ''; ?>">
                            <?php echo htmlspecialchars($d['name'], ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="fg">
                <label for="filter_material">Material (SS / GI)</label>
                <select class="form-control pl-auto-filter" id="filter_material">
                    <option value="">All Materials</option>
                    <option value="SS">SS (Stainless Steel)</option>
                    <option value="GI">GI (Galvanized Iron)</option>
                </select>
            </div>
            <div class="fg">
                <label for="filter_status">Status</label>
                <select class="form-control pl-auto-filter" id="filter_status">
                    <option value="">All Status</option>
                    <option value="Active">Active</option>
                    <option value="Deactive">Deactive</option>
                    <option value="Pending">Pending</option>
                    <option value="Banned">Banned</option>
                </select>
            </div>
            <div class="fg" style="display:flex; gap:6px;">
                <button type="button" id="pl_search_btn" onclick="runRedesignProductSearch()" class="pl-btn primary flex-fill" style="height:35px;">🔍 Search</button>
                <button type="button" id="pl_reset_btn" onclick="resetRedesignProductSearch()" class="pl-btn" style="height:35px;" title="Reset Filters">↺</button>
            </div>
        </div>
    </div>

    <!-- Product Table Card -->
    <div class="pl-table-card">
        <div id="table_show">
            <?php $this->load->view('product/show_table', array(
                'res2'            => $res2,
                'design_by_prod'  => $design_by_prod ?? array(),
                'store_stock_map' => $store_stock_map ?? array(),
                'fg_stock_map'    => $fg_stock_map ?? array(),
                'wip_stock_map'   => $wip_stock_map ?? array(),
            )); ?>
        </div>
    </div>
</div>

<!-- Product Design BOM Modal (Opens right on this page!) -->
<div class="modal fade" id="pdViewModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" style="max-width:940px;">
        <div class="modal-content" style="background:var(--erp-surface); color:var(--erp-text); border:1px solid var(--erp-border-strong);">
            <div class="modal-header" style="background:var(--erp-surface-2); border-bottom:1px solid var(--erp-border); padding:11px 16px;">
                <h5 class="modal-title" id="pdViewModalTitle" style="font-size:15px; font-weight:800; color:var(--erp-text-strong); margin:0;">🌳 Product Design (3-Stage Wire BOM)</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color:var(--erp-text-strong); opacity:0.85;"><span>&times;</span></button>
            </div>
            <div class="modal-body" id="pdViewModalBody" style="max-height:78vh; overflow-y:auto; padding:14px 16px;">
                <div style="text-align:center; padding:28px; color:var(--erp-text-muted);">Loading Product Design...</div>
            </div>
        </div>
    </div>
</div>

<script>
var plSearchTimer = null;

function selectProductTypeTab(btn) {
    $('#plTypeTabs .pl-tab').removeClass('active');
    $(btn).addClass('active');
    var pt = btn.getAttribute('data-pt') || '';
    $('#filter_product_type').val(pt);

    // Filter Category dropdown options matching selected product type
    var $cat = $('#cat');
    $cat.val('');
    $cat.find('option').each(function() {
        var optType = $(this).data('product-type') || '';
        if ($(this).val() === '' || !pt || !optType || optType === pt) $(this).show();
        else $(this).hide();
    });
    runRedesignProductSearch();
}

function runRedesignProductSearch() {
    $('#table_show').css('opacity', '0.5');
    jQuery.post("<?php echo base_url() . 'index.php/Product/list'; ?>", {
        product_type: $('#filter_product_type').val() || '',
        cat:          $('#cat').val() || '',
        material:     $('#filter_material').val() || '',
        status:       $('#filter_status').val() || '',
        product_id:   $('#name_').val() || '',
        search_text:  $.trim($('#name2_').val() || ''),
        search1:      1
    }, function(html) {
        $('#table_show').html(html).css('opacity', '1');
    });
}

function resetRedesignProductSearch() {
    $('#filter_product_type').val('');
    $('#plTypeTabs .pl-tab').removeClass('active');
    $('#plTypeTabs .pl-tab[data-pt=""]').addClass('active');
    $('#cat option').show();
    $('#cat, #filter_material, #filter_status').val('');
    $('#name2_, #name_').val('');
    runRedesignProductSearch();
}

function toggleProductStatus(pid) {
    jQuery.post("<?php echo base_url() . 'index.php/Product/toggle_status'; ?>", { product_id: pid }, function(res) {
        if (res && res.success) {
            if (typeof fun_message === 'function') fun_message('success', 'Updated', res.message, 'toast-bottom-right');
            runRedesignProductSearch();
        }
    }, 'json');
}

function openProductDesignModal(designId, titleLabel) {
    if (!designId) return;
    $('#pdViewModalTitle').text('🌳 Product Design — ' + (titleLabel || ('#' + designId)));
    $('#pdViewModalBody').html('<div style="text-align:center; padding:30px; color:var(--erp-text-muted); font-weight:600;">Loading 3-Stage Wire BOM...</div>');
    $('#pdViewModal').modal('show');
    $.get("<?php echo base_url() . 'index.php/Productdesign/modal_view/'; ?>" + designId, function(html) {
        $('#pdViewModalBody').html(html);
    }).fail(function() {
        $('#pdViewModalBody').html('<div style="padding:20px; color:#ef4444; text-align:center;">Failed to load Product Design.</div>');
    });
}

$(document).off('change.plAuto').on('change.plAuto', '.pl-auto-filter', function() {
    runRedesignProductSearch();
});
$(document).off('input.plLive').on('input.plLive', '#name2_', function() {
    $('#name_').val('');
    clearTimeout(plSearchTimer);
    plSearchTimer = setTimeout(runRedesignProductSearch, 300);
});
$(document).off('keydown.plEnter').on('keydown.plEnter', '#name2_', function(e) {
    if (e.which === 13) { e.preventDefault(); clearTimeout(plSearchTimer); runRedesignProductSearch(); }
});
</script>
