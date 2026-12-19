<?php
$recent_moves = (isset($recent_moves) && is_array($recent_moves)) ? $recent_moves : array();
$quarantine_items = (isset($quarantine_items) && is_array($quarantine_items)) ? $quarantine_items : array();
$products_list = (isset($products) && is_array($products)) ? $products : array();
$q_pend_kg = 0.0; $q_pend_cnt = 0;
foreach ($quarantine_items as $qi) {
    $rq = floatval($qi['remaining_quarantine_qty']);
    if ($rq > 0.01) { $q_pend_kg += $rq; $q_pend_cnt++; }
}
?>

<style>
    .stk-wrap { color: var(--erp-text); }
    .stk-head {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
        gap: 12px; margin-bottom: 14px; padding-bottom: 12px; border-bottom: 1px solid var(--erp-border);
    }
    .stk-title { margin: 0; font-size: 20px; font-weight: 700; color: var(--erp-text-strong); display: flex; align-items: center; gap: 10px; }
    .stk-pill {
        display: inline-block; padding: 3px 10px; border-radius: 999px;
        font-size: 11px; font-weight: 700; background: rgba(34,197,94,0.16);
        color: var(--erp-green); border: 1px solid rgba(34,197,94,0.38);
    }
    .stk-sub { font-size: 12px; color: var(--erp-text-muted); margin-top: 2px; }
    .stk-head-btns { display: flex; flex-wrap: wrap; gap: 8px; }
    .stk-btn {
        display: inline-flex; align-items: center; gap: 6px; padding: 7px 13px;
        border-radius: 6px; font-size: 12px; font-weight: 700; cursor: pointer;
        border: 1px solid var(--erp-border-strong); background: var(--erp-input-ro); color: var(--erp-text-strong) !important;
        text-decoration: none !important; transition: all 0.15s ease;
    }
    .stk-btn:hover { background: var(--erp-row-hover); border-color: #e37209; color: var(--erp-text-strong) !important; }
    .stk-btn.primary { background: #e37209; border-color: #e37209; color: #ffffff !important; }
    .stk-btn.primary:hover { background: #cf6506; }
    .stk-btn.green { background: rgba(21,128,61,0.25); border-color: rgba(74,222,128,0.45); color: var(--erp-green-light) !important; }
    .stk-btn.green:hover { background: #15803d; color: #ffffff !important; }

    /* Tabs */
    .stk-tabs {
        display: flex; flex-wrap: wrap; gap: 8px; background: var(--erp-surface-2);
        border: 1px solid var(--erp-border); border-radius: 9px; padding: 8px 10px; margin-bottom: 14px;
    }
    .stk-tab-btn {
        flex: 1; min-width: 180px; background: var(--erp-surface-card); border: 1px solid var(--erp-border-strong);
        color: var(--erp-text-label); padding: 9px 14px; border-radius: 7px; font-size: 12.5px;
        font-weight: 700; cursor: pointer; text-align: center; transition: all 0.15s ease;
    }
    .stk-tab-btn:hover { background: rgba(227,114,9,0.12); border-color: #e37209; color: var(--erp-accent-text); }
    .stk-tab-btn.active,
    .stk-tab-btn.active:hover { background: #e37209; border-color: #e37209; color: #ffffff; box-shadow: 0 3px 10px rgba(227,114,9,0.28); }

    /* Filter Card */
    .stk-card {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-radius: 10px;
        padding: 14px 16px; margin-bottom: 14px; box-shadow: 0 4px 12px rgba(0,0,0,0.2);
    }
    .stk-card label {
        font-size: 11px; font-weight: 600; color: var(--erp-text-label); margin-bottom: 4px; display: block;
    }
    .stk-wrap .form-control {
        background-color: var(--erp-surface-3) !important; border: 1px solid var(--erp-border-strong) !important;
        color: var(--erp-text-strong) !important; border-radius: 6px !important; height: 34px; font-size: 12.5px;
    }
    .stk-wrap .form-control:focus {
        border-color: #e37209 !important; box-shadow: 0 0 0 2px rgba(227,114,9,0.2) !important;
    }

    /* Movement Log */
    .stk-mv-tbl { width: 100%; border-collapse: collapse; font-size: 12px; }
    .stk-mv-tbl th {
        background: var(--erp-thead-bg); color: var(--erp-text-muted); font-size: 10.5px; text-transform: uppercase;
        padding: 8px 10px; border-bottom: 1px solid var(--erp-border); text-align: left;
    }
    .stk-mv-tbl td {
        padding: 7px 10px; border-bottom: 1px solid var(--erp-border-soft); color: var(--erp-text); vertical-align: middle;
    }
    .stk-mv-tbl tr:hover td { background: var(--erp-row-hover); }

    /* Stock Add / Adjust Modal */
    .stk-modal-backdrop {
        display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.62);
        z-index: 1055; align-items: center; justify-content: center; padding: 16px;
    }
    .stk-modal-backdrop.open { display: flex; }
    .stk-modal-box {
        width: 100%; max-width: 650px; max-height: 92vh; overflow-y: auto;
        background: var(--erp-surface-raised); border: 1px solid var(--erp-border-strong);
        border-radius: 12px; box-shadow: 0 20px 50px rgba(0,0,0,0.45);
        color: var(--erp-text);
    }
    .stk-modal-hdr {
        display: flex; align-items: center; justify-content: space-between;
        padding: 13px 18px; border-bottom: 1px solid var(--erp-border);
        background: var(--erp-surface-2); border-radius: 12px 12px 0 0;
    }
    .stk-modal-hdr h5 { margin: 0; font-size: 15px; font-weight: 800; color: var(--erp-text-strong); }
    .stk-modal-close {
        background: transparent; border: 1px solid var(--erp-border-strong); color: var(--erp-text-strong);
        width: 30px; height: 30px; border-radius: 7px; font-size: 18px; line-height: 1;
        cursor: pointer; display: inline-flex; align-items: center; justify-content: center;
    }
    .stk-modal-close:hover { background: rgba(239,68,68,0.16); border-color: #ef4444; color: #ef4444; }
    .stk-modal-body { padding: 16px 18px; }
    .stk-modal-body label { font-size: 11.5px; font-weight: 700; color: var(--erp-text-label); margin-bottom: 4px; display: block; }
    .stk-modal-ftr {
        display: flex; align-items: center; justify-content: flex-end; gap: 8px;
        padding: 12px 18px; border-top: 1px solid var(--erp-border);
        background: var(--erp-surface-2); border-radius: 0 0 12px 12px;
    }
    .stk-prod-dd {
        position: relative;
    }
    .stk-prod-menu {
        display: none; position: absolute; left: 0; right: 0; top: 100%; z-index: 1070;
        max-height: 220px; overflow-y: auto; margin-top: 3px;
        background: var(--erp-surface-raised); border: 1px solid var(--erp-border-strong);
        border-radius: 8px; box-shadow: 0 12px 28px rgba(0,0,0,0.35);
    }
    .stk-prod-item {
        padding: 7px 11px; cursor: pointer; font-size: 12.5px;
        border-bottom: 1px solid var(--erp-border-soft); color: var(--erp-text-strong);
        display: flex; align-items: center; justify-content: space-between; gap: 8px;
    }
    .stk-prod-item:hover { background: rgba(227,114,9,0.14); color: var(--erp-accent-text); }
    .stk-prod-item small { color: var(--erp-text-muted); font-size: 11px; }
</style>

<div class="main-content stk-wrap">
    <div class="stk-head">
        <div>
            <h1 class="stk-title">
                <span>Finished Goods (FG) &amp; Floor WIP Stock</span>
                <span class="stk-pill">WIRE ROPE &amp; STRAND</span>
            </h1>
            <div class="stk-sub">
                Live factory stock synced from Store RM Issue (Store &rarr; WIP) &amp; Rope Production Entry (WIP &rarr; FG)
            </div>
        </div>
        <div class="stk-head-btns">
            <button type="button" onclick="openStockModal(null)" class="stk-btn primary"><i class="i-Add"></i> + Add FG / WIP Stock</button>
            <a class="stk-btn" href="<?php echo base_url() . 'index.php/Welcome/home?Store/list_stock'; ?>"><i class="i-Box-Full"></i> RM Store Stock</a>
            <a class="stk-btn" href="<?php echo base_url() . 'index.php/Welcome/home?Store/issue_request'; ?>"><i class="i-Upload"></i> Issue RM to Floor</a>
            <a class="stk-btn" href="<?php echo base_url() . 'index.php/Welcome/home?Production/rope_pro_add'; ?>"><i class="i-Gear"></i> Rope Production</a>
            <button type="button" onclick="fun_export_xls()" class="stk-btn green"><i class="i-File-Excel"></i> Export Excel</button>
        </div>
    </div>

    <!-- 4-Tab Dept Selector (FG, WIP, All, Returned FG Quarantine) -->
    <div class="stk-tabs">
        <button type="button" class="stk-tab-btn active" id="stk_tab_FG" onclick="changeDept('FG')">
            <i class="i-Yes mr-1"></i> Finished Goods (FG Ready Stock)
        </button>
        <button type="button" class="stk-tab-btn" id="stk_tab_WIP" onclick="changeDept('WIP')">
            <i class="i-Loading-3 mr-1"></i> Work In Progress (WIP — On Floor)
        </button>
        <button type="button" class="stk-tab-btn" id="stk_tab_ALL" onclick="changeDept('ALL')">
            <i class="i-Library mr-1"></i> All Stock (FG + WIP)
        </button>
        <button type="button" class="stk-tab-btn" id="stk_tab_RET" onclick="changeDept('RET')" style="border-color:rgba(220,38,38,0.45);">
            <i class="i-Repeat-2 mr-1"></i> Returned FG Quarantine (<?php echo $q_pend_cnt; ?> | <?php echo number_format($q_pend_kg, 0); ?> Kg)
        </button>
    </div>

    <input type="hidden" id="dept" value="FG" />

    <!-- Filter Bar -->
    <div class="stk-card">
        <div class="form-row align-items-end">
            <div class="col-md-3 col-sm-6 mb-2">
                <label>Search Product / Spec / Grade</label>
                <input type="text" class="form-control" id="grade_text" placeholder="e.g. 1.50, 7x7, SS 0.30, 38B, 51A..." oninput="debouncedStockFilter();" />
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label>Material</label>
                <select class="form-control" id="material_filter" onchange="runStockFilter();">
                    <option value="">All (SS + GI)</option>
                    <option value="SS">SS (Stainless Steel)</option>
                    <option value="GI">GI (Galvanized Iron)</option>
                </select>
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label>Grade</label>
                <select class="form-control" id="grade" onchange="runStockFilter();">
                    <option value="">All Grades</option>
                    <?php if (!empty($grade)) { foreach ($grade as $d) { ?>
                        <option value="<?php echo (int)$d['id']; ?>"><?php echo htmlspecialchars($d['name']); ?></option>
                    <?php } } ?>
                </select>
            </div>
            <div class="col-md-1 col-sm-6 mb-2">
                <label>Size / Dia</label>
                <input type="text" class="form-control" id="dia" placeholder="1.50" oninput="debouncedStockFilter();" />
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label>Packing</label>
                <select class="form-control" id="spool_coil" onchange="runStockFilter();">
                    <option value="">All Packing</option>
                    <option value="Wooden Reel">Wooden Reel</option>
                    <option value="Reel">Reel</option>
                    <option value="Spool">Spool</option>
                    <option value="Bobbin">Bobbin</option>
                    <option value="Coil">Coil</option>
                </select>
            </div>
            <div class="col-md-2 col-sm-12 mb-2 d-flex" style="gap:6px;">
                <button type="button" id="stk_filter_btn" onclick="runStockFilter();" class="btn btn-sm btn-warning flex-fill" style="background:#e37209; border-color:#e37209; color:#fff; font-weight:700; height:34px;">
                    Search
                </button>
                <button type="button" onclick="resetStockFilter();" class="btn btn-sm btn-secondary" style="height:34px; font-weight:600;" title="Reset Filters">
                    Reset
                </button>
            </div>
        </div>
    </div>

    <!-- Main Stock Table Container -->
    <div class="stk-card">
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap" style="gap:8px;">
            <h5 class="m-0" id="report_title" style="font-size:15px; font-weight:700; color: var(--erp-accent-text);">
                <i class="i-Folder-Archive mr-1"></i> Finished Goods (FG) Stock List
            </h5>
            <span id="stk_loading" style="display:none; font-size:12px; color: var(--erp-cyan-bright); font-weight:600;">Loading stock...</span>
        </div>
        <div id="table_show">
            <?php $this->load->view('stock/show_table', array('res2' => $res2)); ?>
        </div>
        <div id="stk_quarantine_panel" style="display:none;">
            <div class="d-flex justify-content-between align-items-center flex-wrap mb-2" style="gap:8px;">
                <div style="font-size:12px;color:var(--erp-text-muted);">
                    Customer-returned FG items physically received at factory are kept <strong>separate from Saleable FG</strong> with their reported defect (kami) until QC takes Restock / Rework / Scrap action.
                </div>
                <a class="stk-btn primary" href="<?php echo base_url() . 'index.php/Welcome/home?Dispatch/sales_return_list'; ?>">
                    Manage Quarantine Actions (Restock / Rework / Scrap) &rarr;
                </a>
            </div>
            <div class="table-responsive">
                <table class="stk-mv-tbl">
                    <thead>
                        <tr>
                            <th>SRN / Orig Invoice</th>
                            <th>Customer</th>
                            <th>FG Product &amp; Grade</th>
                            <th>Spool Nos.</th>
                            <th>Reported Defect / Kami</th>
                            <th class="text-right">Rec. Wt (Kg)</th>
                            <th class="text-right">Quarantine Rem.</th>
                            <th>Disposition Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($quarantine_items)) { ?>
                            <tr><td colspan="8" class="text-center" style="padding:24px;color:var(--erp-text-muted);">No customer-returned FG items currently in Quarantine.</td></tr>
                        <?php } else { foreach ($quarantine_items as $q) { $rq = floatval($q['remaining_quarantine_qty']); ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($q['srn_no']); ?></strong><div style="font-size:11px;color:var(--erp-text-muted);">Inv #<?php echo htmlspecialchars($q['dispatch_no']); ?> &bull; Rec: <?php echo !empty($q['received_date']) ? date('d-m-Y', strtotime($q['received_date'])) : '-'; ?></div></td>
                                <td><strong><?php echo htmlspecialchars($q['customer_name']); ?></strong></td>
                                <td><strong><?php echo htmlspecialchars($q['product_name']); ?></strong><?php if (!empty($q['grade_name'])) echo ' <span style="color:#e37209;font-weight:700;">(' . htmlspecialchars($q['grade_name']) . ')</span>'; ?></td>
                                <td><?php echo htmlspecialchars($q['returned_spool_nos'] ?: '-'); ?></td>
                                <td><strong style="color:#dc2626;"><?php echo htmlspecialchars($q['defect_category']); ?></strong><?php if (!empty($q['defect_details'])) echo '<div style="font-size:11px;color:var(--erp-text-muted);">' . htmlspecialchars($q['defect_details']) . '</div>'; ?></td>
                                <td class="text-right" style="font-weight:700;"><?php echo number_format(floatval($q['return_qty']), 2); ?></td>
                                <td class="text-right" style="font-weight:900;color:<?php echo $rq > 0.01 ? '#e37209' : '#16a34a'; ?>;"><?php echo number_format($rq, 2); ?> Kg</td>
                                <td>
                                    <strong><?php echo htmlspecialchars($q['disposition_status']); ?></strong>
                                    <div style="font-size:10.5px;color:var(--erp-text-muted);">
                                        <?php if (floatval($q['restocked_qty']) > 0) echo 'FG:' . number_format(floatval($q['restocked_qty']), 1) . ' '; ?>
                                        <?php if (floatval($q['rework_qty']) > 0) echo 'Rework:' . number_format(floatval($q['rework_qty']), 1) . ' '; ?>
                                        <?php if (floatval($q['scrap_qty']) > 0) echo 'Scrap:' . number_format(floatval($q['scrap_qty']), 1); ?>
                                    </div>
                                </td>
                            </tr>
                        <?php } } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Recent Stock Movement Audit Log -->
    <div class="stk-card">
        <div class="d-flex justify-content-between align-items-center mb-2" style="cursor:pointer;" onclick="$('#stk_moves_body').slideToggle(150);">
            <h5 class="m-0" style="font-size:14px; font-weight:700; color: var(--erp-cyan);">
                Recent Stock Movement Ledger (Store &rarr; WIP &rarr; Production &rarr; FG) — Last <?php echo count($recent_moves); ?>
            </h5>
            <span style="font-size:11.5px; color: var(--erp-text-muted);">Click to Expand / Collapse &#9662;</span>
        </div>
        <div id="stk_moves_body" style="display:none; margin-top:10px;" class="table-responsive">
            <table class="stk-mv-tbl">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>In / Out</th>
                        <th>Flow</th>
                        <th>Dept</th>
                        <th>Item / Spec</th>
                        <th>Grade</th>
                        <th class="text-right">Weight (Kg)</th>
                        <th class="text-right">Reels / Coils</th>
                        <th>Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recent_moves)) { ?>
                        <tr><td colspan="9" class="text-center" style="color: var(--erp-text-muted); padding:16px;">No stock movements recorded yet.</td></tr>
                    <?php } else {
                        foreach ($recent_moves as $mv) {
                            $is_in = (strtoupper((string)$mv['inout']) === 'IN');
                            $mv_name = !empty($mv['pname']) ? $mv['pname'] : (!empty($mv['spec_label']) ? $mv['spec_label'] : 'Item');
                            $mv_grade = !empty($mv['gname']) ? $mv['gname'] : '-';
                    ?>
                        <tr>
                            <td style="white-space:nowrap; color: var(--erp-text-muted);"><?php echo !empty($mv['entry_date']) ? date('d-m-Y', strtotime($mv['entry_date'])) : '-'; ?></td>
                            <td>
                                <span style="display:inline-block; padding:2px 7px; border-radius:4px; font-size:10.5px; font-weight:700; <?php echo $is_in ? 'background:rgba(34,197,94,0.18); color: var(--erp-green);' : 'background:rgba(239,68,68,0.18); color: var(--erp-red);'; ?>">
                                    <?php echo $is_in ? '+ IN' : '- OUT'; ?>
                                </span>
                            </td>
                            <td style="white-space:nowrap; font-size:11.5px;"><?php echo htmlspecialchars($mv['in_from'] . ' -> ' . $mv['out_to']); ?></td>
                            <td><span style="font-weight:700; color:<?php echo ($mv['stock_dept'] === 'FG') ? '#4ade80' : '#fbbf24'; ?>;"><?php echo htmlspecialchars($mv['stock_dept']); ?></span></td>
                            <td style="font-weight:600; color: var(--erp-text-strong);"><?php echo htmlspecialchars($mv_name); ?></td>
                            <td><span style="color: var(--erp-cyan); font-weight:700;"><?php echo htmlspecialchars($mv_grade); ?></span></td>
                            <td class="text-right" style="font-weight:700;"><?php echo number_format(floatval($mv['weight']), 2); ?></td>
                            <td class="text-right"><?php echo intval($mv['no_of_coils']); ?></td>
                            <td style="color: var(--erp-text-muted); font-size:11.5px;"><?php echo htmlspecialchars($mv['remarks']); ?></td>
                        </tr>
                    <?php } } ?>
                </tbody>
            </table>
        </div>
    </div>
    <!-- Stock Add / Correct Modal Popup -->
    <div id="stkAdjModal" class="stk-modal-backdrop" onclick="if(event.target===this) closeStockModal();">
        <div class="stk-modal-box">
            <div class="stk-modal-hdr">
                <h5 id="stkModalTitle">&#9998; Add / Adjust FG &amp; WIP Stock</h5>
                <button type="button" class="stk-modal-close" onclick="closeStockModal();" title="Close">&times;</button>
            </div>
            <div class="stk-modal-body">
                <input type="hidden" id="sm_stock_id" value="0" />
                <input type="hidden" id="sm_product_id" value="0" />

                <div class="form-row">
                    <div class="col-md-6 mb-2">
                        <label>Department (FG / WIP) <span style="color:#ef4444;">*</span></label>
                        <select class="form-control" id="sm_dept">
                            <option value="FG">FG — Finished Goods (Ready Stock)</option>
                            <option value="WIP">WIP — Work In Progress (On Floor)</option>
                        </select>
                    </div>
                    <div class="col-md-6 mb-2">
                        <label>Packing Type <span style="color:#ef4444;">*</span></label>
                        <select class="form-control" id="sm_spool_coil">
                            <option value="Wooden Reel">Wooden Reel</option>
                            <option value="Reel">Reel</option>
                            <option value="Spool">Spool</option>
                            <option value="Bobbin">Bobbin</option>
                            <option value="Coil">Coil</option>
                            <option value="Bundle">Bundle</option>
                        </select>
                    </div>

                    <div class="col-md-12 mb-2 stk-prod-dd">
                        <label>Search &amp; Select Product (or type custom Wire/Rope Spec) <span style="color:#ef4444;">*</span></label>
                        <input type="text" class="form-control" id="sm_product_search" autocomplete="off"
                               placeholder="Type to search product e.g. 1.50 mm Strand, SS 0.30, GI 0.40, 7x7..."
                               onfocus="filterStockProducts()" oninput="onStockProdInput()" />
                        <div id="sm_prod_menu" class="stk-prod-menu"></div>
                        <small id="sm_prod_hint" style="font-size:11px; color:var(--erp-text-muted); display:block; margin-top:3px;"></small>
                    </div>

                    <div class="col-md-6 mb-2">
                        <label>Grade (SS / GI)</label>
                        <select class="form-control" id="sm_grade_id">
                            <option value="0">-- Auto / Unspecified --</option>
                            <?php if (!empty($grade)) { foreach ($grade as $g) { ?>
                                <option value="<?php echo (int)$g['id']; ?>"><?php echo htmlspecialchars($g['name']); ?></option>
                            <?php } } ?>
                        </select>
                    </div>
                    <div class="col-md-3 mb-2">
                        <label>Size (mm)</label>
                        <input type="text" class="form-control" id="sm_size" placeholder="e.g. 1.50" />
                    </div>
                    <div class="col-md-3 mb-2">
                        <label>Dia (mm)</label>
                        <input type="text" class="form-control" id="sm_dia" placeholder="e.g. 1.50" />
                    </div>

                    <div class="col-md-4 mb-2">
                        <label>Reels / Spools / Coils</label>
                        <input type="number" min="0" step="1" class="form-control" id="sm_coils" value="0" />
                    </div>
                    <div class="col-md-4 mb-2">
                        <label>Weight (Kg) <span style="color:#ef4444;">*</span></label>
                        <input type="number" min="0" step="0.01" class="form-control" id="sm_weight" value="0" />
                    </div>
                    <div class="col-md-4 mb-2">
                        <label>Unit</label>
                        <select class="form-control" id="sm_unit">
                            <?php if (!empty($unit)) { foreach ($unit as $u) { ?>
                                <option value="<?php echo (int)$u['unit_id']; ?>" <?php echo ((int)$u['unit_id'] === 1) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($u['name']); ?>
                                </option>
                            <?php } } else { ?>
                                <option value="1">Kg</option>
                            <?php } ?>
                        </select>
                    </div>

                    <div class="col-md-12 mb-1">
                        <label>Adjustment / Entry Remarks (Optional — saved in Stock Ledger)</label>
                        <input type="text" class="form-control" id="sm_remarks" placeholder="e.g. Opening WIP balance / Physical count correction..." />
                    </div>
                </div>
                <div id="sm_mode_note" style="font-size:11.5px; color:var(--erp-cyan); margin-top:6px;"></div>
            </div>
            <div class="stk-modal-ftr">
                <button type="button" class="stk-btn" onclick="closeStockModal();">Cancel</button>
                <button type="button" id="sm_save_btn" class="stk-btn primary" onclick="saveStockModal();">&#10003; Save Stock</button>
            </div>
        </div>
    </div>
</div>

<script>
    var stkFilterTimer = null;
    var STK_PRODUCTS = <?php echo json_encode($products_list); ?>;
    var STK_GRADES = <?php echo json_encode(!empty($grade) ? $grade : array()); ?>;

    function changeDept(deptName) {
        $('#dept').val(deptName);
        $('.stk-tab-btn').removeClass('active');
        $('#stk_tab_' + deptName).addClass('active');

        if (deptName === 'RET') {
            $('#report_title').html('<i class="i-Repeat-2 mr-1"></i> Returned / Rejected FG Quarantine (Separate from Saleable FG)');
            $('#table_show').hide();
            $('#stk_quarantine_panel').show();
            return;
        }
        $('#stk_quarantine_panel').hide();
        $('#table_show').show();

        if (deptName === 'WIP') {
            $('#report_title').html('<i class="i-Folder-Archive mr-1"></i> Work In Progress (WIP — On Floor / Machines) Stock');
        } else if (deptName === 'ALL') {
            $('#report_title').html('<i class="i-Folder-Archive mr-1"></i> All Factory Stock (FG + WIP Combined)');
        } else {
            $('#report_title').html('<i class="i-Folder-Archive mr-1"></i> Finished Goods (FG) Stock List');
        }
        runStockFilter();
    }

    function debouncedStockFilter() {
        clearTimeout(stkFilterTimer);
        stkFilterTimer = setTimeout(runStockFilter, 260);
    }

    function resetStockFilter() {
        $('#grade_text').val('');
        $('#material_filter').val('');
        $('#grade').val('');
        $('#dia').val('');
        $('#spool_coil').val('');
        runStockFilter();
    }

    function runStockFilter() {
        $('#stk_loading').show();
        jQuery.post("<?php echo base_url() . 'index.php/Store/stocklist'; ?>",
        {
            dept: $('#dept').val(),
            grade_text: $('#grade_text').val(),
            material_filter: $('#material_filter').val(),
            grade: $('#grade').val(),
            dia: $('#dia').val(),
            spool_coil: $('#spool_coil').val(),
            search1: '1'
        },
        function(html) {
            $('#table_show').html(html);
            $('#stk_loading').hide();
        });
    }

    // ---- Sortable Stock Table (ASC / DESC on any column header click) ----
    function sortStockTable(thEl) {
        var $th = $(thEl);
        var colIdx = parseInt($th.attr('data-sort-col'), 10);
        var sortType = $th.attr('data-sort-type') || 'text';
        var $tbl = $th.closest('table');
        var $tbody = $tbl.find('tbody');
        var rows = $tbody.find('tr').toArray();
        if (rows.length <= 1) return;

        var newDir = $th.hasClass('sorted-asc') ? 'desc' : 'asc';
        $tbl.find('thead th.stkt-sort-th').removeClass('sorted-asc sorted-desc').find('.stkt-sort-icon').html('&#8645;');
        $th.addClass(newDir === 'asc' ? 'sorted-asc' : 'sorted-desc');
        $th.find('.stkt-sort-icon').html(newDir === 'asc' ? '&#9650;' : '&#9660;');

        rows.sort(function(a, b) {
            var $ca = $(a).children('td').eq(colIdx);
            var $cb = $(b).children('td').eq(colIdx);
            var va = $ca.attr('data-sort-val');
            var vb = $cb.attr('data-sort-val');
            if (va === undefined) va = $ca.text().trim();
            if (vb === undefined) vb = $cb.text().trim();

            if (sortType === 'num') {
                var na = parseFloat(va); if (isNaN(na)) na = 0;
                var nb = parseFloat(vb); if (isNaN(nb)) nb = 0;
                return newDir === 'asc' ? (na - nb) : (nb - na);
            }
            var sa = String(va).toLowerCase();
            var sb = String(vb).toLowerCase();
            if (sa < sb) return newDir === 'asc' ? -1 : 1;
            if (sa > sb) return newDir === 'asc' ? 1 : -1;
            return 0;
        });

        $.each(rows, function(_, r) { $tbody.append(r); });
    }

    // ---- Add / Correct Stock Modal ----
    function openStockModal(btnEl) {
        $('#sm_prod_menu').hide();
        $('#sm_remarks').val('');
        $('#sm_save_btn').prop('disabled', false);

        if (btnEl) {
            var $b = $(btnEl);
            var sid = parseInt($b.attr('data-stock-id'), 10) || 0;
            var dept = $b.attr('data-dept') || 'FG';
            var pid = parseInt($b.attr('data-product-id'), 10) || 0;
            var pname = $b.attr('data-product-name') || '';
            var slbl = $b.attr('data-spec-label') || pname;
            var gid = parseInt($b.attr('data-grade-id'), 10) || 0;
            var sz = $b.attr('data-size') || '';
            var dia = $b.attr('data-dia') || sz;
            var pack = $b.attr('data-spool-coil') || (dept === 'FG' ? 'Wooden Reel' : 'Bobbin');
            var coils = Math.max(0, parseInt($b.attr('data-coils'), 10) || 0);
            var wt = Math.max(0, parseFloat($b.attr('data-weight')) || 0);
            var unit = parseInt($b.attr('data-unit'), 10) || 1;

            $('#stkModalTitle').html('&#9998; Correct / Adjust Stock Record #' + sid);
            $('#sm_stock_id').val(sid);
            $('#sm_product_id').val(pid);
            $('#sm_dept').val(dept);
            $('#sm_product_search').val(slbl);
            $('#sm_prod_hint').text(pid > 0 ? ('Linked Product ID #' + pid) : 'Custom spec label (select from list to link a Product ID)');
            $('#sm_grade_id').val(gid);
            $('#sm_size').val(sz);
            $('#sm_dia').val(dia);
            if ($('#sm_spool_coil option[value="' + pack.replace(/"/g, '') + '"]').length === 0 && pack !== '') {
                $('#sm_spool_coil').append($('<option>', { value: pack, text: pack }));
            }
            $('#sm_spool_coil').val(pack);
            $('#sm_coils').val(coils);
            $('#sm_weight').val(wt);
            $('#sm_unit').val(unit);
            $('#sm_save_btn').html('&#10003; Update Stock');
            $('#sm_mode_note').text('Editing this record updates exact stock balance (never negative) and logs the difference in Stock Ledger.');
        } else {
            var curTab = $('#dept').val();
            var defDept = (curTab === 'WIP') ? 'WIP' : 'FG';
            $('#stkModalTitle').html('&#10010; Add New ' + defDept + ' Stock Item');
            $('#sm_stock_id').val(0);
            $('#sm_product_id').val(0);
            $('#sm_dept').val(defDept);
            $('#sm_spool_coil').val(defDept === 'WIP' ? 'Bobbin' : 'Wooden Reel');
            $('#sm_product_search').val('');
            $('#sm_prod_hint').text('Search and click a product from master, or type a custom wire/strand/rope spec.');
            $('#sm_grade_id').val(0);
            $('#sm_size').val('');
            $('#sm_dia').val('');
            $('#sm_coils').val(0);
            $('#sm_weight').val('');
            $('#sm_unit').val(1);
            $('#sm_save_btn').html('&#10003; Add Stock');
            $('#sm_mode_note').text('If this Product + Dept + Grade already exists, entered weight/coils will be added to it automatically.');
        }

        $('#stkAdjModal').addClass('open');
        setTimeout(function() {
            if (!btnEl) $('#sm_product_search').focus();
            else $('#sm_weight').focus().select();
        }, 80);
    }

    function closeStockModal() {
        $('#stkAdjModal').removeClass('open');
        $('#sm_prod_menu').hide();
    }

    function onStockProdInput() {
        // Clear product_id when user edits text manually unless re-selected
        $('#sm_product_id').val(0);
        $('#sm_prod_hint').text('Click a matching product below, or keep as custom spec label.');
        filterStockProducts();
    }

    function filterStockProducts() {
        var q = ($('#sm_product_search').val() || '').trim().toLowerCase();
        var matches = [];
        for (var i = 0; i < STK_PRODUCTS.length; i++) {
            var p = STK_PRODUCTS[i];
            var nm = (p.name || '').toLowerCase();
            var sz = (p.size || '').toLowerCase();
            if (q === '' || nm.indexOf(q) !== -1 || sz.indexOf(q) !== -1) {
                matches.push(p);
                if (matches.length >= 30) break;
            }
        }
        var $menu = $('#sm_prod_menu');
        if (matches.length === 0) {
            $menu.hide();
            return;
        }
        var html = '';
        for (var j = 0; j < matches.length; j++) {
            var it = matches[j];
            var badge = it.product_type ? ('[' + it.product_type + '] ') : '';
            var szTxt = it.size ? (it.size + ' mm') : '';
            html += '<div class="stk-prod-item" onmousedown="selectStockProduct(' + it.product_id + ')">'
                  + '<span>' + $('<div>').text(it.name || '').html() + '</span>'
                  + '<small>' + $('<div>').text(badge + szTxt).html() + '</small>'
                  + '</div>';
        }
        $menu.html(html).show();
    }

    function selectStockProduct(pid) {
        for (var i = 0; i < STK_PRODUCTS.length; i++) {
            var p = STK_PRODUCTS[i];
            if (parseInt(p.product_id, 10) === parseInt(pid, 10)) {
                $('#sm_product_id').val(p.product_id);
                $('#sm_product_search').val(p.name || '');
                $('#sm_prod_hint').text('Linked Product ID #' + p.product_id + (p.product_type ? (' • ' + p.product_type) : ''));
                if (p.size) { $('#sm_size').val(p.size); $('#sm_dia').val(p.outer_dia_1 || p.size); }
                if (p.unit_id && $('#sm_unit option[value="' + p.unit_id + '"]').length) {
                    $('#sm_unit').val(p.unit_id);
                }
                // Auto-match grade from product name
                var upName = String(p.name || '').toUpperCase();
                for (var g = 0; g < STK_GRADES.length; g++) {
                    var gn = String(STK_GRADES[g].name || '').toUpperCase().trim();
                    if (gn && upName.indexOf(gn) !== -1) {
                        $('#sm_grade_id').val(STK_GRADES[g].id);
                        break;
                    }
                }
                break;
            }
        }
        $('#sm_prod_menu').hide();
    }

    $(document).off('click.stkProdDd').on('click.stkProdDd', function(e) {
        if (!$(e.target).closest('.stk-prod-dd').length) {
            $('#sm_prod_menu').hide();
        }
    });

    function saveStockModal() {
        var stock_id = parseInt($('#sm_stock_id').val(), 10) || 0;
        var product_id = parseInt($('#sm_product_id').val(), 10) || 0;
        var spec_label = ($('#sm_product_search').val() || '').trim();
        var dept = $('#sm_dept').val();
        var spool_coil = $('#sm_spool_coil').val();
        var grade_id = parseInt($('#sm_grade_id').val(), 10) || 0;
        var size = ($('#sm_size').val() || '').trim();
        var dia = ($('#sm_dia').val() || '').trim();
        var no_of_coils = Math.max(0, parseInt($('#sm_coils').val(), 10) || 0);
        var weight = parseFloat($('#sm_weight').val());
        var unit = parseInt($('#sm_unit').val(), 10) || 1;
        var remarks = ($('#sm_remarks').val() || '').trim();

        if (product_id <= 0 && spec_label === '') {
            alert('Please select a Product or enter an Item / Spec Name.');
            $('#sm_product_search').focus();
            return;
        }
        if (isNaN(weight) || weight < 0) {
            alert('Weight must be 0 or greater.');
            $('#sm_weight').focus();
            return;
        }

        $('#sm_save_btn').prop('disabled', true).text('Saving...');
        jQuery.post("<?php echo base_url() . 'index.php/Store/direct_stock_save'; ?>",
        {
            stock_id: stock_id,
            product_id: product_id,
            spec_label: spec_label,
            dept: dept,
            spool_coil: spool_coil,
            grade_id: grade_id,
            size: size,
            dia: dia,
            oil: '',
            no_of_coils: no_of_coils,
            weight: weight,
            unit: unit,
            remarks: remarks
        },
        function(resp) {
            var txt = String(resp || '').trim();
            if (txt === 'Save' || txt === 'Update') {
                closeStockModal();
                if (typeof fun_message === 'function') {
                    fun_message('success', 'Success', (txt === 'Save' ? 'Stock added successfully.' : 'Stock updated successfully.'), 'toast-bottom-right');
                }
                // Switch to saved dept tab if currently on a different single-dept tab
                var curTab = $('#dept').val();
                if (curTab !== 'ALL' && curTab !== dept) {
                    changeDept(dept);
                } else {
                    runStockFilter();
                }
            } else {
                alert(txt || 'Error saving stock record.');
                $('#sm_save_btn').prop('disabled', false).html('&#10003; Save Stock');
            }
        }).fail(function() {
            alert('Network error while saving stock record.');
            $('#sm_save_btn').prop('disabled', false).html('&#10003; Save Stock');
        });
    }
</script>

<?php $this->load->view('js/product_js'); ?>
