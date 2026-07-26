<!DOCTYPE html>
<html>
<head>
    <title>Operator Plan Card - Machine <?php echo $machine['name']; ?></title>
    <style>
        body { font-family: sans-serif; padding: 20px; color: black; background: white; }
        h1, h2 { text-align: center; margin-bottom: 5px; margin-top: 0; }
        .info { text-align: center; margin-bottom: 25px; font-size: 14px; color: #555; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { border: 1px solid black; padding: 10px; text-align: center; }
        th { background-color: #f2f2f2; font-weight: bold; }
        .text-left { text-align: left; }
        .demand { font-size: 12px; text-align: left; background-color: #fafafa; padding: 10px; }
    </style>
</head>
<body>
    <h2>PRODUCTION OPERATOR PLAN CARD</h2>
    <h1>MACHINE: <?php echo $machine['name']; ?></h1>
    <div class="info">Printed on: <?php echo date('d-m-Y h:i A'); ?></div>
    
    <table>
        <thead>
            <tr>
                <th style="width: 50px;">Rank</th>
                <th class="text-left">Drawing Specification</th>
                <th>Grade</th>
                <th>Target Qty</th>
                <th>Est. Start Date/Time</th>
                <th>Est. Finish Date/Time</th>
                <th>Customer</th>
                <th>UTS Req.</th>
                <th>Breaking Load Req.</th>
            </tr>
        </thead>
        <tbody>
             <?php 
             $idx = 1;
             foreach($plans as $p) { ?>
                 <tr>
                     <td><strong><?php echo $p['plan_code'] ? $p['plan_code'] : 'P'.$p['plan_id']; ?> (P<?php echo $idx; ?>)</strong></td>
                     <td class="text-left"><strong><?php echo $p['in_name']; ?></strong> &rarr; <strong><?php echo $p['out_name']; ?></strong></td>
                     <td><?php echo $p['gname']; ?></td>
                     <td><strong><?php echo number_format($p['target_qty'], 2); ?> Kgs</strong></td>
                     <td style="font-size: 12px;"><?php echo date('d-m-Y h:i A', strtotime($p['start_date_time'])); ?></td>
                     <td style="font-size: 12px; font-weight: bold;"><?php echo date('d-m-Y h:i A', strtotime($p['finish_date_time'])); ?></td>
                     <td><?php echo !empty($p['customer_name']) ? $p['customer_name'] : '-'; ?></td>
                     <td><?php echo !empty($p['uts_req']) ? $p['uts_req'] : '-'; ?></td>
                     <td><?php echo !empty($p['breaking_load_req']) ? $p['breaking_load_req'] : '-'; ?></td>
                 </tr>
                 <?php if(!empty($p['other_demand'])) { ?>
                     <tr>
                         <td colspan="9" class="demand">
                             <strong>Operator Instructions / Notes:</strong> <?php echo nl2br(htmlentities($p['other_demand'])); ?>
                         </td>
                     </tr>
                 <?php } ?>
             <?php 
                 $idx++;
             } ?>
        </tbody>
    </table>
</body>
</html>
