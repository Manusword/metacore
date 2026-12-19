<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<style>
.te-wrap { padding: 14px; color: var(--erp-text); }
.te-card { background:var(--erp-surface-card); border:1px solid var(--erp-border); border-radius:10px; padding:18px; margin-bottom:14px; box-shadow:var(--erp-shadow); }
.te-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(260px, 1fr)); gap:14px; }
.te-box { background:var(--erp-surface-2); border:1px solid var(--erp-border); border-radius:10px; padding:16px; display:flex; flex-direction:column; justify-content:space-between; gap:10px; border-top:4px solid #e37209; }
.te-box h5 { margin:0; font-size:15px; font-weight:800; color:var(--erp-text-strong); }
.te-stat { font-size:22px; font-weight:800; color:var(--erp-text-strong); }
</style>

<div class="te-wrap">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:14px;">
        <div>
            <h3 style="margin:0; font-size:20px; font-weight:800; color:var(--erp-text-strong);">&#128228; Tally Prime XML &amp; GSTR-1 Portal JSON Export</h3>
            <div style="font-size:12px; color:var(--erp-text-muted);">1-Click accounting data export for Tally Prime (Import &rarr; Vouchers XML) &amp; GST Portal GSTR-1 B2B JSON</div>
        </div>
        <form onsubmit="reloadTallyRange(); return false;" style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
            <input type="date" id="te_from" class="form-control form-control-sm" value="<?php echo htmlspecialchars($from_date); ?>" style="width:145px;" />
            <input type="date" id="te_to" class="form-control form-control-sm" value="<?php echo htmlspecialchars($to_date); ?>" style="width:145px;" />
            <button type="submit" class="btn btn-sm btn-primary">Update Period</button>
        </form>
    </div>

    <div class="te-card">
        <div class="te-grid">
            <div class="te-box" style="border-top-color:#22c55e;">
                <div>
                    <h5>&#128200; Tally Prime — Sales Vouchers XML</h5>
                    <div style="font-size:12px;color:var(--erp-text-muted);margin-top:4px;">All active Dispatch Tax Invoices with Party Ledger, Sales Account, Output CGST / SGST / IGST.</div>
                </div>
                <div class="te-stat" style="color:var(--erp-green);"><?php echo intval($sales_cnt); ?> Invoices <small style="font-size:13px;color:var(--erp-text-muted);">(₹<?php echo number_format($sales_val, 0); ?>)</small></div>
                <a class="btn btn-success btn-sm" href="<?php echo base_url('index.php/Commercial/tally_download_xml?type=sales&from_date=' . urlencode($from_date) . '&to_date=' . urlencode($to_date)); ?>">&#11015; Download Sales Tally XML</a>
            </div>

            <div class="te-box" style="border-top-color:#38bdf8;">
                <div>
                    <h5>&#128722; Tally Prime — Purchase Vouchers XML</h5>
                    <div style="font-size:12px;color:var(--erp-text-muted);margin-top:4px;">All RM &amp; Store Purchase Bills with Supplier Ledger, Purchase Account, Input CGST / SGST / IGST.</div>
                </div>
                <div class="te-stat" style="color:var(--erp-cyan);"><?php echo intval($pur_cnt); ?> Bills <small style="font-size:13px;color:var(--erp-text-muted);">(₹<?php echo number_format($pur_val, 0); ?>)</small></div>
                <a class="btn btn-info btn-sm" style="color:#fff;" href="<?php echo base_url('index.php/Commercial/tally_download_xml?type=purchase&from_date=' . urlencode($from_date) . '&to_date=' . urlencode($to_date)); ?>">&#11015; Download Purchase Tally XML</a>
            </div>

            <div class="te-box" style="border-top-color:#f59e0b;">
                <div>
                    <h5>&#128179; Tally Prime — Receipt / Payment / Journal XML</h5>
                    <div style="font-size:12px;color:var(--erp-text-muted);margin-top:4px;">All ERP Account Vouchers with exact Debit &amp; Credit ledger entries ready for Tally import.</div>
                </div>
                <div class="te-stat" style="color:var(--erp-amber);"><?php echo intval($vch_cnt); ?> Vouchers</div>
                <a class="btn btn-warning btn-sm" style="color:#fff;background:#e37209;border-color:#e37209;" href="<?php echo base_url('index.php/Commercial/tally_download_xml?type=vouchers&from_date=' . urlencode($from_date) . '&to_date=' . urlencode($to_date)); ?>">&#11015; Download Account Vouchers XML</a>
            </div>

            <div class="te-box" style="border-top-color:#8b5cf6;">
                <div>
                    <h5>&#127470;&#127475; GSTR-1 B2B Portal JSON</h5>
                    <div style="font-size:12px;color:var(--erp-text-muted);margin-top:4px;">GSTN Offline Tool compatible B2B JSON grouped by Buyer GSTIN (`ctin`) with tax split.</div>
                </div>
                <div class="te-stat" style="color:var(--erp-purple);">Period <?php echo date('M Y', strtotime($from_date)); ?></div>
                <a class="btn btn-primary btn-sm" href="<?php echo base_url('index.php/Commercial/gstr1_download_json?from_date=' . urlencode($from_date) . '&to_date=' . urlencode($to_date)); ?>">&#11015; Download GSTR-1 JSON</a>
            </div>
        </div>
    </div>
</div>

<script>
function reloadTallyRange() {
    showPage('Commercial/tally_export?from_date=' + encodeURIComponent($('#te_from').val()) + '&to_date=' + encodeURIComponent($('#te_to').val()));
}
</script>
