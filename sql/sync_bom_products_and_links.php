<?php
/**
 * Idempotent Sync Script:
 * 1) Creates missing RM Wire products (GI 62A HSN 7217 & SS G304 HSN 7223) for every BOM wire diameter.
 * 2) Creates missing FG Wire Rope / Strand products (BOTH GI & SS, HSN 7312) for every BOM FG size.
 * 3) Links ALL product_design.fg_product_id and ALL product_design_items.rm_product_id.
 * 4) Creates complete GI & SS BOMs for every active FG product so 100% of FG catalog has linked BOMs.
 *
 * Run: C:\xampp\php\php.exe sql\sync_bom_products_and_links.php
 */
$mysqli = new mysqli('localhost', 'root', '', 'metalcore');
if ($mysqli->connect_error) {
    fwrite(STDERR, "DB Connect Error: " . $mysqli->connect_error . "\n");
    exit(1);
}
$mysqli->set_charset('utf8mb4');

function q($db, $sql) {
    $res = $db->query($sql);
    if ($res === false) {
        fwrite(STDERR, "SQL Error: " . $db->error . "\nQuery: $sql\n");
        exit(1);
    }
    return $res;
}

function wire_wt_gm($dia, $mat) {
    $rho = (strtoupper($mat) === 'SS') ? 7.93 : 7.85;
    return round((M_PI / 4.0) * $dia * $dia * $rho, 4);
}

