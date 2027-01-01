<?php
$from_val = isset($from_date) ? $from_date : date('01-m-Y');
$to_val   = isset($to_date) ? $to_date : date('d-m-Y');
$flow_sources = array(
    'Store',
    'Production',
    'Bobbin Winding',
    'Stranding',
    'Rope Closing',
    'Rewinding / Packing',
    'Direct Entry',
    'Manual Adjustment',
    'Dispatch',
    'Customer Return',
    'Party',
);
?>
<style>
.sio-wrap { padding: 14px 16px 34px; color: var(--erp-text, #1e293b); }
.sio-top {
    display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;
    padding: 14px 18px; border-radius: 12px; margin-bottom: 14px;
    background: var(--erp-surface, #fff); border: 1px solid var(--erp-border, #e2e8f0);
}
.sio-title { margin: 0; font-size: 19px; font-weight: 800; color: var(--erp-text-strong, #0f172a); display: flex; align-items: center; gap: 9px; }
.sio-sub { font-size: 12px; color: var(--erp-text-muted, #64748b); margin-top: 3px; }
.sio-card {
    background: var(--erp-surface, #fff); border: 1px solid var(--erp-border, #e2e8f0);
    border-radius: 12px; padding: 14px 16px; margin-bottom: 14px;
}
.sio-lbl { display: block; font-size: 10.5px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.3px; color: var(--erp-text-muted, #64748b); margin-bottom: 4px; }
.sio-wrap .form-control {
    background-color: var(--erp-input-bg, #f8fafc) !important;
    border: 1px solid var(--erp-border-strong, #cbd5e1) !important;
    color: var(--erp-text-strong, #0f172a) !important;
    border-radius: 7px !important; height: 34px; font-size: 12px; padding: 4px 9px;
}
html[data-theme="dark"] .sio-wrap .form-control {
    background-color: var(--erp-surface-2, #1e293b) !important;
    color: var(--erp-text-strong, #f8fafc) !important;
}
.sio-btn {
    display: inline-flex; align-items: center; justify-content: center; gap: 6px;
    padding: 6px 13px; border-radius: 8px; height: 34px;
    font-size: 12px; font-weight: 700; cursor: pointer; text-decoration: none !important;
    border: 1px solid var(--erp-border-strong, #cbd5e1);
    background: var(--erp-surface-2, #f8fafc); color: var(--erp-text-strong, #1e293b) !important;
}
.sio-btn:hover { border-color: #e37209; color: #e37209 !important; }
.sio-btn-primary { background: #e37209; border-color: #e37209; color: #fff !important; }
.sio-btn-primary:hover { background: #c85f04; color: #fff !important; }
</style>

<div class="main-content sio-wrap">
    <div class="sio-top">
        <div>
            <h1 class="sio-title">
                <i class="i-Repeat-3" style="color:#e37209;"></i>
                Stock In / Out Movement Ledger (WIP &amp; FG)
            </h1>
            <div class="sio-sub">Track Store &rarr; Floor WIP RM issues, Production output (Bobbin Winding / Stranding / Rope Closing &rarr; FG), Adjustments &amp; Dispatches</div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a class="sio-btn" href="<?php echo base_url('index.php/Welcome/home?Store/stocklist'); ?>"><i class="i-Box-Full"></i> FG &amp; WIP Stock</a>
            <a class="sio-btn" href="<?php echo base_url('index.php/Welcome/home?Store/issue_list'); ?>"><i class="i-Receipt-4"></i> Store Issue Register</a>
            <button type="button" onClick="fun_export_xls()" class="sio-btn"><i class="i-File-Excel"></i> Export Excel</button>
        </div>
    </div>

    <div class="sio-card">
        <div class="form-row align-items-end" style="row-gap:8px;">
            <div class="col-md-2 col-6">
                <label class="sio-lbl">Stock Dept</label>
                <select class="form-control" id="dept">
                    <option value="ALL">All (FG + WIP)</option>
                    <option value="FG">FG (Finished Goods)</option>
                    <option value="WIP">WIP (Floor Stock)</option>
                </select>
            </div>
            <div class="col-md-2 col-6">
                <label class="sio-lbl">Movement Type</label>
                <select class="form-control" id="inout">
                    <option value="">All (IN + OUT)</option>
                    <option value="IN">IN (Received / Added)</option>
                    <option value="OUT">OUT (Consumed / Dispatched)</option>
                </select>
            </div>
            <div class="col-md-2 col-6">
                <label class="sio-lbl">Stage / Source</label>
                <select class="form-control" id="in_from">
                    <option value="">All Sources</option>
                    <?php foreach ($flow_sources as $fs): ?>
                        <option value="<?php echo htmlspecialchars($fs); ?>"><?php echo htmlspecialchars($fs); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 col-6">
                <label class="sio-lbl">From Date</label>
                <input type="text" class="form-control" id="search_date1" name="search_date1" value="<?php echo htmlspecialchars($from_val); ?>" placeholder="dd-mm-yyyy">
            </div>
            <div class="col-md-2 col-6">
                <label class="sio-lbl">To Date</label>
                <input type="text" class="form-control" id="search_date2" name="search_date2" value="<?php echo htmlspecialchars($to_val); ?>" placeholder="dd-mm-yyyy">
            </div>
            <div class="col-md-2 col-6">
                <label class="sio-lbl">Packing Type</label>
                <select class="form-control" id="oil">
                    <option value="">All Packing</option>
                    <option value="Coil">Coil</option>
                    <option value="Bobbin">Bobbin</option>
                    <option value="Spool">Spool</option>
                    <option value="Wooden Reel">Wooden Reel</option>
                    <option value="Reel">Reel</option>
                </select>
            </div>

            <div class="col-md-3 col-6">
                <label class="sio-lbl">Product</label>
                <input type="text" class="form-control" id="goods2_" placeholder="Type product name..." onKeyUp="fun_get_product(this.id,'goods2_','goods_','diff_id_one_search2')" />
                <input type="hidden" class="goods" id="goods_" value="" />
            </div>
            <div class="col-md-2 col-6">
                <label class="sio-lbl">Size / Dia (mm)</label>
                <input type="text" class="form-control" id="dia" placeholder="e.g. 0.37, 3.00">
            </div>
            <div class="col-md-3 col-6">
                <label class="sio-lbl">Grade (SS / GI)</label>
                <select class="form-control" id="grade">
                    <option value="">All Grades</option>
                    <?php if (!empty($grade) && is_array($grade)) { foreach ($grade as $d) { ?>
                        <option value="<?php echo intval($d['id']); ?>"><?php echo htmlspecialchars($d['name']); ?></option>
                    <?php } } ?>
                </select>
            </div>
            <div class="col-md-2 col-6">
                <label class="sio-lbl">Unit</label>
                <select class="form-control" id="unit">
                    <option value="">All Units</option>
                    <?php if (!empty($unit) && is_array($unit)) { foreach ($unit as $d) {
                        if ($d['unit_id'] != 1 && $d['unit_id'] != 3) continue;
                    ?>
                        <option value="<?php echo intval($d['unit_id']); ?>"><?php echo htmlspecialchars($d['name']); ?></option>
                    <?php } } ?>
                </select>
            </div>
            <div class="col-md-2 col-12">
                <button type="button" id="inout_stock_search" class="sio-btn sio-btn-primary" style="width:100%;">Search Ledger</button>
            </div>
        </div>
    </div>

    <div class="sio-card" style="padding:12px;">
        <div id="table_show"><?php $this->load->view('stock/inout/show_table', array('res2' => isset($res2) ? $res2 : array())); ?></div>
    </div>
</div>

<?php $this->load->view('js/product_js'); ?>
