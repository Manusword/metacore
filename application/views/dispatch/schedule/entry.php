<?php
$is_edit = (!empty($res2[0]['schedule_id']));
$hdr = $is_edit ? $res2[0] : array();

$entry_date = !empty($hdr['schedule_save_date']) ? $this->Base->change_date_dmy($hdr['schedule_save_date']) : date('d-m-Y');
$customer_po_date = !empty($hdr['customer_po_date']) ? $this->Base->change_date_dmy($hdr['customer_po_date']) : date('d-m-Y');
$cur_customer = !empty($hdr['customer_id']) ? intval($hdr['customer_id']) : 0;
$cur_po_no = isset($hdr['customer_po']) ? $hdr['customer_po'] : '';
$cur_month = !empty($hdr['actual_month']) ? $hdr['actual_month'] : date('Ym');
$cur_bill_type = !empty($hdr['type_of_bill']) ? $hdr['type_of_bill'] : 'Tax Invoice';
$cur_supply = isset($hdr['supply']) ? $hdr['supply'] : '0';
$cur_priority = !empty($hdr['priority']) ? $hdr['priority'] : 'Normal';
$cur_remarks = isset($hdr['remarks']) ? $hdr['remarks'] : '';

$fg_list = (isset($fg_products) && is_array($fg_products)) ? $fg_products : array();
$grade_list = (isset($grade) && is_array($grade)) ? $grade : array();

$g_id_by_name = array();
foreach ($grade_list as $gr) {
    $g_id_by_name[strtoupper(trim($gr['name']))] = intval($gr['id']);
}

$default_due_dmy = date('d-m-Y', strtotime('+10 days'));
$existing_rows = (isset($res3) && is_array($res3) && count($res3) > 0) ? $res3 : array(array());
?>

