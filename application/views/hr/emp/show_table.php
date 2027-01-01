<?php
$canEdit = $this->Company->checkPermission3("Hr/emp_edit_access");
$rows = isset($res2) && is_array($res2) ? $res2 : array();
?>
<?php if (empty($rows)): ?>
    <div style="text-align:center;padding:34px 16px;">
        <div style="font-size:15px;font-weight:800;color:var(--erp-text-strong,#0f172a);">No Employees Found</div>
        <div style="font-size:12px;color:var(--erp-text-muted,#64748b);margin-top:4px;">Try adjusting your filters or click "+ Add New Employee" to register staff.</div>
    </div>
<?php else: ?>
<style>
#printed_table tbody tr.emp-row-gap td { background: rgba(245,158,11,0.08) !important; }
#printed_table tbody tr.emp-row-gap td:first-child { border-left: 3px solid #f59e0b !important; }
html[data-theme="light"] #printed_table tbody tr.emp-row-gap td { background: #fffbeb !important; }
</style>
<div style="overflow-x:auto;">
    <table class="table table-sm" id="printed_table">
        <thead>
            <tr>
                <th style="width:38px;">#</th>
                <th style="width:76px;">DP</th>
                <th>Employee &amp; Family</th>
                <th>Contact</th>
                <th>Emp / Bio Code</th>
                <th>Unit &amp; Dept / Role</th>
                <th>Qualification</th>
                <th>DOJ / Exp / DOR</th>
                <th>Monthly CTC &amp; PF/ESI</th>
                <th>Duty, Shift &amp; Status</th>
                <?php if ($canEdit): ?><th style="width:66px;">Action</th><?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php $i = 1; foreach ($rows as $r):
                $fname = trim((string)($r['first_name'] ?? ''));
                $lname = trim((string)($r['last_name'] ?? ''));
                $full  = trim($fname . ' ' . $lname);
                $letter = $fname !== '' ? strtoupper($fname[0]) : '?';
                $is_act = (($r['active'] ?? '') === 'Active');
                $profile_pic = $r['profile_pic'] ?? '';
                $profile_url = base_url('index.php/Welcome/home?Hr/profile/' . $r['emp_code']);
                $current_age = '';
                if (!empty($r['dob']) && $r['dob'] !== '0000-00-00') {
                    $current_age = $this->Base->get_age_years($r['dob']);
                }
                $emp_gaps = array();
                if (intval($r['draft_entry'] ?? 0) === 1) $emp_gaps[] = array('cls' => 'el-p-amber', 'txt' => '⚠ Draft Profile');
                if (trim((string)($r['mob'] ?? '')) === '') $emp_gaps[] = array('cls' => 'el-p-red', 'txt' => '⚠ Mobile Blank');
                if (trim((string)($r['aadhar_no'] ?? '')) === '') $emp_gaps[] = array('cls' => 'el-p-red', 'txt' => '⚠ Aadhaar Missing');
                if (trim((string)($r['bank_account_no'] ?? '')) === '') $emp_gaps[] = array('cls' => 'el-p-amber', 'txt' => '⚠ Bank A/c Missing');
                if (trim((string)($r['pan_no'] ?? '')) === '') $emp_gaps[] = array('cls' => 'el-p-amber', 'txt' => '⚠ PAN Missing');
                if (floatval($r['current_total_ctc'] ?? 0) <= 0) $emp_gaps[] = array('cls' => 'el-p-red', 'txt' => '⚠ CTC ₹0');
                $cur_sh_u = strtoupper(trim((string)($r['current_shift'] ?? '')));
                if (!in_array($cur_sh_u, array('A', 'B'), true)) {
                    $emp_gaps[] = array('cls' => 'el-p-amber', 'txt' => '⚠ Shift: ' . ($cur_sh_u ?: 'Blank') . ' (Use A/B)');
                }
            ?>
            <tr class="<?php echo !empty($emp_gaps) ? 'emp-row-gap' : ''; ?>">
                <td style="text-align:center;font-weight:800;">
                    <?php echo $i; ?>
                    <?php if (($r['mater_roll'] ?? '') === 'Yes'): ?>
                        <div><span class="el-pill el-p-red" title="Master Roll">MR</span></div>
                    <?php endif; ?>
                </td>
                <td style="text-align:center;">
                    <?php
                    $dp_cid = intval($r['company_id'] ?? ($this->session->userdata('company_id') ?: 1));
                    $dp_url = '';
                    if (strlen((string)$profile_pic) > 0) {
                        $fn = trim((string)$profile_pic);
                        if (file_exists(FCPATH . "pic/{$dp_cid}/employee/dp/{$fn}")) $dp_url = base_url("pic/{$dp_cid}/employee/dp/{$fn}");
                        elseif (file_exists(FCPATH . "pic/employee/dp/{$fn}")) $dp_url = base_url("pic/employee/dp/{$fn}");
                        else $dp_url = base_url("pic/{$dp_cid}/employee/dp/{$fn}");
                    }
                    ?>
                    <?php if ($dp_url !== ''): ?>
                        <img src="<?php echo htmlspecialchars($dp_url); ?>"
                             alt="<?php echo htmlspecialchars($full); ?>"
                             title="Click to view full DP"
                             onclick="elOpenDpPopup('<?php echo htmlspecialchars($dp_url, ENT_QUOTES); ?>', '<?php echo htmlspecialchars($full . ' (' . ($r['emp_code'] ?? '') . ')', ENT_QUOTES); ?>')"
                             style="width:44px;height:44px;border-radius:50%;object-fit:cover;border:2px solid var(--erp-border-strong,#cbd5e1);cursor:zoom-in;"
                             onerror="this.outerHTML='<div style=&quot;width:44px;height:44px;border-radius:50%;background:var(--erp-surface-raised,#e2e8f0);border:1px solid var(--erp-border-strong,#cbd5e1);color:var(--erp-text-label,#475569);font-weight:700;font-size:15px;display:inline-flex;align-items:center;justify-content:center;&quot;><?php echo htmlspecialchars($letter); ?></div>'">
                    <?php else: ?>
                        <div style="width:44px;height:44px;border-radius:50%;background:var(--erp-surface-raised,#e2e8f0);border:1px solid var(--erp-border-strong,#cbd5e1);color:var(--erp-text-label,#475569);font-weight:700;font-size:15px;display:inline-flex;align-items:center;justify-content:center;">
                            <?php echo htmlspecialchars($letter); ?>
                        </div>
                    <?php endif; ?>
                </td>
                <td>
                    <a target="_blank" href="<?php echo htmlspecialchars($profile_url); ?>" style="font-size:13px;font-weight:800;color:<?php echo $is_act ? '#e37209' : '#dc2626'; ?>;">
                        <?php echo htmlspecialchars($full ?: 'Unnamed'); ?>
                    </a>
                    <?php if (!$is_act): ?><span class="el-pill el-p-red"><?php echo htmlspecialchars($r['active'] ?: 'Inactive'); ?></span><?php endif; ?>
                    <div style="font-size:11px;color:var(--erp-text-muted,#64748b);margin-top:2px;">
                        <?php if (!empty($r['gender'])): ?><?php echo htmlspecialchars($r['gender']); ?><?php endif; ?>
                        <?php if ($current_age !== ''): ?> &bull; <strong><?php echo intval($current_age); ?> yrs</strong><?php endif; ?>
                        <?php if (!empty($r['emp_cast_category'])): ?> &bull; <?php echo htmlspecialchars($r['emp_cast_category']); ?><?php endif; ?>
                    </div>
                    <?php if (!empty($r['father_name'])): ?>
                        <div style="font-size:11px;"><strong>S/O / D/O:</strong> <?php echo htmlspecialchars($r['father_name']); ?></div>
                    <?php endif; ?>
                    <?php if (!empty($r['spouse_name'])): ?>
                        <div style="font-size:11px;"><strong>Spouse:</strong> <?php echo htmlspecialchars($r['spouse_name']); ?></div>
                    <?php endif; ?>
                    <?php if (!empty($emp_gaps)): ?>
                        <div style="margin-top:3px;">
                            <?php foreach ($emp_gaps as $eg): ?>
                                <span class="el-pill <?php echo $eg['cls']; ?>"><?php echo htmlspecialchars($eg['txt']); ?></span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </td>
                <td style="white-space:nowrap;">
                    <?php if (!empty($r['mob'])): ?>
                        <a href="tel:<?php echo htmlspecialchars($r['mob']); ?>">📞 <?php echo htmlspecialchars($r['mob']); ?></a>
                    <?php else: ?>-<?php endif; ?>
                    <?php if (!empty($r['email'])): ?>
                        <div style="font-size:10.5px;color:var(--erp-text-muted);"><?php echo htmlspecialchars($r['email']); ?></div>
                    <?php endif; ?>
                </td>
                <td style="white-space:nowrap;">
                    <div style="font-weight:800;"><?php echo htmlspecialchars($r['emp_code'] ?? '-'); ?></div>
                    <?php if (!empty($r['bio_code'])): ?>
                        <div style="font-size:11px;color:var(--erp-text-muted);">Bio: <?php echo htmlspecialchars($r['bio_code']); ?></div>
                    <?php endif; ?>
                </td>
                <td>
                    <div style="font-weight:800;"><?php echo htmlspecialchars($r['dname'] ?? '-'); ?></div>
                    <div style="font-size:11.5px;color:#e37209;font-weight:700;"><?php echo htmlspecialchars($r['rname'] ?? '-'); ?></div>
                    <div style="font-size:10.5px;color:var(--erp-text-muted);">
                        <?php echo htmlspecialchars(($r['company_role'] ?: '-') . (!empty($r['plant']) ? (' • ' . $r['plant']) : '')); ?>
                        <?php if (!empty($r['staff_tech'])): ?> &bull; <?php echo htmlspecialchars($r['staff_tech']); ?><?php endif; ?>
                        <?php if (!empty($r['emp_team'])): ?> &bull; Team: <?php echo htmlspecialchars($r['emp_team']); ?><?php endif; ?>
                    </div>
                </td>
                <td style="font-size:11.5px;max-width:150px;">
                    <?php echo htmlspecialchars(trim(($r['quli'] ?? '') . ' ' . ($r['add_quli'] ?? '')) ?: '-'); ?>
                </td>
                <td style="font-size:11px;white-space:nowrap;">
                    <?php
                    $current_exp = 0;
                    if (!empty($r['doj']) && $r['doj'] !== '0000-00-00') {
                        $doj_d = $this->Base->change_date_dmy($r['doj']);
                        $current_exp = $this->Base->get_age_years_month($doj_d);
                        echo '<div><strong>DOJ:</strong> ' . htmlspecialchars($doj_d) . ' <span style="color:#2563eb;font-weight:700;">(' . htmlspecialchars($current_exp) . 'y)</span></div>';
                    }
                    if (!empty($r['past_exp'])) {
                        $tot_e = floatval($r['past_exp']) + floatval($current_exp);
                        echo '<div><strong>Past Exp.:</strong> ' . htmlspecialchars($r['past_exp']) . 'y &bull; <strong>Tot Exp.: ' . $tot_e . 'y</strong></div>';
                    }
                    if (!empty($r['dor']) && $r['dor'] !== '0000-00-00') {
                        echo '<div style="color:#dc2626;font-weight:700;">DOR: ' . htmlspecialchars($this->Base->change_date_dmy($r['dor'])) . '</div>';
                    }
                    if (empty($r['doj']) || $r['doj'] === '0000-00-00') echo '-';
                    ?>
                </td>
                <td style="white-space:nowrap;">
                    <div style="font-weight:900;font-size:13px;">₹<?php echo ind_num(floatval($r['current_total_ctc'] ?? 0), 0); ?></div>
                    <div style="margin-top:2px;">
                        <span class="el-pill <?php echo ($r['pf_ded'] ?? '') === 'Yes' ? 'el-p-green' : 'el-p-neu'; ?>">PF: <?php echo htmlspecialchars($r['pf_ded'] ?: 'No'); ?></span>
                        <span class="el-pill <?php echo ($r['esic_ded'] ?? '') === 'Yes' ? 'el-p-blue' : 'el-p-neu'; ?>">ESI: <?php echo htmlspecialchars($r['esic_ded'] ?: 'No'); ?></span>
                    </div>
                </td>
                <td style="font-size:11px;line-height:1.5;">
                    <div>
                        <span class="el-pill el-p-blue">Hr: <?php echo htmlspecialchars($r['working_hr'] ?: '-'); ?></span>
                        <span class="el-pill el-p-amber">Shift: <?php echo htmlspecialchars($r['current_shift'] ?: '-'); ?></span>
                        <span class="el-pill <?php echo ($r['get_overtime'] ?? '') === 'Yes' ? 'el-p-green' : 'el-p-neu'; ?>">OT: <?php echo ($r['get_overtime'] ?? '') === 'Yes' ? 'Yes' : 'No'; ?></span>
                    </div>
                    <div>
                        <span class="el-pill el-p-neu">Rest: <?php echo htmlspecialchars($r['restday'] ?: '-'); ?></span>
                        <?php if (($r['on_daily_wages'] ?? '') === 'Yes'): ?><span class="el-pill el-p-red">Daily Wage</span><?php endif; ?>
                        <?php if (intval($r['draft_entry'] ?? 0) === 1): ?><span class="el-pill el-p-amber">Draft</span><?php endif; ?>
                    </div>
                </td>
                <?php if ($canEdit): ?>
                <td style="text-align:center;white-space:nowrap;">
                    <button type="button" class="el-btn el-btn-primary" style="padding:4px 10px;font-size:11px;"
                        onclick="showPage('Hr/add_emp/<?php echo intval($r['id']); ?>')">
                        Edit
                    </button>
                </td>
                <?php endif; ?>
            </tr>
            <?php $i++; endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Employee DP Popup Lightbox (No new tab!) -->
<div id="elDpPopup" onclick="this.style.display='none'" style="display:none; position:fixed; inset:0; z-index:99999; background:rgba(0,0,0,0.82); align-items:center; justify-content:center; flex-direction:column; gap:10px; padding:20px; cursor:zoom-out;">
    <img id="elDpPopupImg" src="" alt="Employee DP" style="max-width:90vw; max-height:82vh; border-radius:10px; border:3px solid #fff; box-shadow:0 12px 40px rgba(0,0,0,0.5);">
    <div id="elDpPopupCap" style="color:#fff; font-size:14px; font-weight:800;"></div>
</div>
<script>
window.elOpenDpPopup = function(url, label) {
    var m = document.getElementById('elDpPopup');
    var img = document.getElementById('elDpPopupImg');
    var cap = document.getElementById('elDpPopupCap');
    if (m && img) {
        img.src = url;
        if (cap) cap.textContent = label || '';
        m.style.display = 'flex';
    }
};
</script>
<?php endif; ?>
