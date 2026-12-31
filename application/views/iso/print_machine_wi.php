<?php
$comp = (isset($company) && is_array($company)) ? $company : array();
$comp_name = strtoupper(trim((string)($comp['full_name'] ?? ($comp['short_name'] ?? 'METALCORE INDUSTRIES'))));
$comp_logo = !empty($comp['logo_url']) ? $comp['logo_url'] : (!empty($comp['logo']) ? base_url(ltrim($comp['logo'], '/')) : '');
$comp_addr = trim((string)($comp['full_address'] ?? ''));
$doc_no  = !empty($doc['doc_no']) ? $doc['doc_no'] : 'MCI-QMS-WI';
$rev_no  = isset($doc['rev_no']) && $doc['rev_no'] !== '' ? $doc['rev_no'] : '00';
$eff_dt  = !empty($doc['effective_date']) ? date('d-m-Y', strtotime($doc['effective_date'])) : date('d-m-Y');
$key     = !empty($wi_key) ? $wi_key : 'rope_mc';

$wis = array(
    'spooling_mc' => array(
        'title_en' => 'SPOOLING MACHINE — OPERATING & SAFETY INSTRUCTIONS',
        'title_hi' => 'स्पूलिंग मशीन — संचालन एवं सुरक्षा निर्देश',
        'sections' => array(
            array('OPERATING INSTRUCTIONS / संचालन निर्देश', array(
                array('1. Load the raw material coil/spool onto the pay-off stand as per the given production program.', 'सबसे पहले दिए गए प्रोग्राम के अनुसार मटेरियल को पे-ऑफ (Pay-off) पर लोड करें।'),
                array('2. Pass the wire from the pay-off through the tension pulleys and bring it cleanly to the machine.', 'सारे तारों को पे-ऑफ व पुली से होते हुए मशीन तक लेकर आएं।'),
                array('3. Mount the required empty bobbin properly onto the shaft as per the program.', 'दी गई साइज के अनुसार खाली बॉबिन को शाफ्ट पर लगाएं।'),
                array('4. Set the machine speed/RPM as specified in the production control panel.', 'कंट्रोल पैनल में दी गई स्पीड/सेटिंग सेट करें।'),
                array('5. Pass the wire firmly through the traverse guide and tie it securely onto the bobbin mounted on the shaft.', 'तार को ट्रैवर्स गाइड से निकालकर शाफ्ट पर लगी बॉबिन पर अच्छी तरह बाँधें।'),
                array('6. After securing the wire, press the Start button on the control panel to run the machine.', 'तार बाँधने के बाद मशीन पर लगे कंट्रोल पैनल से स्टार्ट बटन दबाकर मशीन चालू करें।'),
            )),
            array('SAFETY INSTRUCTIONS / सुरक्षा निर्देश', array(
                array('1. Keep the machine’s normal earthing properly connected at all times.', 'मशीन की नॉर्मल अर्थिंग सही रखें।'),
                array('2. Do not allow loose wires, oil, or grease to accumulate around the machine.', 'मशीन के आस-पास तार के टुकड़े, तेल व ग्रीस जमा नहीं होने चाहिए।'),
                array('3. All motors on rewinding/spooling machines must be properly covered with guards.', 'सभी रिवाइंडिंग/स्पूलिंग मशीनों पर लगे मोटर ढककर बंद रखे होने चाहिए।'),
                array('4. Never wear loose clothes (like kurta, muffler, gamcha) near moving pulleys or shafts.', 'पुली या शाफ्ट के पास कोई भी ढीले कपड़े जैसे मफलर व गमछा नहीं पहनें।'),
                array('5. Do not touch or stand on open panels or electrical switches.', 'कंट्रोल पैनल या स्विच के पास पानी/गीलापन नहीं होना चाहिए।'),
                array('6. Always wear proper PPE (safety gloves and safety shoes) while operating the machine.', 'मशीन चलाते समय सेफ्टी ग्लव्स और सेफ्टी शूज का उपयोग अवश्य करें।'),
            )),
        ),
    ),
    'rope_finish' => array(
        'title_en' => 'ROPE FINISH MACHINE — TOOLING SETTING INSTRUCTIONS',
        'title_hi' => 'रोप फिनिश मशीन — टूलिंग सेटिंग निर्देश',
        'sections' => array(
            array('HEAD SETTING WORK INSTRUCTIONS / हेड सेटिंग निर्देश', array(
                array('1. Fix the head on the machine as per the assigned production program.', 'सबसे पहले दिए गए प्रोग्राम के अनुसार मशीन पर हेड लगाएं।'),
                array('2. After fixing the head, pass all wires/strands from the machine cleanly through the head.', 'हेड लगाने के बाद मशीन पर लगे सभी तारों को हेड से सेट करें।'),
                array('3. Properly align and set the head after all wires pass through it.', 'हेड पर तार सेट करने के बाद हेड की सही सेटिंग करें।'),
                array('4. Ensure the head setting keeps the finished strand/rope compact so it does not open/unravel.', 'हेड की सेटिंग इस प्रकार करें कि माल खुले नहीं।'),
            )),
            array('DIE SETTING WORK INSTRUCTIONS / डाई सेटिंग निर्देश', array(
                array('1. Fit the die on the machine as per the specified program size.', 'दिए गए प्रोग्राम साइज के अनुसार मशीन पर डाई लगाएं।'),
                array('2. Check that the die inner profile and finish are clean and undamaged.', 'डाई की प्रोफाइल और सतह सही होनी चाहिए।'),
                array('3. Die size should be slightly smaller than the finished strand/rope diameter as per program.', 'डाई का साइज दिए गए प्रोग्राम या रनिंग साइज के अनुसार सही/थोड़ा कम होना चाहिए।'),
                array('4. The die opening must match the running wire so that the finished wire size stays within specification.', 'डाई का साइज रनिंग वायर के अनुरूप हो ताकि फाइनल तार का साइज स्पेसिफिकेशन के अंदर ही आए।'),
            )),
            array('KILLING PLATE SETTING WORK INSTRUCTIONS / किलिंग प्लेट सेटिंग निर्देश', array(
                array('1. Install the killing plate on the machine as per the program size.', 'दिए गए प्रोग्राम साइज के अनुसार मशीन पर किलिंग प्लेट लगाएं।'),
                array('2. Ensure rollers on the killing plate rotate freely and have no grooves/wear marks.', 'किलिंग प्लेट पर लगे रोलर सही घूमने चाहिए, रोलर के अंदर गड्ढे नहीं होने चाहिए।'),
                array('3. Killing plate rollers must not be jammed or cut.', 'किलिंग प्लेट के रोलर कटे हुए नहीं होने चाहिए।'),
                array('4. Adjust roller clearance properly so the finished wire/rope runs straight and within tolerance.', 'किलिंग प्लेट रोलर की सेटिंग सही करें ताकि वायर/रोप सीधा चले और साइज स्पेसिफिकेशन के अंदर आए।'),
            )),
        ),
    ),
    'rope_mc' => array(
        'title_en' => 'ROPE MACHINE — OPERATING & SAFETY INSTRUCTIONS',
        'title_hi' => 'रोप मशीन — संचालन एवं सुरक्षा निर्देश',
        'sections' => array(
            array('OPERATING INSTRUCTIONS / संचालन निर्देश', array(
                array('1. Load the required bobbins/material onto the machine cradle as per the given program.', 'सबसे पहले दिए गए प्रोग्राम के अनुसार मटेरियल/बॉबिन को मशीन में लोड करें।'),
                array('2. Pass all wires from the tube/guide holes carefully up to the front lay plate.', 'सारे तारों को ट्यूब पर लगे गाइड/पुली से पास करते हुए ट्यूब के आखिरी छोर तक लाएं।'),
                array('3. Install the proper die according to the running wire rope size.', 'रनिंग साइज के अनुसार सही डाई लगाएं।'),
                array('4. Pass all wires through the die and tension pulley, then tie firmly onto the take-up bobbin.', 'सारे तारों को डाई से निकालकर पुली पर चढ़ाते हुए खाली टेक-अप बॉबिन पर लगाएं।'),
                array('5. Turn ON the machine power/main switch and verify direction (Forward/Reverse) before running.', 'मुख्य पावर स्विच ऑन करें और चलाने से पहले दिशा (फॉरवर्ड/रिवर्स) की जाँच करें।'),
                array('6. Once direction is confirmed, set the speed on the control panel and start the machine slowly.', 'सही दिशा सुनिश्चित होने पर कंट्रोल पैनल में दी गई स्पीड सेट करके मशीन धीरे-धीरे चालू करें।'),
                array('7. Use the Green push button to start and the Red push button to stop the machine.', 'हरे रंग के बटन से मशीन चालू करें और लाल रंग के बटन से मशीन बंद करें।'),
                array('8. In case of any emergency, immediately press the Red Emergency Stop button.', 'किसी भी तरह की इमरजेंसी होने पर तुरंत लाल इमरजेंसी स्टॉप बटन दबाकर मशीन बंद करें।'),
            )),
            array('SAFETY INSTRUCTIONS / सुरक्षा निर्देश', array(
                array('1. Keep the machine’s normal earthing properly connected at all times.', 'मशीन की नॉर्मल अर्थिंग सही रखें।'),
                array('2. Do not leave wire scraps, oil, or grease lying around the machine area.', 'मशीन के आस-पास तार के टुकड़े, तेल व ग्रीस जमा नहीं होने चाहिए।'),
                array('3. Keep safety guards, covers, and doors properly closed while the machine is running.', 'मशीन चलते समय सभी सेफ्टी गार्ड, कवर और गेट पूरी तरह बंद होने चाहिए।'),
                array('4. Shut down all idle/unused machines properly.', 'सभी बंद/अतिरिक्त मशीनों के स्विच बंद होने चाहिए।'),
                array('5. Never wear loose clothes (muffler, gamcha, loose sleeves) near rotating parts.', 'पुली या घूमते भागों के पास ढीले कपड़े जैसे मफलर व गमछा नहीं पहनें।'),
                array('6. Ensure no water or oil leaks around the control panel.', 'कंट्रोल पैनल के पास पानी या तेल का रिसाव नहीं होना चाहिए।'),
                array('7. Always stop the machine completely before performing any repair, die change, or bobbin loading.', 'मशीन की किसी भी रिपेयरिंग, डाई या बॉबिन बदलने से पहले मशीन को पूरी तरह रोककर लॉक करें।'),
            )),
        ),
    ),
);
$wi = $wis[$key] ?? $wis['rope_mc'];
?>
<!DOCTYPE html>
<html lang="hi">
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars($doc_no . ' — ' . $wi['title_en']); ?></title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; background: #cbd5e1; font-family: 'Nirmala UI', 'Mangal', 'Segoe UI', Arial, sans-serif; color: #111; font-size: 11.5px; line-height: 1.5; }
    .toolbar { background: #0f172a; color: #fff; padding: 8px 16px; display: flex; align-items: center; justify-content: space-between; }
    .toolbar button { background: #e37209; color: #fff; border: none; border-radius: 5px; padding: 6px 14px; font-weight: 700; cursor: pointer; font-size: 12px; }
    .page { width: 210mm; min-height: 297mm; margin: 12px auto; background: #fff; padding: 13mm 14mm; box-shadow: 0 4px 18px rgba(0,0,0,0.22); }
    table.hdr { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
    table.hdr td { border: 1px solid #111; padding: 7px 9px; vertical-align: middle; }
    h3.sec { font-size: 12.5px; font-weight: 800; background: #e2e8f0; color: #0f172a; border: 1px solid #334155; padding: 5px 10px; margin: 14px 0 8px; }
    ul.steps { margin: 0 0 10px 0; padding: 0; list-style: none; }
    ul.steps li { border-bottom: 1px dashed #cbd5e1; padding: 6px 4px; }
    .en { font-weight: 700; color: #0f172a; }
    .hi { display: block; color: #334155; margin-top: 2px; font-size: 11.3px; }
    table.sig { width: 100%; border-collapse: collapse; margin-top: 28px; }
    table.sig td { border: 1px solid #222; width: 50%; padding: 8px 10px; height: 56px; vertical-align: top; font-weight: 700; }
    @page { size: A4 portrait; margin: 0; }
    @media print { body { background: #fff; } .toolbar { display: none !important; } .page { margin: 0; box-shadow: none; width: 210mm; min-height: 297mm; } h3.sec { background: #e2e8f0 !important; color: #000 !important; } }
</style>
</head>
<body>
<div class="toolbar">
    <strong><?php echo htmlspecialchars($doc_no . ' — ' . $wi['title_en']); ?></strong>
    <div style="display:flex;gap:8px;">
        <button onclick="window.print()">&#128424; Print A4</button>
        <button style="background:#475569;" onclick="window.close()">Close</button>
    </div>
</div>
<div class="page">
    <table class="hdr">
        <tr>
            <td style="width:30%;">
                <div style="display:flex;align-items:center;gap:8px;">
                    <?php if ($comp_logo !== ''): ?><img src="<?php echo htmlspecialchars($comp_logo); ?>" alt="Logo" style="max-height:44px;max-width:74px;object-fit:contain;flex-shrink:0;" onerror="this.style.display='none'"><?php endif; ?>
                    <div style="line-height:1.25;">
                        <div style="font-weight:800;font-size:11.2px;"><?php echo htmlspecialchars($comp_name); ?></div>
                        <?php if ($comp_addr !== ''): ?><div style="font-size:8px;color:#475569;"><?php echo htmlspecialchars($comp_addr); ?></div><?php endif; ?>
                    </div>
                </div>
            </td>
            <td style="width:42%;text-align:center;">
                <div style="font-size:13.5px;font-weight:800;"><?php echo htmlspecialchars($wi['title_en']); ?></div>
                <div style="font-size:11px;font-weight:700;color:#475569;margin-top:2px;"><?php echo htmlspecialchars($wi['title_hi']); ?></div>
            </td>
            <td style="width:28%;font-size:9.6px;line-height:1.5;">
                <strong>FMT NO.:</strong> <?php echo htmlspecialchars($doc_no); ?><br>
                <strong>REV. NO.:</strong> <?php echo htmlspecialchars($rev_no); ?><br>
                <strong>EFF. DATE:</strong> <?php echo htmlspecialchars($eff_dt); ?>
            </td>
        </tr>
    </table>

    <?php foreach ($wi['sections'] as $sec): ?>
        <h3 class="sec"><?php echo htmlspecialchars($sec[0]); ?></h3>
        <ul class="steps">
            <?php foreach ($sec[1] as $st): ?>
                <li>
                    <span class="en"><?php echo htmlspecialchars($st[0]); ?></span>
                    <span class="hi"><?php echo htmlspecialchars($st[1]); ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endforeach; ?>

    <table class="sig">
        <tr>
            <td>Prepared By — Production / QMS</td>
            <td>Approved By — M.R. / Managing Director</td>
        </tr>
    </table>
</div>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