function find_or_create_rm($db, $mat, $dia) {
    $mat = strtoupper($mat);
    $dia_f = round((float)$dia, 3);
    $grade = ($mat === 'SS') ? 'G304' : '62A';

    // Look for exact (material, dia, grade) match first
    $res = q($db, "SELECT product_id, name, size FROM product WHERE product_type IN ('RM','Raw Material') AND status='Active'");
    while ($r = $res->fetch_assoc()) {
        $nm = trim($r['name']);
        $rmat = (stripos($nm, 'SS') === 0 || stripos($nm, 'Stainless') !== false) ? 'SS' : 'GI';
        $rdia = (float)$r['size'];
        if ($rdia <= 0 && preg_match('/(\d+\.\d+)/', $nm, $m)) $rdia = (float)$m[1];
        if ($rmat === $mat && abs($rdia - $dia_f) <= 0.004 && stripos($nm, $grade) !== false) {
            return array('product_id' => (int)$r['product_id'], 'name' => $nm, 'created' => false);
        }
    }

    // Format dia cleanly (e.g. 0.330 -> 0.330, 0.400 -> 0.40)
    $dia_str = (round($dia_f * 100) == $dia_f * 100) ? number_format($dia_f, 2, '.', '') : number_format($dia_f, 3, '.', '');
    $name = "{$mat} {$dia_str} {$grade}";
    $code = "RM-{$mat}-" . str_replace('.', '', number_format($dia_f, 3, '.', '')) . "-{$grade}";
    $hsn  = ($mat === 'SS') ? '7223' : '7217';
    $det  = ($mat === 'SS')
        ? "Stainless Steel Fine Wire {$dia_str} mm Grade {$grade}"
        : "GI Fine Wire {$dia_str} mm Grade GI {$grade}";
    $now  = date('Y-m-d H:i:s');

    $stmt = $db->prepare("
        INSERT INTO product (
            category_id, name, product_code2, details, unit_id, no_of_days, reorder, economic, max_level,
            size, row_mat_puc, con_mat_puc, repeated, save_by, save_date, update_by, update_date,
            status, save_in_store, thread_data, outer_dia_1, outer_dia_2, outer_dia_3, outer_dia_4, outer_dia_5, outer_dia_6,
            inner_dia_1, thread_length, comp_length, across_flat, thinkness_data, no_of_coil,
            comp_part1, comp_part2, comp_part3, comp_part4, comp_part5,
            product_type, hsn_code, sgst, cgst, igst, brand, purchase_rate, sales_rate
        ) VALUES (
            111, ?, ?, ?, 1, 7, 200, 100, 1000,
            ?, 1, 0, 1, 1, ?, '', '0000-00-00 00:00:00',
            'Active', 1, '', '', '', '', '', '', '',
            '', '', '', '', '', '',
            0, 0, 0, 0, 0,
            'RM', ?, 9.00, 9.00, 18.00, '', 0.00, 0.00
        )
    ");
    $stmt->bind_param('ssssss', $name, $code, $det, $dia_str, $now, $hsn);
    if (!$stmt->execute()) {
        fwrite(STDERR, "RM Insert Error ({$name}): " . $stmt->error . "\n");
        exit(1);
    }
    $pid = (int)$db->insert_id;
    $stmt->close();
    echo "  + Created RM #{$pid}: {$name} (HSN {$hsn})\n";
    return array('product_id' => $pid, 'name' => $name, 'created' => true);
}

function find_or_create_fg($db, $size_mm, $type_word, $cons, $mat) {
    $mat = strtoupper($mat);
    $sz_str = number_format((float)$size_mm, 2, '.', '');
    $cons_c = str_replace(array(' ', '*'), array('', 'x'), trim($cons));
    $name   = "{$sz_str} mm {$type_word} ({$cons_c}) {$mat}";

    $stmt_chk = $db->prepare("SELECT product_id, name FROM product WHERE product_type = 'FG' AND status = 'Active' AND LOWER(name) = LOWER(?) LIMIT 1");
    $stmt_chk->bind_param('s', $name);
    $stmt_chk->execute();
    $res = $stmt_chk->get_result();
    if ($row = $res->fetch_assoc()) {
        $stmt_chk->close();
        return array('product_id' => (int)$row['product_id'], 'name' => $row['name'], 'created' => false);
    }
    $stmt_chk->close();

    $tag  = (strtolower($type_word) === 'strand') ? 'STR' : 'ROP';
    $code = "FG-{$tag}-" . str_replace('.', '', $sz_str) . "-" . strtoupper($cons_c) . "-{$mat}";
    $mat_full = ($mat === 'SS') ? 'Stainless Steel' : 'Galvanized Iron';
    $det  = "{$sz_str} mm {$mat_full} Wire {$type_word} {$cons_c} Construction";
    $now  = date('Y-m-d H:i:s');

    $stmt = $db->prepare("
        INSERT INTO product (
            category_id, name, product_code2, details, unit_id, no_of_days, reorder, economic, max_level,
            size, row_mat_puc, con_mat_puc, repeated, save_by, save_date, update_by, update_date,
            status, save_in_store, thread_data, outer_dia_1, outer_dia_2, outer_dia_3, outer_dia_4, outer_dia_5, outer_dia_6,
            inner_dia_1, thread_length, comp_length, across_flat, thinkness_data, no_of_coil,
            comp_part1, comp_part2, comp_part3, comp_part4, comp_part5,
            product_type, hsn_code, sgst, cgst, igst, brand, purchase_rate, sales_rate
        ) VALUES (
            8, ?, ?, ?, 1, 0, 100, 0, 0,
            ?, 0, 0, 0, 1, ?, '', '0000-00-00 00:00:00',
            'Active', 1, '', '', '', '', '', '', '',
            '', '', '', '', '', '',
            0, 0, 0, 0, 0,
            'FG', '7312', 9.00, 9.00, 18.00, '', 0.00, 0.00
        )
    ");
    $stmt->bind_param('sssss', $name, $code, $det, $sz_str, $now);
    if (!$stmt->execute()) {
        fwrite(STDERR, "FG Insert Error ({$name}): " . $stmt->error . "\n");
        exit(1);
    }
    $pid = (int)$db->insert_id;
    $stmt->close();
    echo "  + Created FG #{$pid}: {$name} (HSN 7312)\n";
    return array('product_id' => $pid, 'name' => $name, 'created' => true);
}

echo "=== STEP 1: Ensure RM Products for ALL BOM Wire Diameters (GI & SS) ===\n";
$rm_dias = array(0.200, 0.260, 0.300, 0.325, 0.330, 0.350, 0.370, 0.400, 0.440, 0.450, 0.480, 0.500, 0.550, 0.600, 0.650);
$rm_created = 0;
foreach (array('GI', 'SS') as $m) {
    foreach ($rm_dias as $d) {
        $r = find_or_create_rm($mysqli, $m, $d);
        if ($r['created']) $rm_created++;
    }
}
echo "RM Created: {$rm_created}\n\n";

echo "=== STEP 2: Ensure FG Products (BOTH GI & SS) for ALL Sizes ===\n";
$fg_specs = array(
    array(1.20, 'Strand', '3x9'),
    array(1.50, 'Strand', '1x19'),
    array(2.00, 'Strand', '1x19'),
    array(2.50, 'Strand', '1x19'),
    array(3.00, 'Rope',   '7x7'),
    array(3.10, 'Rope',   '7x7'),
    array(4.00, 'Rope',   '7x7'),
    array(4.50, 'Rope',   '7x7'),
    array(4.80, 'Rope',   '7x7'),
    array(5.00, 'Rope',   '7x7'),
    array(4.00, 'Rope',   '7x19'),
    array(5.00, 'Rope',   '7x19'),
    array(5.90, 'Rope',   '7x19'),
);
$fg_map = array(); // key: "3.00_7x7_GI" => product_id
$fg_created = 0;
foreach ($fg_specs as $fs) {
    foreach (array('GI', 'SS') as $m) {
        $r = find_or_create_fg($mysqli, $fs[0], $fs[1], $fs[2], $m);
        if ($r['created']) $fg_created++;
        $k = number_format($fs[0], 2, '.', '') . '_' . strtolower($fs[2]) . '_' . $m;
        $fg_map[$k] = $r['product_id'];
    }
}
echo "FG Created: {$fg_created}\n\n";

echo "=== STEP 3: Link ALL Existing product_design.fg_product_id & product_design_items.rm_product_id ===\n";
$d_res = q($mysqli, "SELECT * FROM product_design WHERE status = 'Active' ORDER BY id ASC");
$existing_designs = array();
$fg_linked = 0;
$rm_linked = 0;

while ($des = $d_res->fetch_assoc()) {
    $existing_designs[] = $des;
    $did  = (int)$des['id'];
    $mat  = strtoupper(trim($des['material_type'] ?: 'GI'));
    $sz   = number_format((float)$des['nominal_dia_mm'], 2, '.', '');
    $cons = strtolower(str_replace(array(' ', '*'), array('', 'x'), trim($des['construction'])));
    $k    = "{$sz}_{$cons}_{$mat}";

    if (isset($fg_map[$k]) && (int)$des['fg_product_id'] !== (int)$fg_map[$k]) {
        $fpid = (int)$fg_map[$k];
        q($mysqli, "UPDATE product_design SET fg_product_id = {$fpid} WHERE id = {$did}");
        echo "  -> Linked BOM #{$did} ({$des['design_code']}) => FG #{$fpid}\n";
        $fg_linked++;
    }

    // Link all RM items of this design
    $i_res = q($mysqli, "SELECT id, wire_dia_mm, component_label, rm_product_id FROM product_design_items WHERE design_id = {$did} AND component_source = 'RM' ORDER BY id ASC");
    while ($it = $i_res->fetch_assoc()) {
        $iid  = (int)$it['id'];
        $wdia = (float)$it['wire_dia_mm'];
        $lbl  = trim($it['component_label']);
        $imat = (stripos($lbl, 'SS') !== false) ? 'SS' : $mat;
        if ($wdia > 0) {
            $rm = find_or_create_rm($mysqli, $imat, $wdia);
            if ((int)$it['rm_product_id'] !== (int)$rm['product_id']) {
                $rpid = (int)$rm['product_id'];
                q($mysqli, "UPDATE product_design_items SET rm_product_id = {$rpid} WHERE id = {$iid}");
                $rm_linked++;
            }
        }
    }
}
echo "Existing BOMs linked to FG: {$fg_linked} | BOM RM layers linked: {$rm_linked}\n\n";

echo "=== STEP 4: Clone Counterpart BOMs (GI <-> SS) & Create Standard Strand BOMs (1.20–2.50mm GI & SS) ===\n";
$boms_created = 0;

// 4a. Clone each Rope BOM to its opposite material (GI -> SS, SS -> GI) if no BOM exists for that FG product yet
foreach ($existing_designs as $des) {
    $did  = (int)$des['id'];
    $mat  = strtoupper(trim($des['material_type'] ?: 'GI'));
    $opp  = ($mat === 'GI') ? 'SS' : 'GI';
    $sz   = number_format((float)$des['nominal_dia_mm'], 2, '.', '');
    $cons = strtolower(str_replace(array(' ', '*'), array('', 'x'), trim($des['construction'])));
    $opp_k = "{$sz}_{$cons}_{$opp}";
    if (!isset($fg_map[$opp_k])) continue;
    $opp_fg_id = (int)$fg_map[$opp_k];

    // Skip Option B / 1000m / BLK variants when cloning counterpart — keep 1 clean primary BOM per FG size+material
    if (preg_match('/(-B|-1000|-BLK)$/i', $des['design_code'])) continue;

    $chk = q($mysqli, "SELECT id FROM product_design WHERE fg_product_id = {$opp_fg_id} AND status = 'Active' LIMIT 1");
    if ($chk->num_rows > 0) continue;

    $new_code = "BOM-" . str_replace('.', '', $sz) . "-" . strtoupper($cons) . "-{$opp}";
    $new_name = "{$sz} mm Rope (" . $des['construction'] . ") {$opp}";
    $new_grade_id = ($opp === 'SS') ? 103 : 1;
    $new_grade_nm = ($opp === 'SS') ? 'G304' : '62A';

    // Read source items & recalculate weights for opposite material density
    $items = array();
    $tot_wt = 0.0;
    $tot_w  = 0;
    $i_res = q($mysqli, "SELECT * FROM product_design_items WHERE design_id = {$did} ORDER BY layer_order ASC, id ASC");
    while ($it = $i_res->fetch_assoc()) {
        $wdia = (float)$it['wire_dia_mm'];
        $wqty = (int)$it['wire_qty'];
        $lf   = (float)$it['lay_factor'];
        $uwt  = wire_wt_gm($wdia, $opp);
        $lwt  = round($uwt * $wqty * $lf, 4);
        $rm   = find_or_create_rm($mysqli, $opp, $wdia);
        $it['new_rm_pid'] = (int)$rm['product_id'];
        $it['new_label']  = $rm['name'];
        $it['new_uwt']    = $uwt;
        $it['new_lwt']    = $lwt;
        $tot_wt += $lwt;
        $tot_w  += (int)$it['line_total_wires'];
        $items[] = $it;
    }

    $stmt_d = $mysqli->prepare("
        INSERT INTO product_design (
            company_id, design_code, design_name, stage_no, stage_label, is_fg_sellable, fg_product_id,
            material_type, grade_id, grade_name, construction, nominal_dia_mm, tolerance_mm, lay_direction,
            lay_length_mm, recommended_machine_type, total_wires, calc_wt_per_mtr_gm, scrap_allowance_pct,
            revision_no, status, remarks, created_by
        ) VALUES (
            1, ?, ?, ?, ?, 'Yes', ?,
            ?, ?, ?, ?, ?, ?, ?,
            ?, ?, ?, ?, ?,
            'Rev 1.0', 'Active', ?, 1
        )
    ");
    $st_no  = (int)$des['stage_no'];
    $st_lbl = $des['stage_label'];
    $nom    = (float)$des['nominal_dia_mm'];
    $tol    = $des['tolerance_mm'];
    $ldir   = $des['lay_direction'];
    $llen   = (float)$des['lay_length_mm'];
    $mct    = $des['recommended_machine_type'];
    $scr    = (float)$des['scrap_allowance_pct'];
    $rem    = "Auto-generated {$opp} BOM paired from {$des['design_code']}";
    $stmt_d->bind_param('ssisisissdssdsidds',
        $new_code, $new_name, $st_no, $st_lbl, $opp_fg_id,
        $opp, $new_grade_id, $new_grade_nm, $des['construction'], $nom, $tol, $ldir,
        $llen, $mct, $tot_w, $tot_wt, $scr, $rem
    );
    if (!$stmt_d->execute()) {
        fwrite(STDERR, "Clone BOM Error ({$new_code}): " . $stmt_d->error . "\n");
        exit(1);
    }
    $new_did = (int)$mysqli->insert_id;
    $stmt_d->close();

    foreach ($items as $it) {
        $stmt_i = $mysqli->prepare("
            INSERT INTO product_design_items (
                design_id, layer_order, layer_role, component_source, rm_product_id, sub_design_id,
                component_label, wire_dia_mm, wire_qty, lay_factor, unit_wt_per_mtr_gm, line_wt_per_mtr_gm,
                line_total_wires, lay_dir, notes
            ) VALUES (?, ?, ?, 'RM', ?, 0, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $lo = (int)$it['layer_order'];
        $lr = $it['layer_role'];
        $rp = (int)$it['new_rm_pid'];
        $cl = $it['new_label'];
        $wd = (float)$it['wire_dia_mm'];
        $wq = (int)$it['wire_qty'];
        $lf = (float)$it['lay_factor'];
        $uw = (float)$it['new_uwt'];
        $lw = (float)$it['new_lwt'];
        $lt = (int)$it['line_total_wires'];
        $ld = $it['lay_dir'];
        $nt = $it['notes'];
        $stmt_i->bind_param('iisisdidddiss', $new_did, $lo, $lr, $rp, $cl, $wd, $wq, $lf, $uw, $lw, $lt, $ld, $nt);
        $stmt_i->execute();
        $stmt_i->close();
    }
    echo "  + Created BOM #{$new_did}: {$new_code} => FG #{$opp_fg_id} (" . count($items) . " RM layers, " . round($tot_wt, 2) . " g/m)\n";
    $boms_created++;
}

// 4b. Standard Strand BOMs (1.20 3x9, 1.50 1x19, 2.00 1x19, 2.50 1x19) in BOTH GI & SS
$strand_defs = array(
    array(1.20, '3x9',  array(array('Core Strand', 0.200, 3, 1.000, 'Straight'), array('Outer Wires', 0.200, 24, 1.030, 'RH'))),
    array(1.50, '1x19', array(array('King Wire',   0.300, 1, 1.000, 'Straight'), array('Inner Layer (6w)', 0.300, 6, 1.020, 'LH'), array('Outer Layer (12w)', 0.300, 12, 1.040, 'RH'))),
    array(2.00, '1x19', array(array('King Wire',   0.400, 1, 1.000, 'Straight'), array('Inner Layer (6w)', 0.400, 6, 1.020, 'LH'), array('Outer Layer (12w)', 0.400, 12, 1.040, 'RH'))),
    array(2.50, '1x19', array(array('King Wire',   0.500, 1, 1.000, 'Straight'), array('Inner Layer (6w)', 0.500, 6, 1.020, 'LH'), array('Outer Layer (12w)', 0.500, 12, 1.040, 'RH'))),
);
foreach ($strand_defs as $sd) {
    $sz_f = $sd[0];
    $sz   = number_format($sz_f, 2, '.', '');
    $cons = $sd[1];
    $layers = $sd[2];
    foreach (array('GI', 'SS') as $mat) {
        $k = "{$sz}_" . strtolower($cons) . "_{$mat}";
        if (!isset($fg_map[$k])) continue;
        $fg_id = (int)$fg_map[$k];
        $chk = q($mysqli, "SELECT id FROM product_design WHERE fg_product_id = {$fg_id} AND status = 'Active' LIMIT 1");
        if ($chk->num_rows > 0) continue;

        $code = "BOM-" . str_replace('.', '', $sz) . "-" . strtoupper($cons) . "-{$mat}";
        $name = "{$sz} mm Strand ({$cons}) {$mat}";
        $gid  = ($mat === 'SS') ? 103 : 1;
        $gnm  = ($mat === 'SS') ? 'G304' : '62A';

        $tot_wt = 0.0; $tot_w = 0; $built = array();
        foreach ($layers as $idx => $ly) {
            $uwt = wire_wt_gm($ly[1], $mat);
            $lwt = round($uwt * $ly[2] * $ly[3], 4);
            $rm  = find_or_create_rm($mysqli, $mat, $ly[1]);
            $tot_wt += $lwt;
            $tot_w  += $ly[2];
            $built[] = array($idx + 1, $ly[0], (int)$rm['product_id'], $rm['name'], $ly[1], $ly[2], $ly[3], $uwt, $lwt, $ly[4]);
        }

        $stmt_d = $mysqli->prepare("
            INSERT INTO product_design (
                company_id, design_code, design_name, stage_no, stage_label, is_fg_sellable, fg_product_id,
                material_type, grade_id, grade_name, construction, nominal_dia_mm, tolerance_mm, lay_direction,
                lay_length_mm, recommended_machine_type, total_wires, calc_wt_per_mtr_gm, scrap_allowance_pct,
                revision_no, status, remarks, created_by
            ) VALUES (
                1, ?, ?, 2, 'Stage 2 - Finished Strand', 'Yes', ?,
                ?, ?, ?, ?, ?, '+/- 0.03 mm', 'RHRL',
                18.00, 'Tubular Strander', ?, ?, 2.00,
                'Rev 1.0', 'Active', ?, 1
            )
        ");
        $rem = "Standard {$sz}mm {$cons} {$mat} strand BOM";
        $stmt_d->bind_param('ssisissdids', $code, $name, $fg_id, $mat, $gid, $gnm, $cons, $sz_f, $tot_w, $tot_wt, $rem);
        if (!$stmt_d->execute()) {
            fwrite(STDERR, "Strand BOM Error ({$code}): " . $stmt_d->error . "\n");
            exit(1);
        }
        $new_did = (int)$mysqli->insert_id;
        $stmt_d->close();

        foreach ($built as $b) {
            $stmt_i = $mysqli->prepare("
                INSERT INTO product_design_items (
                    design_id, layer_order, layer_role, component_source, rm_product_id, sub_design_id,
                    component_label, wire_dia_mm, wire_qty, lay_factor, unit_wt_per_mtr_gm, line_wt_per_mtr_gm,
                    line_total_wires, lay_dir, notes
                ) VALUES (?, ?, ?, 'RM', ?, 0, ?, ?, ?, ?, ?, ?, ?, ?, '')
            ");
            $stmt_i->bind_param('iisisdidddis', $new_did, $b[0], $b[1], $b[2], $b[3], $b[4], $b[5], $b[6], $b[7], $b[8], $b[5], $b[9]);
            $stmt_i->execute();
            $stmt_i->close();
        }
        echo "  + Created Strand BOM #{$new_did}: {$code} => FG #{$fg_id} (" . count($built) . " RM layers, " . round($tot_wt, 2) . " g/m)\n";
        $boms_created++;
    }
}

echo "\n=== FINAL SUMMARY ===\n";
$s1 = q($mysqli, "SELECT COUNT(*) AS c FROM product WHERE product_type='FG' AND status='Active'")->fetch_assoc()['c'];
$s2 = q($mysqli, "SELECT COUNT(*) AS c FROM product WHERE product_type='RM' AND status='Active'")->fetch_assoc()['c'];
$s3 = q($mysqli, "SELECT COUNT(*) AS c FROM product_design WHERE status='Active'")->fetch_assoc()['c'];
$s4 = q($mysqli, "SELECT COUNT(*) AS c FROM product_design WHERE status='Active' AND fg_product_id = 0")->fetch_assoc()['c'];
$s5 = q($mysqli, "SELECT COUNT(*) AS c FROM product_design_items WHERE component_source='RM' AND rm_product_id = 0")->fetch_assoc()['c'];
echo "Active FG Products: {$s1} | Active RM Products: {$s2}\n";
echo "Active BOM Designs: {$s3} | Unlinked BOMs (fg_product_id=0): {$s4} | Unlinked RM Layers (rm_product_id=0): {$s5}\n";