<style>
    .ord-wrap { color: var(--erp-text); }
    .ord-head {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
        gap: 12px; margin-bottom: 14px; padding-bottom: 12px; border-bottom: 1px solid var(--erp-border);
    }
    .ord-title { margin: 0; font-size: 20px; font-weight: 700; color: var(--erp-text-strong); display: flex; align-items: center; gap: 10px; }
    .ord-pill {
        display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 11px; font-weight: 700;
        background: var(--erp-accent-soft); color: var(--erp-accent-text); border: 1px solid rgba(227,114,9,0.4);
    }
    .ord-sub { font-size: 12px; color: var(--erp-text-muted); margin-top: 2px; }
    .ord-btns { display: flex; flex-wrap: wrap; gap: 8px; }
    .ord-btn {
        display: inline-flex; align-items: center; gap: 6px; padding: 7px 13px; border-radius: 6px;
        font-size: 12px; font-weight: 700; cursor: pointer; text-decoration: none !important;
        border: 1px solid var(--erp-border-strong); background: var(--erp-surface-raised); color: var(--erp-text-strong) !important;
    }
    .ord-btn:hover { background: var(--erp-row-hover); border-color: #e37209; color: var(--erp-text-strong) !important; }
    .ord-btn.primary { background: #e37209; border-color: #e37209; color: #ffffff !important; }
    .ord-btn.primary:hover { background: #cf6506; }

    .ord-card {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-radius: 10px;
        padding: 16px 18px; margin-bottom: 14px; box-shadow: var(--erp-shadow);
    }
    .ord-sec-title {
        display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;
        font-size: 12.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;
        color: var(--erp-accent-text); padding-bottom: 8px; margin-bottom: 12px; border-bottom: 1px solid var(--erp-border);
    }
    .ord-lbl { display: block; font-size: 11px; font-weight: 600; color: var(--erp-text-label); margin-bottom: 4px; }
    .ord-lbl .req { color: var(--erp-red); }
    .ord-wrap .form-control {
        background-color: var(--erp-input-bg) !important; border: 1px solid var(--erp-border-strong) !important;
        color: var(--erp-text-strong) !important; border-radius: 6px !important; height: 35px; font-size: 12.5px;
    }
    .ord-wrap .form-control[readonly] { background-color: var(--erp-input-ro) !important; color: var(--erp-cyan) !important; font-weight: 700; }

    .ord-row-card {
        background: var(--erp-surface-2); border: 1px solid var(--erp-border); border-radius: 8px;
        padding: 10px 12px; margin-bottom: 10px;
    }
    .ord-row-grid {
        display: grid;
        grid-template-columns: minmax(175px, 2fr) 100px 110px 84px 92px 94px 92px 104px 90px minmax(95px, 1fr) 34px;
        gap: 7px; align-items: start;
    }
    @media (max-width: 1280px) { .ord-row-grid { grid-template-columns: repeat(4, minmax(120px, 1fr)); } }
    .ord-flbl { display: block; font-size: 10px; font-weight: 700; text-transform: uppercase; color: var(--erp-text-muted); margin-bottom: 3px; }
    .ord-rm-btn {
        width: 34px; height: 35px; border-radius: 6px; border: 1px solid rgba(239,68,68,0.45);
        background: var(--erp-red-soft); color: var(--erp-red); font-size: 16px; font-weight: 700; cursor: pointer;
    }
    .ord-rm-btn:hover { background: #dc2626; color: #ffffff; border-color: #dc2626; }

    .ord-summary {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
        gap: 12px; padding: 12px 14px; background: var(--erp-surface-3); border: 1px solid var(--erp-border); border-radius: 8px; margin-top: 10px;
    }
    .ord-add-btn {
        background: var(--erp-accent-soft); border: 1px dashed #e37209; color: var(--erp-accent-text);
        padding: 7px 15px; border-radius: 7px; font-size: 12px; font-weight: 700; cursor: pointer;
    }
    .ord-add-btn:hover { background: #e37209; color: #ffffff; border-style: solid; }
    .ord-save-btn {
        background: linear-gradient(135deg, #e37209, #c85f04); border: none; color: #ffffff !important;
        padding: 10px 28px; border-radius: 7px; font-size: 13.5px; font-weight: 700; cursor: pointer;
        box-shadow: 0 4px 12px rgba(227,114,9,0.28);
    }
    .ord-save-btn:hover { transform: translateY(-1px); }
</style>

<div class="main-content ord-wrap">
    <div class="ord-head">
        <div>
            <h1 class="ord-title">
                <span><?php echo $is_edit ? 'Edit Customer Order' : 'New Customer Order (Wire Rope &amp; Strand)'; ?></span>
                <span class="ord-pill">CONNECTED TO PRODUCTION PLAN &amp; DISPATCH</span>
            </h1>
            <div class="ord-sub">
                Order entry automatically feeds the Production Plan Shortage Dashboard &amp; Urgent/FIFO Dispatch Queue
            </div>
        </div>
        <div class="ord-btns">
            <a class="ord-btn" href="<?php echo base_url() . 'index.php/Welcome/home?Dispatch/schedule_list'; ?>"><i class="i-Receipt-4"></i> Customer Orders List</a>
            <a class="ord-btn primary" href="<?php echo base_url() . 'index.php/Welcome/home?Production/plan'; ?>"><i class="i-Calendar-4"></i> Production Plan Board</a>
        </div>
    </div>

    <input type="hidden" id="ord_id" value="<?php echo $is_edit ? intval($hdr['schedule_id']) : ''; ?>">
    <input type="hidden" id="ord_url" value="<?php echo $this->uri->segment(1) . '/' . $this->uri->segment(2) . '/' . $this->uri->segment(3); ?>">

    <!-- Section 1: Customer & Order Info -->
    <div class="ord-card">
        <div class="ord-sec-title">
            <span>1. Customer &amp; PO Details</span>
            <span style="font-size:11px; color:var(--erp-text-muted); text-transform:none; font-weight:500;">Priority &amp; Due Date control machine planning and dispatch order</span>
        </div>

        <div class="form-row">
            <div class="col-md-4 col-sm-6 mb-2">
                <label class="ord-lbl" style="display:flex; justify-content:space-between;">
                    <span>Customer <span class="req">*</span></span>
                    <a href="<?php echo base_url() . 'index.php/Welcome/home?Customer/add'; ?>" target="_blank" style="font-size:10px; color:var(--erp-cyan) !important; text-decoration:none;">+ Add Customer</a>
                </label>
                <select class="form-control" id="ord_customer" onchange="onOrdCustomerChange();">
                    <option value="">-- Select Customer --</option>
                    <?php foreach ($customer as $c) { ?>
                        <option value="<?php echo intval($c['id']); ?>" <?php if ($cur_customer === intval($c['id'])) echo 'selected'; ?>>
                            <?php echo htmlspecialchars($c['name'] . (!empty($c['city']) ? ' (' . $c['city'] . ')' : '')); ?>
                        </option>
                    <?php } ?>
                </select>
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="ord-lbl" style="display:flex; justify-content:space-between; align-items:center;">
                    <span>Customer PO / Order No.</span>
                    <a href="javascript:void(0)" onclick="fillAutoOrdPoNo();" style="font-size:10px; font-weight:700; color:var(--erp-accent-text) !important; text-decoration:none;" title="Generate SO-YYYYMMDD-XX">⚡ Auto</a>
                </label>
                <input type="text" class="form-control" id="ord_po_no" placeholder="Auto SO-<?php echo date('Ymd'); ?>-01" value="<?php echo htmlspecialchars($cur_po_no); ?>">
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="ord-lbl">PO / Order Date (FIFO) <span class="req">*</span></label>
                <input type="text" class="form-control" id="ord_po_date" placeholder="DD-MM-YYYY" value="<?php echo htmlspecialchars($customer_po_date); ?>">
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="ord-lbl">Order Priority <span class="req">*</span></label>
                <select class="form-control" id="ord_priority" onchange="syncHeaderPriorityToRows();">
                    <option value="Urgent" <?php if ($cur_priority === 'Urgent') echo 'selected'; ?>>Urgent (Send First)</option>
                    <option value="High" <?php if ($cur_priority === 'High') echo 'selected'; ?>>High</option>
                    <option value="Normal" <?php if ($cur_priority === 'Normal') echo 'selected'; ?>>Normal (FIFO)</option>
                    <option value="Low" <?php if ($cur_priority === 'Low') echo 'selected'; ?>>Low</option>
                </select>
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="ord-lbl">Bill Type</label>
                <select class="form-control" id="ord_bill_type">
                    <option value="Tax Invoice" <?php if ($cur_bill_type === 'Tax Invoice') echo 'selected'; ?>>Tax Invoice</option>
                    <option value="Rejection Invoice" <?php if ($cur_bill_type === 'Rejection Invoice') echo 'selected'; ?>>Rejection Invoice</option>
                </select>
            </div>
        </div>
        <input type="hidden" id="ord_entry_date" value="<?php echo htmlspecialchars($entry_date); ?>">
        <input type="hidden" id="ord_actual_month" value="<?php echo htmlspecialchars($cur_month); ?>">
        <input type="hidden" id="ord_supply" value="<?php echo htmlspecialchars($cur_supply); ?>">
    </div>

    <!-- Section 2: Rope & Strand Order Items -->
    <div class="ord-card">
        <div class="ord-sec-title">
            <span>2. Wire Rope &amp; Strand Items Ordered</span>
            <span style="font-size:11px; color:var(--erp-text-muted); text-transform:none; font-weight:500;">Add 1 or multiple sizes in a single Customer PO; each item tracks its own Production Plan &amp; FG Stock</span>
        </div>

        <div id="ord_rows_wrap">
            <?php
            foreach ($existing_rows as $idx => $w) {
                $r_det_id = !empty($w['details_id']) ? intval($w['details_id']) : '';
                $r_pid = !empty($w['product_id']) ? intval($w['product_id']) : 0;
                $r_gid = !empty($w['product_grade']) ? intval($w['product_grade']) : 0;
                $r_pack = !empty($w['packing_type']) ? $w['packing_type'] : (!empty($w['oil']) ? $w['oil'] : 'Wooden Reel');
                $r_rate = isset($w['rate']) ? $w['rate'] : '';
                $r_qty = isset($w['order_qty']) ? $w['order_qty'] : '';
                $r_mtr = isset($w['order_mtr']) && floatval($w['order_mtr']) > 0 ? $w['order_mtr'] : '';
                $r_amt = isset($w['amt']) ? $w['amt'] : '';
                $r_due = !empty($w['to_date']) ? $this->Base->change_date_dmy($w['to_date']) : $default_due_dmy;
                $r_prio = !empty($w['priority']) ? $w['priority'] : $cur_priority;
                $r_rem = isset($w['proremarks']) ? $w['proremarks'] : '';
            ?>
            <div class="ord-row-card">
                <input type="hidden" class="ord-det-id" value="<?php echo $r_det_id; ?>">
                <div class="ord-row-grid">
                    <div>
                        <label class="ord-flbl">Rope / Strand Product (FG) *</label>
                        <select class="form-control ord-prod" onchange="onOrdProdChange(this);">
                            <option value="">-- Select FG Product --</option>
                            <?php foreach ($fg_list as $fp) { ?>
                                <option value="<?php echo intval($fp['product_id']); ?>"
                                        data-rate="<?php echo floatval($fp['sales_rate']); ?>"
                                        data-name="<?php echo htmlspecialchars($fp['name']); ?>"
                                        <?php if ($r_pid === intval($fp['product_id'])) echo 'selected'; ?>>
                                    <?php echo htmlspecialchars($fp['name']); ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>
                    <div>
                        <label class="ord-flbl">Grade *</label>
                        <select class="form-control ord-grade">
                            <option value="">Select</option>
                            <?php foreach ($grade_list as $gr) {
                                $gname_u = strtoupper(trim($gr['name']));
                                $g_tag = (strpos($gname_u, 'G3') === 0 || strpos($gname_u, 'SS') !== false) ? ' (SS)' : ' (GI)';
                            ?>
                                <option value="<?php echo intval($gr['id']); ?>" <?php if ($r_gid === intval($gr['id'])) echo 'selected'; ?>>
                                    <?php echo htmlspecialchars($gr['name'] . $g_tag); ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>
                    <div>
                        <label class="ord-flbl">Packing</label>
                        <select class="form-control ord-pack">
                            <?php foreach (array('Wooden Reel', 'Reel', 'Spool', 'Coil', 'Bundle') as $pk) { ?>
                                <option value="<?php echo $pk; ?>" <?php if ($r_pack === $pk) echo 'selected'; ?>><?php echo $pk; ?></option>
                            <?php } ?>
                        </select>
                    </div>
                    <div>
                        <label class="ord-flbl">Order Qty (Kg) *</label>
                        <input type="number" step="any" min="0" class="form-control ord-qty" placeholder="500" value="<?php echo htmlspecialchars($r_qty); ?>" oninput="recalcOrdRow(this, 'kg');">
                    </div>
                    <div>
                        <label class="ord-flbl">Order Mtr</label>
                        <input type="number" step="any" min="0" class="form-control ord-mtr" placeholder="Auto" value="<?php echo htmlspecialchars($r_mtr); ?>" oninput="recalcOrdRow(this, 'mtr');">
                    </div>
                    <div>
                        <label class="ord-flbl">Rate (₹/Kg)</label>
                        <input type="number" step="any" min="0" class="form-control ord-rate" placeholder="0" value="<?php echo htmlspecialchars($r_rate); ?>" oninput="recalcOrdRow(this, 'rate');">
                        <div class="ord-mg-badge" style="font-size:10px; font-weight:700; margin-top:3px; line-height:1.2;"></div>
                    </div>
                    <div>
                        <label class="ord-flbl">Amount (₹)</label>
                        <input type="text" readonly class="form-control ord-amt" value="<?php echo htmlspecialchars($r_amt); ?>">
                    </div>
                    <div>
                        <label class="ord-flbl">Delivery Due Date</label>
                        <input type="text" class="form-control ord-due" placeholder="DD-MM-YYYY" value="<?php echo htmlspecialchars($r_due); ?>">
                    </div>
                    <div>
                        <label class="ord-flbl">Priority</label>
                        <select class="form-control ord-rprio">
                            <option value="Urgent" <?php if ($r_prio === 'Urgent') echo 'selected'; ?>>Urgent</option>
                            <option value="High" <?php if ($r_prio === 'High') echo 'selected'; ?>>High</option>
                            <option value="Normal" <?php if ($r_prio === 'Normal') echo 'selected'; ?>>Normal</option>
                            <option value="Low" <?php if ($r_prio === 'Low') echo 'selected'; ?>>Low</option>
                        </select>
                    </div>
                    <div>
                        <label class="ord-flbl">Spec / Length Note</label>
                        <input type="text" class="form-control ord-rem" placeholder="e.g. 500m/reel" value="<?php echo htmlspecialchars($r_rem); ?>">
                    </div>
                    <div>
                        <label class="ord-flbl">&nbsp;</label>
                        <button type="button" class="ord-rm-btn" onclick="removeOrdRow(this);" title="Remove item">&times;</button>
                    </div>
                </div>
            </div>
            <?php } ?>
        </div>

        <!-- Live Past Experience & Recommended RM Lot / Process Recipe Advisor for Selected Order Item -->
        <div id="ord_recipe_advisor_box" style="display:none; margin-top:10px; padding:11px 14px; border-radius:9px; background:var(--erp-surface-2); border:1px solid rgba(16,185,129,0.42);"></div>

        <div class="ord-summary">
            <button type="button" class="ord-add-btn" onclick="addOrdRow();">+ Add Rope / Strand Item</button>
            <div style="display:flex; flex-wrap:wrap; gap:20px; align-items:center;">
                <div>
                    <div style="font-size:10px; color:var(--erp-text-muted); text-transform:uppercase;">Items</div>
                    <div style="font-size:16px; font-weight:800; color:var(--erp-text-strong);" id="ord_sum_cnt">0</div>
                </div>
                <div>
                    <div style="font-size:10px; color:var(--erp-text-muted); text-transform:uppercase;">Total Order Qty</div>
                    <div style="font-size:16px; font-weight:800; color:var(--erp-accent-text);" id="ord_sum_qty">0.00 Kg</div>
                </div>
                <div>
                    <div style="font-size:10px; color:var(--erp-text-muted); text-transform:uppercase;">Total Order Mtr</div>
                    <div style="font-size:16px; font-weight:800; color:var(--erp-cyan);" id="ord_sum_mtr">0 mtr</div>
                </div>
                <div>
                    <div style="font-size:10px; color:var(--erp-text-muted); text-transform:uppercase;">Total Order Value</div>
                    <div style="font-size:16px; font-weight:800; color:var(--erp-green);" id="ord_sum_amt">₹0.00</div>
                </div>
                <div>
                    <div style="font-size:10px; color:var(--erp-text-muted); text-transform:uppercase;">Est. Floor Profit</div>
                    <div style="font-size:16px; font-weight:800; color:var(--erp-green);" id="ord_sum_profit">₹0.00</div>
                </div>
            </div>
        </div>

        <div class="form-row mt-3 align-items-end">
            <div class="col-md-8 mb-2">
                <label class="ord-lbl">Order Remarks / Delivery Instructions</label>
                <input type="text" class="form-control" id="ord_comment" placeholder="Transporter, test certificate, special packing notes..." value="<?php echo htmlspecialchars($cur_remarks); ?>">
            </div>
            <div class="col-md-4 mb-2 text-right">
                <button type="button" class="ord-save-btn" id="ord_save_btn" onclick="saveCustomerOrder();">
                    <?php echo $is_edit ? 'Update Customer Order' : 'Save Customer Order'; ?>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Row Clone Template -->
<script type="text/template" id="ord_row_tpl">
    <div class="ord-row-card">
        <input type="hidden" class="ord-det-id" value="">
        <div class="ord-row-grid">
            <div>
                <label class="ord-flbl">Rope / Strand Product (FG) *</label>
                <select class="form-control ord-prod" onchange="onOrdProdChange(this);">
                    <option value="">-- Select FG Product --</option>
                    <?php foreach ($fg_list as $fp) { ?>
                        <option value="<?php echo intval($fp['product_id']); ?>"
                                data-rate="<?php echo floatval($fp['sales_rate']); ?>"
                                data-name="<?php echo htmlspecialchars($fp['name']); ?>">
                            <?php echo htmlspecialchars($fp['name']); ?>
                        </option>
                    <?php } ?>
                </select>
            </div>
            <div>
                <label class="ord-flbl">Grade *</label>
                <select class="form-control ord-grade">
                    <option value="">Select</option>
                    <?php foreach ($grade_list as $gr) {
                        $gname_u = strtoupper(trim($gr['name']));
                        $g_tag = (strpos($gname_u, 'G3') === 0 || strpos($gname_u, 'SS') !== false) ? ' (SS)' : ' (GI)';
                    ?>
                        <option value="<?php echo intval($gr['id']); ?>"><?php echo htmlspecialchars($gr['name'] . $g_tag); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div>
                <label class="ord-flbl">Packing</label>
                <select class="form-control ord-pack">
                    <option value="Wooden Reel">Wooden Reel</option>
                    <option value="Reel">Reel</option>
                    <option value="Spool">Spool</option>
                    <option value="Coil">Coil</option>
                    <option value="Bundle">Bundle</option>
                </select>
            </div>
            <div>
                <label class="ord-flbl">Order Qty (Kg) *</label>
                <input type="number" step="any" min="0" class="form-control ord-qty" placeholder="500" oninput="recalcOrdRow(this, 'kg');">
            </div>
            <div>
                <label class="ord-flbl">Order Mtr</label>
                <input type="number" step="any" min="0" class="form-control ord-mtr" placeholder="Auto" oninput="recalcOrdRow(this, 'mtr');">
            </div>
            <div>
                <label class="ord-flbl">Rate (₹/Kg)</label>
                <input type="number" step="any" min="0" class="form-control ord-rate" placeholder="0" oninput="recalcOrdRow(this, 'rate');">
                <div class="ord-mg-badge" style="font-size:10px; font-weight:700; margin-top:3px; line-height:1.2;"></div>
            </div>
            <div>
                <label class="ord-flbl">Amount (₹)</label>
                <input type="text" readonly class="form-control ord-amt" value="">
            </div>
            <div>
                <label class="ord-flbl">Delivery Due Date</label>
                <input type="text" class="form-control ord-due" placeholder="DD-MM-YYYY" value="<?php echo htmlspecialchars($default_due_dmy); ?>">
            </div>
            <div>
                <label class="ord-flbl">Priority</label>
                <select class="form-control ord-rprio">
                    <option value="Urgent">Urgent</option>
                    <option value="High">High</option>
                    <option value="Normal" selected>Normal</option>
                    <option value="Low">Low</option>
                </select>
            </div>
            <div>
                <label class="ord-flbl">Spec / Length Note</label>
                <input type="text" class="form-control ord-rem" placeholder="e.g. 500m/reel">
            </div>
            <div>
                <label class="ord-flbl">&nbsp;</label>
                <button type="button" class="ord-rm-btn" onclick="removeOrdRow(this);" title="Remove item">&times;</button>
            </div>
        </div>
    </div>
</script>

<script>
    var ordGradeIdByName = <?php echo json_encode($g_id_by_name); ?>;
    var ordFgWtGmMap = <?php echo json_encode(isset($fg_wt_gm_map) && is_array($fg_wt_gm_map) ? $fg_wt_gm_map : new stdClass()); ?>;
    var ordFgCostMap = <?php echo json_encode(isset($fg_cost_map) && is_array($fg_cost_map) ? $fg_cost_map : new stdClass()); ?>;
    var ordCustomerOptionsHtml = '';

    function fillAutoOrdPoNo() {
        var now = new Date();
        var yyyy = now.getFullYear();
        var mm = ('0' + (now.getMonth() + 1)).slice(-2);
        var dd = ('0' + now.getDate()).slice(-2);
        var seq = ('0' + (Math.floor(Math.random() * 90) + 10)).slice(-2);
        var autoNo = 'SO-' + yyyy + mm + dd + '-' + seq;
        $('#ord_po_no').val(autoNo);
        return autoNo;
    }

    function initOrdDatepickers() {
        if (typeof $.fn.datepicker !== 'undefined') {
            $('#ord_po_date, .ord-due').datepicker({ dateFormat: 'dd-mm-yy' });
        }
    }

    function onOrdCustomerChange() {
        var cid = $('#ord_customer').val();
        if (!cid) return;
        jQuery.post("<?php echo base_url() . 'index.php/Dispatch/get_customer_assigned_products'; ?>", { customer_id: cid }, function(html) {
            if (!html) return;
            ordCustomerOptionsHtml = html;
            $('#ord_rows_wrap .ord-prod').each(function() {
                var cur = $(this).val();
                $(this).html(html);
                if (cur) $(this).val(cur);
            });
        });
    }

    function onOrdProdChange(sel) {
        var $sel = $(sel);
        var $row = $sel.closest('.ord-row-card');
        var opt = $sel.find('option:selected');
        var rawRate = opt.attr('data-rate');
        var rate = (rawRate !== undefined && rawRate !== '') ? parseFloat(rawRate) : 0;
        var pname = (opt.attr('data-name') || opt.text() || '').toUpperCase();

        // Always update rate whenever product changes so previous item's rate never stays stuck
        if ($sel.val()) {
            $row.find('.ord-rate').val(!isNaN(rate) && rate > 0 ? rate : '');
        } else {
            $row.find('.ord-rate').val('');
        }

        // Auto-pick grade dynamically from product_grade table lookup
        var $grd = $row.find('.ord-grade');
        var detected = '';
        var gradeKeys = Object.keys(ordGradeIdByName);
        for (var i = 0; i < gradeKeys.length; i++) {
            var code = gradeKeys[i];
            if (code && pname.indexOf(code) !== -1) {
                detected = ordGradeIdByName[code];
                break;
            }
        }
        if (!detected && /\bSS\b/.test(pname) && ordGradeIdByName['G304']) {
            detected = ordGradeIdByName['G304'];
        }
        if (detected) {
            $grd.val(detected);
        } else {
            $grd.val('');
        }
        recalcOrdRow(sel);
        loadOrdProductRecipeAdvisor($sel.val(), $grd.val());
    }

    function loadOrdProductRecipeAdvisor(productId, gradeId) {
        var pid = parseInt(productId, 10) || 0;
        var $box = $('#ord_recipe_advisor_box');
        if (pid <= 0) {
            $box.hide().empty();
            return;
        }
        var cid = parseInt($('#ord_customer').val(), 10) || 0;
        var gid = parseInt(gradeId, 10) || 0;
        jQuery.post("<?php echo base_url() . 'index.php/Traceability/product_recipe_ajax'; ?>", {
            product_id: pid, grade_id: gid, customer_id: cid
        }, function(res) {
            if (!res || res.status !== 'success' || !res.advisor || !res.advisor.fg_genealogy) {
                $box.hide().empty();
                return;
            }
            var g = res.advisor.fg_genealogy;
            var opt = res.advisor.optimization_advisor || {};
            var fgr = g.fg_result || {};
            var fgs = g.fg_spec || {};
            var h = '<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:6px;">'
                  + '<span style="font-size:12px; font-weight:800; color:var(--erp-text-strong);">🧠 Past FG Result &amp; Best RM Lot / Process Recipe — ' + $('<div>').text(g.fg_product_name || '').html() + '</span>'
                  + '<a target="_blank" href="<?php echo base_url() . "index.php/Welcome/home?Traceability/index?q="; ?>' + encodeURIComponent(g.focus_spool_no || g.fg_product_name || '') + '" style="font-size:11px; font-weight:700; color:var(--erp-cyan); text-decoration:none;">🔗 Open Full FG&rarr;RM Trace &rarr;</a>'
                  + '</div>';
            if (parseFloat(fgr.obs_bl_kn || 0) > 0) {
                h += '<div style="font-size:11.5px; color:var(--erp-text); margin-bottom:5px;">'
                   + '📌 <b>Last Achieved FG Result:</b> BL <b>' + parseFloat(fgr.obs_bl_kn).toFixed(3) + ' kN (' + Math.round(fgr.obs_bl_kgf) + ' kgf)</b> · UTS <b>' + parseFloat(fgr.obs_uts_mpa || 0).toFixed(0) + ' MPa</b>'
                   + (parseFloat(fgs.bl_min_kn || 0) > 0 ? (' vs Spec Min <b>' + parseFloat(fgs.bl_min_kn).toFixed(3) + ' kN</b> (' + $('<div>').text(g.quality_verdict_label || '').html() + ')') : '')
                   + '</div>';
            }
            if (opt.headline) {
                h += '<div style="font-size:11.5px; padding:6px 10px; border-radius:6px; background:rgba(16,185,129,0.10); border:1px solid rgba(16,185,129,0.32); color:var(--erp-text-strong);">💡 '
                   + $('<div>').text(opt.headline).html() + '</div>';
            }
            var wopts = opt.rm_wire_options || [];
            if (wopts.length) {
                var parts = [];
                wopts.forEach(function(w) {
                    if (w.best_lot) {
                        var av = (parseFloat(w.best_lot.store_avail_kg || 0) + parseFloat(w.best_lot.wip_avail_kg || 0)).toFixed(0);
                        var lDisp = /^lot\b/i.test($.trim(w.best_lot.lot_no || '')) ? w.best_lot.lot_no : ('Lot ' + w.best_lot.lot_no);
                        parts.push('<b>' + $('<div>').text(w.rm_product_name).html() + '</b>: Pick <b>' + $('<div>').text(lDisp).html() + '</b> (' + w.best_lot.avg_uts_kgf_mm2 + ' kgf/mm², ' + av + ' Kg avail)');
                    } else {
                        parts.push('<b style="color:#dc2626;">' + $('<div>').text(w.rm_product_name).html() + ': ⚠️ 0 Tested Lot in Store (Order ' + (opt.req_wire_uts_kgf_for_10pct || 185) + '+ kgf/mm² RM)</b>');
                    }
                });
                h += '<div style="font-size:11px; color:var(--erp-text-muted); margin-top:6px;">🧵 <b>Recommended RM Base Wires:</b> ' + parts.join(' &nbsp;|&nbsp; ')
                   + (opt.rec_pitch_min_mm ? (' &nbsp;|&nbsp; ⚙️ <b>Target Lay Pitch:</b> ' + opt.rec_pitch_min_mm + '–' + opt.rec_pitch_max_mm + ' mm') : '')
                   + '</div>';
            }
            $box.html(h).show();
        }, 'json');
    }

    function syncHeaderPriorityToRows() {
        var p = $('#ord_priority').val() || 'Normal';
        $('#ord_rows_wrap .ord-rprio').val(p);
    }

    function addOrdRow() {
        var $newRow = $($('#ord_row_tpl').html());
        if (ordCustomerOptionsHtml) {
            $newRow.find('.ord-prod').html(ordCustomerOptionsHtml);
        }
        $newRow.find('.ord-rprio').val($('#ord_priority').val() || 'Normal');
        $('#ord_rows_wrap').append($newRow);
        initOrdDatepickers();
        recalcOrdTotals();
    }

    function removeOrdRow(btn) {
        if ($('#ord_rows_wrap .ord-row-card').length <= 1) {
            if (typeof fun_message === 'function') fun_message('warning', 'Warning', 'At least one item is required', 'toast-bottom-right');
            return;
        }
        $(btn).closest('.ord-row-card').remove();
        recalcOrdTotals();
    }

    function recalcOrdRow(el, src) {
        var $row = $(el).closest('.ord-row-card');
        var pid = String($row.find('.ord-prod').val() || '');
        var wtGm = parseFloat(ordFgWtGmMap[pid] || 0) || 0;
        var qty = parseFloat($row.find('.ord-qty').val()) || 0;
        var mtr = parseFloat($row.find('.ord-mtr').val()) || 0;

        if (src === 'mtr' && wtGm > 0) {
            qty = mtr > 0 ? Math.round(((mtr * wtGm) / 1000.0) * 100) / 100 : 0;
            $row.find('.ord-qty').val(qty > 0 ? qty : '');
        } else if (wtGm > 0) {
            mtr = qty > 0 ? Math.round((qty * 1000.0) / wtGm) : 0;
            $row.find('.ord-mtr').val(mtr > 0 ? mtr : '');
        }
        $row.find('.ord-mtr').attr('title', wtGm > 0 ? ('BOM Wt: ' + wtGm.toFixed(2) + ' g/m') : 'No BOM weight linked');

        var rate = parseFloat($row.find('.ord-rate').val()) || 0;
        var amt = (qty > 0 && rate > 0) ? (qty * rate).toFixed(2) : '0.00';
        $row.find('.ord-amt').val(amt);

        var $mg = $row.find('.ord-mg-badge');
        var cg = (pid && ordFgCostMap[pid]) ? ordFgCostMap[pid] : null;
        var mfg = cg ? (parseFloat(cg.mfg_cost_kg) || 0) : 0;
        if (mfg > 0 && rate > 0) {
            var diff = rate - mfg;
            var mpct = (diff / rate) * 100;
            if (rate < mfg) {
                $mg.html('<span style="color:var(--erp-red);" title="Floor Mfg Cost: ₹' + mfg.toFixed(2) + '/Kg (' + (cg.source || '') + ')">🔴 LOSS -₹' + Math.abs(diff).toFixed(1) + '/Kg</span>');
            } else if (mpct < 10) {
                $mg.html('<span style="color:var(--erp-amber);" title="Floor Mfg Cost: ₹' + mfg.toFixed(2) + '/Kg (' + (cg.source || '') + ')">🟠 Low +' + mpct.toFixed(1) + '%</span>');
            } else {
                $mg.html('<span style="color:var(--erp-green);" title="Floor Mfg Cost: ₹' + mfg.toFixed(2) + '/Kg (' + (cg.source || '') + ')">🟢 +' + mpct.toFixed(1) + '%</span>');
            }
        } else if (mfg > 0) {
            $mg.html('<span style="color:var(--erp-text-muted);">Cost: ₹' + mfg.toFixed(0) + '/Kg</span>');
        } else {
            $mg.empty();
        }

        recalcOrdTotals();
    }

    function recalcOrdTotals() {
        var cnt = 0, totQty = 0, totMtr = 0, totAmt = 0, totProfit = 0, hasCost = false;
        $('#ord_rows_wrap .ord-row-card').each(function() {
            var pid = $(this).find('.ord-prod').val();
            var q = parseFloat($(this).find('.ord-qty').val()) || 0;
            var m = parseFloat($(this).find('.ord-mtr').val()) || 0;
            var r = parseFloat($(this).find('.ord-rate').val()) || 0;
            var a = parseFloat($(this).find('.ord-amt').val()) || 0;
            if (pid || q > 0) cnt++;
            totQty += q;
            totMtr += m;
            totAmt += a;
            var cg = (pid && ordFgCostMap[pid]) ? ordFgCostMap[pid] : null;
            var mfg = cg ? (parseFloat(cg.mfg_cost_kg) || 0) : 0;
            if (mfg > 0 && q > 0 && r > 0) {
                hasCost = true;
                totProfit += q * (r - mfg);
            }
        });
        $('#ord_sum_cnt').text(cnt);
        $('#ord_sum_qty').text(totQty.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' Kg');
        $('#ord_sum_mtr').text(Math.round(totMtr).toLocaleString('en-IN') + ' mtr');
        $('#ord_sum_amt').text('₹' + totAmt.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
        if (hasCost) {
            var ps = totProfit >= 0 ? '+' : '-';
            $('#ord_sum_profit').text(ps + '₹' + Math.abs(totProfit).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }))
                .css('color', totProfit >= 0 ? 'var(--erp-green)' : 'var(--erp-red)');
        } else {
            $('#ord_sum_profit').text('₹0.00').css('color', 'var(--erp-text-muted)');
        }
    }

    function saveCustomerOrder() {
        var customer = $('#ord_customer').val();
        var poNo = $.trim($('#ord_po_no').val() || '');
        var poDate = $.trim($('#ord_po_date').val() || '');
        if (!customer) { alert('Please select a Customer.'); $('#ord_customer').focus(); return; }

        var detIds = [], goods = [], grades = [], packs = [], rates = [], orders = [], orderMtrs = [], units = [], costs = [], froms = [], tos = [], rprios = [], rems = [];
        var valid = 0;
        var lossLines = [];
        var totalLossRs = 0;
        $('#ord_rows_wrap .ord-row-card').each(function() {
            var pid = $(this).find('.ord-prod').val();
            var qty = parseFloat($(this).find('.ord-qty').val()) || 0;
            if (pid && qty > 0) {
                valid++;
                var pname = $.trim($(this).find('.ord-prod option:selected').text() || ('Product #' + pid));
                detIds.push($(this).find('.ord-det-id').val() || '');
                goods.push(pid);
                grades.push($(this).find('.ord-grade').val() || '');
                packs.push($(this).find('.ord-pack').val() || 'Wooden Reel');
                var rt = parseFloat($(this).find('.ord-rate').val()) || 0;
                rates.push(rt);
                orders.push(qty);
                orderMtrs.push(parseFloat($(this).find('.ord-mtr').val()) || 0);
                units.push('Kgs');
                costs.push((qty * rt).toFixed(2));
                froms.push(poDate || "<?php echo date('d-m-Y'); ?>");
                tos.push($(this).find('.ord-due').val() || "<?php echo $default_due_dmy; ?>");
                rprios.push($(this).find('.ord-rprio').val() || $('#ord_priority').val() || 'Normal');
                rems.push(($(this).find('.ord-rem').val() || '').replace(/~/g, ' '));

                var cg = ordFgCostMap[pid] || null;
                var mfg = cg ? (parseFloat(cg.mfg_cost_kg) || 0) : 0;
                if (mfg > 0 && rt < mfg) {
                    var lkg = mfg - rt;
                    totalLossRs += (qty * lkg);
                    lossLines.push('• ' + pname + ': Order Rate ₹' + rt.toFixed(2) + '/Kg vs Mfg Cost ₹' + mfg.toFixed(2) + '/Kg (-₹' + lkg.toFixed(2) + '/Kg)');
                }
            }
        });

        if (valid === 0) {
            alert('Please select at least one FG Rope / Strand product and enter Order Qty (Kg).');
            return;
        }

        if (lossLines.length > 0) {
            var ok = confirm(
                '🛡️ MARGIN GUARD ALERT — BOOKING CUSTOMER ORDER BELOW MFG COST!\n\n' +
                lossLines.join('\n') +
                '\n\nEstimated Order Loss: -₹' + Math.round(totalLossRs).toLocaleString('en-IN') +
                '\n\nDo you still want to book this order below floor cost?'
            );
            if (!ok) return;
        }

        $('#ord_save_btn').prop('disabled', true).text('Saving...');
        jQuery.post("<?php echo base_url() . 'index.php/Dispatch/add_schedule_save'; ?>",
        {
            id: $('#ord_id').val(),
            entry_date: $('#ord_entry_date').val(),
            po_date: poDate,
            customer: customer,
            po_no: poNo,
            actual_month: $('#ord_actual_month').val(),
            supply: $('#ord_supply').val(),
            type_of_bill: $('#ord_bill_type').val(),
            priority: $('#ord_priority').val(),
            comment: $('#ord_comment').val(),
            details_id: detIds.join('~'),
            goods: goods.join('~'),
            grade: grades.join('~'),
            oil: packs.join('~'),
            rate: rates.join('~'),
            order: orders.join('~'),
            order_mtr: orderMtrs.join('~'),
            unit: units.join('~'),
            cost: costs.join('~'),
            fromdate: froms.join('~'),
            todate: tos.join('~'),
            row_priority: rprios.join('~'),
            proremarks: rems.join('~')
        },
        function(resp) {
            var r = $.trim(resp);
            if (r === 'Save' || r === 'Update') {
                if (typeof window.erpClearFormDraft === 'function') window.erpClearFormDraft();
                if (typeof fun_message === 'function') fun_message('success', r, 'Customer Order Saved Successfully', 'toast-bottom-right');
                showPage('Dispatch/schedule_list');
            } else {
                alert('Error: ' + r);
                $('#ord_save_btn').prop('disabled', false).text('Save Customer Order');
            }
        });
    }

    $(document).ready(function() {
        initOrdDatepickers();
        $('#ord_rows_wrap .ord-row-card').each(function() {
            recalcOrdRow($(this).find('.ord-rate')[0] || this, 'init');
        });
        recalcOrdTotals();
    });
</script>
