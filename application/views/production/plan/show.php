<style>
    /* Dark Warm Grey dashboard Theme (Matches Store stocklist theme) */
    .kanban-col-card {
        background-color: #333333 !important;
        border: 1px solid #444444 !important;
        color: #f8fafc !important;
        border-radius: 10px !important;
    }
    
    .kanban-col-header {
        background-color: #222222 !important;
        border-bottom: 1px solid #444444 !important;
        color: #f8fafc !important;
        border-radius: 10px 10px 0 0 !important;
    }

    .machine-column, #unassigned-pool {
        min-height: 550px;
        background-color: #222222 !important;
        border-radius: 0 0 8px 8px;
        border: 1px solid #444444;
    }

    .ui-autocomplete {
        z-index: 999999999 !important;
    }
    
    .cursor-grab {
        cursor: grab;
    }
    
    .cursor-grab:active {
        cursor: grabbing;
    }
    
    /* Card Styles */
    .plan-card {
        background-color: #333333 !important;
        border: 1px solid #555555 !important;
        color: #cbd5e1 !important;
        transition: transform 0.2s, box-shadow 0.2s;
        border-radius: 8px !important;
        position: relative !important;
        z-index: 1 !important;
    }
    
    .plan-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.5) !important;
        border-color: #666666 !important;
        z-index: 50 !important;
    }
    
    /* When dropdown menu checklist is open inside the card, give it the highest z-index */
    .plan-card:focus-within {
        z-index: 100 !important;
    }
    
    .plan-card strong {
        color: #f8fafc !important;
    }
    
    /* Highlight Multi-Machine Plans with warm amber/brown tint */
    .plan-card.multi-machine-plan {
        background-color: #3f2d1e !important;
        border: 1px solid #d97706 !important;
    }

    .ui-state-highlight {
        border: 2px dashed #666666;
        background-color: #222222;
        height: 140px;
        margin-bottom: 1rem;
        border-radius: 8px;
    }
    
    /* Checklist Dropdown (Dark Background, White Text) */
    .dropdown-menu-keep-open {
        background-color: #333333 !important;
        border: 1px solid #555555 !important;
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.5);
    }
    
    .dropdown-menu-keep-open .mc-row:hover {
        background-color: #444444 !important;
    }
</style>

<!-- ============ Body content start ============= -->
<div class="main-content">
    <div class="breadcrumb mb-4 d-flex justify-content-between align-items-center">
        <div>
            <h1 class="font-weight-bold" style="color: #f8fafc !important;"><i class="i-Calendar-4 mr-2"></i>Production Scheduling & Kanban Board</h1>
            <ul>
                <li style="color: #cbd5e1 !important;">Production</li>
                <li style="color: #cbd5e1 !important;">Kanban Schedule</li>
            </ul>
        </div>
        <div>
            <button onclick="loadPlanModal('')" class="btn px-4 shadow-lg font-weight-bold" data-toggle="modal" data-target=".plan-modal-lg" style="background-color: <?php echo $this->Company->table_bg_color(); ?> !important; color: <?php echo $this->Company->table_ft_color(); ?> !important; border: none;">
                <i class="i-Add mr-2"></i>Create Global Plan
            </button>
        </div>
    </div>
    
    <div class="separator-breadcrumb border-top"></div>
    
    <!-- Kanban Board Layout -->
    <div class="row">
        <!-- Unassigned Pool Column -->
        <div class="col-md-2 mb-3">
            <div class="card kanban-col-card shadow-lg" style="min-height: 750px;">
                <div class="card-header font-weight-bold d-flex align-items-center" style="background-color: #222222 !important; color: #cbd5e1 !important; border-radius: 10px 10px 0 0; border-bottom: 1px solid #444444;">
                    <i class="i-Folder-Archive mr-2 text-18 text-warning"></i>Global Plan Pool (Unassigned)
                </div>
                <div class="card-body p-2" id="unassigned-pool" style="min-height: 650px;">
                    <?php 
                    $unassigned_plans = array_filter($plans, function($p) {
                        return empty($p['mc_id']);
                    });
                    if (empty($unassigned_plans)) {
                        echo '<div class="text-center text-muted italic p-4 empty-msg">No unassigned plans. Drag here to unassign.</div>';
                    }
                    foreach ($unassigned_plans as $p) {
                        $rem = floatval($p['target_qty']) - floatval($p['produced_qty']);
                        if ($rem < 0) $rem = 0;
                    ?>
                        <div class="card mb-3 plan-card shadow-sm cursor-grab" data-plan-id="<?php echo $p['plan_id']; ?>" id="plan-<?php echo $p['plan_id']; ?>" style="border-left: 4px solid #eab308 !important;">
                            <div class="card-body p-3">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="badge font-weight-bold text-12 px-2 py-1" style="background-color: #222222 !important; color: #f8fafc !important; border: 1px solid #555555 !important;"><?php echo $p['plan_code'] ? $p['plan_code'] : 'P'.$p['plan_id']; ?></span>
                                    <span class="badge" style="background-color: #444444 !important; color: #cbd5e1 !important; font-size: 11px;"><?php echo $p['status']; ?></span>
                                </div>
                                <h6 class="font-weight-bold mb-1" style="color: #f8fafc !important;"><?php echo $p['in_name']; ?> &rarr; <?php echo $p['out_name']; ?></h6>
                                <div class="text-11 mt-2" style="color: #cbd5e1 !important;">
                                    <strong>Grade:</strong> <?php echo $p['gname']; ?><br>
                                    <strong>Dia / Spool-Coil:</strong> <?php echo !empty($p['dia']) ? $p['dia'] : '-'; ?> / <?php echo !empty($p['spool_coil']) ? $p['spool_coil'] : '-'; ?><br>
                                    <strong>UTS / B.L:</strong> <?php echo !empty($p['uts_req']) ? $p['uts_req'] : '-'; ?> / <?php echo !empty($p['breaking_load_req']) ? $p['breaking_load_req'] : '-'; ?><br>
                                    <strong>Speed:</strong> <?php echo !empty($p['target_speed']) ? $p['target_speed'] : '-'; ?><br>
                                    <strong>Target:</strong> <?php echo number_format($p['target_qty'], 2); ?> Kgs<br>
                                    <strong>Rem:</strong> <span class="font-weight-bold" style="color: #fda4af; background-color: rgba(253, 164, 175, 0.15); padding: 1px 6px; border-radius: 4px; display: inline-block; font-size: 10px;"><?php echo number_format($rem, 2); ?></span><br>
                                    <strong>Cust:</strong> <?php echo !empty($p['customer_name']) ? $p['customer_name'] : '-'; ?>
                                </div>
                                <div class="mt-2 text-right">
                                    <button onclick="loadPlanModal(<?php echo $p['plan_id']; ?>)" class="btn btn-warning btn-sm p-1 mr-1 text-white" data-toggle="modal" data-target=".plan-modal-lg"><i class="i-Pen-2"></i></button>
                                    <button onclick="deletePlan(<?php echo $p['plan_id']; ?>)" class="btn btn-danger btn-sm p-1"><i class="i-Close-Window"></i></button>
                                </div>
                            </div>
                        </div>
                    <?php } ?>
                </div>
            </div>
        </div>

        <!-- Machine Columns -->
        <div class="col-md-10 mb-3">
            <div class="d-flex flex-wrap flex-md-nowrap" style="gap: 15px; width: 100%; align-items: start;">
                <?php foreach($machines as $m) { 
                    // Filter plans assigned to this machine
                    $machine_plans = array_filter($plans, function($p) use ($m) {
                        if (empty($p['mc_id'])) return false;
                        $assigned_mcs = explode(',', $p['mc_id']);
                        return in_array($m['mc_id'], $assigned_mcs);
                    });
                    
                    // Sort plans assigned to this machine by machine-specific order ascending
                    usort($machine_plans, function($a, $b) use ($m) {
                        $mc_id = $m['mc_id'];
                        
                        $orders_a = !empty($a['mc_orders']) ? json_decode($a['mc_orders'], true) : array();
                        $order_a = isset($orders_a[$mc_id]) ? intval($orders_a[$mc_id]) : intval($a['plan_order']);
                        
                        $orders_b = !empty($b['mc_orders']) ? json_decode($b['mc_orders'], true) : array();
                        $order_b = isset($orders_b[$mc_id]) ? intval($orders_b[$mc_id]) : intval($b['plan_order']);
                        
                        if ($order_a == $order_b) {
                            return intval($a['plan_id']) - intval($b['plan_id']);
                        }
                        return $order_a - $order_b;
                    });
                ?>
                    <div class="flex-grow-1" style="min-width: 250px; flex: 1 1 0%;">
                        <div class="card kanban-col-card shadow-lg" style="min-height: 580px;">
                            <div class="card-header kanban-col-header d-flex justify-content-between align-items-center">
                                <span class="font-weight-bold" style="color: #f8fafc !important;"><i class="i-Gear text-info mr-2"></i><?php echo $m['mname']; ?></span>
                                 <a href="<?php echo base_url().'index.php/Production/print_operator_plan/'.$m['mc_id']; ?>" target="_blank" class="btn btn-sm py-0 px-2 text-11 shadow-sm font-weight-bold" style="background-color: <?php echo $this->Company->table_bg_color(); ?> !important; color: <?php echo $this->Company->table_ft_color(); ?> !important; border: none;">Print</a>
                            </div>
                            <div class="card-body p-2 machine-column" id="mc-<?php echo $m['mc_id']; ?>" data-mc-id="<?php echo $m['mc_id']; ?>">
                                <?php 
                                if (empty($machine_plans)) {
                                    echo '<div class="text-center text-muted text-11 p-4 empty-msg">No plans. Drag plan here.</div>';
                                }
                                $idx = 1;
                                foreach($machine_plans as $p) { 
                                    $remaining = floatval($p['target_qty']) - floatval($p['produced_qty']);
                                    if ($remaining < 0) $remaining = 0;
                                    
                                    // Check if this plan is assigned to multiple machines
                                    $m_ids = array_filter(explode(',', $p['mc_id']));
                                    $is_multi_machine = count($m_ids) > 1;
                                    $border_color_style = $is_multi_machine ? 'border-left: 5px solid #a855f7 !important;' : 'border-left: 5px solid #10b981 !important;';
                                ?>
                                    <div class="card mb-3 plan-card shadow-sm cursor-grab <?php echo $is_multi_machine ? 'multi-machine-plan' : ''; ?>" data-plan-id="<?php echo $p['plan_id']; ?>" id="plan-mc-<?php echo $m['mc_id']; ?>-<?php echo $p['plan_id']; ?>" style="<?php echo $border_color_style; ?>">
                                        <div class="card-body p-2">
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <div>
                                                    <!-- Global Month Serial Number (Explicit inline styles to prevent theme overrides) -->
                                                    <span class="badge font-weight-bold text-11 px-2 py-1 mr-1" style="background-color: #222222 !important; color: #f8fafc !important; border: 1px solid #555555 !important;"><?php echo $p['plan_code'] ? $p['plan_code'] : 'P'.$p['plan_id']; ?></span>
                                                    <!-- Machine program label (P1, P2, P3...) in Green badge -->
                                                    <span class="badge font-weight-bold text-11 px-2 py-1" style="background-color: #dcfce7 !important; color: #15803d !important; border: 1px solid #15803d !important;">P<?php echo $idx; ?></span>
                                                </div>
                                                <span class="badge text-10" style="background-color: #444444 !important; color: #cbd5e1 !important; font-weight: bold;"><?php echo $p['status']; ?></span>
                                            </div>
                                            
                                            <div class="font-weight-bold text-12 mt-1" style="color: #f8fafc !important;"><?php echo $p['in_name']; ?> &rarr; <?php echo $p['out_name']; ?></div>
                                            
                                            <div class="text-10 mt-1 text-left" style="color: #cbd5e1 !important;">
                                                <strong>Dia / Spool-Coil:</strong> <span style="color: #f8fafc !important;"><?php echo !empty($p['dia']) ? $p['dia'] : '-'; ?> / <?php echo !empty($p['spool_coil']) ? $p['spool_coil'] : '-'; ?></span><br>
                                                <strong>UTS / B.L:</strong> <span style="color: #f8fafc !important;"><?php echo !empty($p['uts_req']) ? $p['uts_req'] : '-'; ?> / <?php echo !empty($p['breaking_load_req']) ? $p['breaking_load_req'] : '-'; ?></span><br>
                                                <strong>Speed:</strong> <span style="color: #f8fafc !important;"><?php echo !empty($p['target_speed']) ? $p['target_speed'] : '-'; ?></span><br>
                                                <strong>T:</strong> <span style="color: #f8fafc !important;"><?php echo number_format($p['target_qty'], 1); ?></span> | <strong>P:</strong> <span class="text-success font-weight-bold"><?php echo number_format($p['produced_qty'], 1); ?></span><br>
                                                <strong>Rem:</strong> <span class="font-weight-bold" style="color: #fda4af; background-color: rgba(253, 164, 175, 0.15); padding: 1px 6px; border-radius: 4px; display: inline-block; font-size: 10px;"><?php echo number_format($remaining, 1); ?></span><br>
                                                <?php
                                                $start_times = !empty($p['mc_start_times']) ? json_decode($p['mc_start_times'], true) : array();
                                                $finish_times = !empty($p['mc_finish_times']) ? json_decode($p['mc_finish_times'], true) : array();
                                                $mc_start = isset($start_times[$m['mc_id']]) ? $start_times[$m['mc_id']] : $p['start_date_time'];
                                                $mc_finish = isset($finish_times[$m['mc_id']]) ? $finish_times[$m['mc_id']] : $p['finish_date_time'];
                                                ?>
                                                <strong>Start:</strong> <span style="color: #94a3b8;" class="font-weight-bold"><?php echo date('d-m h:i A', strtotime($mc_start)); ?></span><br>
                                                <strong>Finish:</strong> <span style="color: #38bdf8;" class="font-weight-bold"><?php echo date('d-m h:i A', strtotime($mc_finish)); ?></span>
                                            </div>
                                            
                                            <!-- If multi-machine, show names of machines it runs on -->
                                            <?php if ($is_multi_machine) { 
                                                $names_arr = array();
                                                foreach($m_ids as $mid) {
                                                    foreach($machines as $mac) {
                                                        if ($mac['mc_id'] == $mid) $names_arr[] = $mac['mname'];
                                                    }
                                                }
                                            ?>
                                                <div class="mt-1 font-weight-bold" style="color: #c084fc; font-size: 8.5px !important; line-height: 1.1;">
                                                    <i class="i-Gear mr-1"></i>Running on: <?php echo implode(', ', $names_arr); ?>
                                                </div>
                                            <?php } ?>
                                            
                                            <div class="mt-2 d-flex justify-content-between align-items-center">
                                                <!-- Add/Link to another machine dropdown checklist -->
                                                <div class="dropdown">
                                                    <button class="btn dropdown-toggle py-0 px-2 text-10 font-weight-bold text-white" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" style="background-color: #0284c7; border: none; border-radius: 4px; display: inline-block;">
                                                        + M/C
                                                    </button>
                                                    <div class="dropdown-menu p-2 dropdown-menu-keep-open" style="z-index: 1060; min-width: 180px; background-color: #1e293b !important; border: 1px solid #475569 !important;">
                                                        <h6 class="dropdown-header text-10 p-1 font-weight-bold text-white border-bottom mb-1" style="color: #f8fafc !important;">Run also on:</h6>
                                                        <?php foreach($machines as $mac) { 
                                                            $assigned_arr = explode(',', $p['mc_id']);
                                                            $is_checked = in_array($mac['mc_id'], $assigned_arr);
                                                        ?>
                                                            <div class="p-1 d-flex align-items-center mc-row" style="cursor: pointer; color: #f8fafc !important;" onclick="var cb = $(this).find('input'); cb.prop('checked', !cb.prop('checked')).trigger('change');">
                                                                 <input type="checkbox" class="mr-2 mc-check" style="width: 14px; height: 14px; cursor: pointer;"
                                                                        <?php if($is_checked) echo 'checked'; ?>
                                                                        onclick="event.stopPropagation();"
                                                                        onChange="saveMachineToggle(<?php echo $p['plan_id']; ?>, <?php echo $mac['mc_id']; ?>, this.checked ? '1' : '0')">
                                                                 <span class="text-11 text-white" style="color: #f8fafc !important;"><?php echo $mac['mname']; ?></span>
                                                             </div>
                                                        <?php } ?>
                                                    </div>
                                                </div>
                                                <div>
                                                    <button onclick="loadPlanModal(<?php echo $p['plan_id']; ?>)" class="btn btn-warning btn-xs p-1 text-white" data-toggle="modal" data-target=".plan-modal-lg"><i class="i-Pen-2"></i></button>
                                                    <button onclick="deletePlan(<?php echo $p['plan_id']; ?>)" class="btn btn-danger btn-xs p-1"><i class="i-Close-Window"></i></button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php 
                                    $idx++;
                                } ?>
                            </div>
                        </div>
                    </div>
                <?php } ?>
            </div>
        </div>
    </div>
</div>

<div class="row mt-5">
    <div class="col-md-12">
        <div class="card bg-slate-800 text-white shadow-lg mb-4" style="background-color: #333333 !important; border: 1px solid #444444 !important; border-radius: 8px !important;">
            <div class="card-header" style="background-color: #222222 !important; border-bottom: 1px solid #444444 !important; border-radius: 8px 8px 0 0 !important; padding: 15px 20px;">
                <h4 class="card-title mb-0 text-white font-weight-bold"><i class="i-Line-Chart mr-2 text-info"></i>Active Programs & Est. Completion Summary</h4>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-dark table-striped mb-0 text-white" style="background-color: #333333 !important; font-size: 11px !important;">
                        <thead>
                            <tr style="background-color: <?php echo $this->Company->table_bg_color(); ?> !important; color: <?php echo $this->Company->table_ft_color(); ?> !important;">
                                <th class="border-0 px-4 py-3">Plan Code</th>
                                <th class="border-0 px-4 py-3">Product / Spec</th>
                                <th class="border-0 px-4 py-3">Grade</th>
                                <th class="border-0 px-4 py-3 text-center">Dia</th>
                                <th class="border-0 px-4 py-3 text-center">Spool/Coil</th>
                                <th class="border-0 px-4 py-3 text-center">UTS</th>
                                <th class="border-0 px-4 py-3 text-center">B.L</th>
                                <th class="border-0 px-4 py-3 text-center">Speed</th>
                                <th class="border-0 px-4 py-3 text-right">Target Qty (Kgs)</th>
                                <th class="border-0 px-4 py-3 text-right">Produced Qty (Kgs)</th>
                                <th class="border-0 px-4 py-3 text-right">Remaining Qty (Kgs)</th>
                                <th class="border-0 px-4 py-3">Running on Machines</th>
                                <th class="border-0 px-4 py-3 text-right">Est. Completion</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $tot_target1 = 0;
                            $tot_produced1 = 0;
                            $tot_remaining1 = 0;
                            $tot_hours1 = 0;
                            
                            if (empty($plans)) {
                                echo '<tr><td colspan="13" class="text-center text-muted py-4">No active plans on the board.</td></tr>';
                            } else {
                                foreach($plans as $p) {
                                    $remaining = floatval($p['target_qty']) - floatval($p['produced_qty']);
                                    if ($remaining < 0) $remaining = 0;
                                    
                                    $tot_target1 += floatval($p['target_qty']);
                                    $tot_produced1 += floatval($p['produced_qty']);
                                    $tot_remaining1 += $remaining;
                                    
                                    // Identify machines
                                    $m_ids = array_filter(explode(',', $p['mc_id']));
                                    $num_mcs = count($m_ids);
                                    
                                    $names_arr = array();
                                    foreach($m_ids as $mid) {
                                        foreach($machines as $mac) {
                                            if ($mac['mc_id'] == $mid) $names_arr[] = $mac['mname'];
                                        }
                                    }
                                    $machines_str = !empty($names_arr) ? implode(', ', $names_arr) : 'Unassigned';
                                    
                                    // Speed and duration
                                    $speed = floatval($p['target_speed']);
                                    if ($speed <= 0) $speed = 20.00;
                                    
                                    $num_mcs_factor = $num_mcs > 0 ? $num_mcs : 1;
                                    $combined_speed = $speed * $num_mcs_factor;
                                    
                                    $hours_needed = $combined_speed > 0 ? $remaining / $combined_speed : 0;
                                    $days_needed = $hours_needed / 24;
                                    
                                    if ($num_mcs > 0) {
                                        $tot_hours1 += $hours_needed;
                                        $duration_str = sprintf("%.1f Hrs (%.2f Days)", $hours_needed, $days_needed);
                                    } else {
                                        $duration_str = '-';
                                    }
                            ?>
                                <tr style="border-bottom: 1px solid #334155 !important;">
                                    <td class="px-4 py-3 font-weight-bold" style="color: #60a5fa !important;"><?php echo $p['plan_code'] ? $p['plan_code'] : 'P'.$p['plan_id']; ?></td>
                                    <td class="px-4 py-3 font-weight-bold"><?php echo $p['in_name']; ?> &rarr; <?php echo $p['out_name']; ?></td>
                                    <td class="px-4 py-3"><?php echo $p['gname']; ?></td>
                                    <td class="px-4 py-3 text-center"><?php echo !empty($p['dia']) ? $p['dia'] : '-'; ?></td>
                                    <td class="px-4 py-3 text-center"><?php echo !empty($p['spool_coil']) ? $p['spool_coil'] : '-'; ?></td>
                                    <td class="px-4 py-3 text-center"><?php echo !empty($p['uts_req']) ? $p['uts_req'] : '-'; ?></td>
                                    <td class="px-4 py-3 text-center"><?php echo !empty($p['breaking_load_req']) ? $p['breaking_load_req'] : '-'; ?></td>
                                    <td class="px-4 py-3 text-center"><?php echo !empty($p['target_speed']) ? $p['target_speed'] : '-'; ?></td>
                                    <td class="px-4 py-3 text-right font-weight-bold"><?php echo number_format($p['target_qty'], 2); ?></td>
                                    <td class="px-4 py-3 text-right" style="color: #4dfa73 !important;"><?php echo number_format($p['produced_qty'], 2); ?></td>
                                    <td class="px-4 py-3 text-right font-weight-bold" style="color: #ff6b6b !important;"><?php echo number_format($remaining, 2); ?></td>
                                    <td class="px-4 py-3">
                                        <span class="badge font-weight-bold text-11 px-2 py-1" style="background-color: <?php echo $num_mcs > 0 ? '#3b0764 !important; color: #e9d5ff !important; border: 1px solid #d8b4fe !important;' : '#334155 !important; color: #cbd5e1 !important;'; ?>">
                                            <?php echo $machines_str; ?>
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-right font-weight-bold" style="color: #e2e8f0 !important;"><?php echo $duration_str; ?></td>
                                </tr>
                            <?php 
                                }
                            } 
                            ?>
                        </tbody>
                        <?php if (!empty($plans)) { ?>
                            <tfoot>
                                <tr style="background-color: #0f172a !important; font-weight: bold; border-top: 2px solid #475569 !important;">
                                    <td colspan="8" class="px-4 py-3 text-white">TOTALS:</td>
                                    <td class="px-4 py-3 text-right" style="color: #ffffff !important;"><?php echo number_format($tot_target1, 2); ?></td>
                                    <td class="px-4 py-3 text-right" style="color: #4dfa73 !important;"><?php echo number_format($tot_produced1, 2); ?></td>
                                    <td class="px-4 py-3 text-right" style="color: #ff6b6b !important;"><?php echo number_format($tot_remaining1, 2); ?></td>
                                    <td class="px-4 py-3"></td>
                                    <td class="px-4 py-3 text-right" style="color: #e2e8f0 !important;">
                                        <?php echo sprintf("%.1f Hrs (%.2f Days)", $tot_hours1, $tot_hours1 / 24); ?>
                                    </td>
                                </tr>
                            </tfoot>
                        <?php } ?>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <div class="col-md-12">
        <div class="card bg-slate-800 text-white shadow-lg mb-4" style="background-color: #333333 !important; border: 1px solid #444444 !important; border-radius: 8px !important;">
            <div class="card-header" style="background-color: #222222 !important; border-bottom: 1px solid #444444 !important; border-radius: 8px 8px 0 0 !important; padding: 15px 20px;">
                <h4 class="card-title mb-0 text-white font-weight-bold"><i class="i-Line-Chart mr-2 text-info"></i>Active Combined Summary (Finish Size & Grade-wise)</h4>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-dark table-striped mb-0 text-white" style="background-color: #333333 !important; font-size: 11px !important;">
                        <thead>
                            <tr style="background-color: <?php echo $this->Company->table_bg_color(); ?> !important; color: <?php echo $this->Company->table_ft_color(); ?> !important;">
                                <th class="border-0 px-4 py-3">Output Size & Grade</th>
                                <th class="border-0 px-4 py-3 text-right">Total Combined Order Qty (Kgs)</th>
                                <th class="border-0 px-4 py-3 text-right">Total Produced Qty (Kgs)</th>
                                <th class="border-0 px-4 py-3 text-right">Total Remaining Qty (Kgs)</th>
                                <th class="border-0 px-4 py-3">Running on Machines</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $grouped_finish = array();
                            foreach ($plans as $p) {
                                $sz = !empty($p['size']) ? $p['size'] : '0.00';
                                $gr = !empty($p['gname']) ? $p['gname'] : 'N/A';
                                $grp_key = $sz . ' MM ' . $gr;
                                
                                if (!isset($grouped_finish[$grp_key])) {
                                    $grouped_finish[$grp_key] = array(
                                        'sz_gr' => $grp_key,
                                        'target_qty' => 0,
                                        'produced_qty' => 0,
                                        'speed_sum' => 0,
                                        'm_ids' => array()
                                    );
                                }
                                $grouped_finish[$grp_key]['target_qty'] += floatval($p['target_qty']);
                                $grouped_finish[$grp_key]['produced_qty'] += floatval($p['produced_qty']);
                                
                                // Accumulate machine IDs
                                $m_ids = array_filter(explode(',', $p['mc_id']));
                                foreach($m_ids as $mid) {
                                    $grouped_finish[$grp_key]['m_ids'][] = $mid;
                                }
                                
                                // Accumulate speed
                                $num_mcs = count($m_ids);
                                $speed = floatval($p['target_speed']);
                                if ($speed <= 0) $speed = 20.00;
                                $grouped_finish[$grp_key]['speed_sum'] += ($speed * $num_mcs);
                            }
                            
                            $tot_target_f = 0;
                            $tot_produced_f = 0;
                            $tot_remaining_f = 0;
                            
                            if (empty($grouped_finish)) {
                                echo '<tr><td colspan="5" class="text-center text-muted py-4">No data available.</td></tr>';
                            } else {
                                foreach ($grouped_finish as $f_key => $data) {
                                    $rem_f = $data['target_qty'] - $data['produced_qty'];
                                    if ($rem_f < 0) $rem_f = 0;
                                    
                                    $tot_target_f += $data['target_qty'];
                                    $tot_produced_f += $data['produced_qty'];
                                    $tot_remaining_f += $rem_f;
                                    
                                    // Unique machines running for this size/grade
                                    $unique_m_ids = array_unique($data['m_ids']);
                                    $names_arr = array();
                                    foreach ($unique_m_ids as $mid) {
                                        foreach($machines as $mac) {
                                            if ($mac['mc_id'] == $mid) $names_arr[] = $mac['mname'];
                                        }
                                    }
                                    $machines_str = !empty($names_arr) ? implode(', ', $names_arr) : 'Unassigned';
                                    $num_mcs = count($unique_m_ids);
                            ?>
                                <tr style="border-bottom: 1px solid #444444 !important;">
                                    <td class="px-4 py-3 font-weight-bold" style="color: #ffffff !important;"><?php echo $data['sz_gr']; ?></td>
                                    <td class="px-4 py-3 text-right font-weight-bold"><?php echo number_format($data['target_qty'], 2); ?></td>
                                    <td class="px-4 py-3 text-right" style="color: #4dfa73 !important;"><?php echo number_format($data['produced_qty'], 2); ?></td>
                                    <td class="px-4 py-3 text-right font-weight-bold" style="color: #ff6b6b !important;"><?php echo number_format($rem_f, 2); ?></td>
                                    <td class="px-4 py-3">
                                        <span class="badge font-weight-bold text-11 px-2 py-1" style="background-color: <?php echo $num_mcs > 0 ? '#3b0764 !important; color: #e9d5ff !important; border: 1px solid #d8b4fe !important;' : '#444444 !important; color: #cbd5e1 !important;'; ?>">
                                            <?php echo $machines_str; ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php
                                }
                            }
                            ?>
                        </tbody>
                        <?php if (!empty($grouped_finish)) { ?>
                            <tfoot>
                                <tr style="background-color: #0f172a !important; font-weight: bold; border-top: 2px solid #475569 !important;">
                                    <td class="px-4 py-3 text-white">TOTALS:</td>
                                    <td class="px-4 py-3 text-right" style="color: #ffffff !important;"><?php echo number_format($tot_target_f, 2); ?></td>
                                    <td class="px-4 py-3 text-right" style="color: #4dfa73 !important;"><?php echo number_format($tot_produced_f, 2); ?></td>
                                    <td class="px-4 py-3 text-right" style="color: #ff6b6b !important;"><?php echo number_format($tot_remaining_f, 2); ?></td>
                                    <td class="px-4 py-3"></td>
                                </tr>
                            </tfoot>
                        <?php } ?>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// Group plans by in_product_id for Table 2 (MRP)
$grouped_rm = array();
foreach ($plans as $p) {
    $in_id = $p['in_product_id'];
    $out_id = $p['out_product_id'];
    
    if (!isset($grouped_rm[$in_id])) {
        $grouped_rm[$in_id] = array(
            'in_name' => $p['in_name'],
            'total_plan_qty' => 0,
            'out_name' => $p['out_name'],
            'out_product_id' => $out_id,
            'daily_speed_sum' => 0
        );
    }
    $grouped_rm[$in_id]['total_plan_qty'] += floatval($p['target_qty']);
    
    // Add consumption speed: target_speed * num_machines * 24 Kgs/day
    $m_ids = array_filter(explode(',', $p['mc_id']));
    $num_mcs = count($m_ids);
    $speed = floatval($p['target_speed']);
    if ($speed <= 0) $speed = 20.00;
    
    $grouped_rm[$in_id]['daily_speed_sum'] += ($speed * $num_mcs * 24);
}
?>
<div class="row mt-4">
    <div class="col-md-12">
        <div class="card bg-slate-800 text-white shadow-lg mb-4" style="background-color: #333333 !important; border: 1px solid #444444 !important; border-radius: 8px !important;">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap" style="background-color: #222222 !important; border-bottom: 1px solid #444444 !important; border-radius: 8px 8px 0 0 !important; padding: 15px 20px;">
                <h4 class="card-title mb-0 text-white font-weight-bold"><i class="i-Bar-Chart mr-2 text-info"></i>Material Requirement Planning (MRP) & Stock Lifespan Analysis</h4>
                
                <!-- Stock filter radio buttons -->
                <div class="d-flex align-items-center text-white text-12 font-weight-bold mt-2 mt-sm-0" style="gap: 20px;">
                    <span class="text-muted mr-3">Calculate Stock:</span>
                    <div class="btn-group mrp-toggle-group shadow-sm" style="border: 1px solid #475569; border-radius: 6px; overflow: hidden; background-color: #0f172a;">
                        <button type="button" class="btn mrp-toggle-btn active" data-value="both" style="background-color: #0284c7; color: #ffffff; border: none; font-size: 11px; font-weight: bold; padding: 6px 15px; cursor: pointer; transition: all 0.2s;">Both (RM + WIP)</button>
                        <button type="button" class="btn mrp-toggle-btn" data-value="rm" style="background-color: #1e293b; color: #cbd5e1; border: none; font-size: 11px; font-weight: bold; padding: 6px 15px; cursor: pointer; transition: all 0.2s;">RM Only</button>
                        <button type="button" class="btn mrp-toggle-btn" data-value="wip" style="background-color: #1e293b; color: #cbd5e1; border: none; font-size: 11px; font-weight: bold; padding: 6px 15px; cursor: pointer; transition: all 0.2s;">WIP Only</button>
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-dark table-striped mb-0 text-white" style="background-color: #333333 !important; font-size: 11px !important;">
                        <thead>
                            <tr style="background-color: <?php echo $this->Company->table_bg_color(); ?> !important; color: <?php echo $this->Company->table_ft_color(); ?> !important;">
                                <th class="border-0 px-4 py-3">RM Input Product</th>
                                <th class="border-0 px-4 py-3 text-right">Plan Qty Required (Kgs)</th>
                                <th class="border-0 px-4 py-3 text-right">Current RM Stock (Kgs)</th>
                                <th class="border-0 px-4 py-3 text-right">Current WIP Stock (Kgs)</th>
                                <th class="border-0 px-4 py-3 text-right">Total Available</th>
                                <th class="border-0 px-4 py-3">Output Product (FG)</th>
                                <th class="border-0 px-4 py-3 text-right">FG Stock (Kgs)</th>
                                <th class="border-0 px-4 py-3 text-right">Net Plan Qty (FG Adj.)</th>
                                <th class="border-0 px-4 py-3 text-right">RM Deficit / Surplus</th>
                                <th class="border-0 px-4 py-3 text-right">RM Lifespan</th>
                                <th class="border-0 px-4 py-3 text-right">Purchase Qty (Kgs)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $tot_req_m = 0;
                            $tot_rm_m = 0;
                            $tot_wip_m = 0;
                            $tot_avail_m = 0;
                            $tot_fg_m = 0;
                            $tot_net_m = 0;
                            $tot_deficit_m = 0;
                            $tot_purchase_m = 0;
                            
                            if (empty($grouped_rm)) {
                                echo '<tr><td colspan="11" class="text-center text-muted py-4">No material planning data available.</td></tr>';
                            } else {
                                foreach ($grouped_rm as $in_id => $data) {
                                    // 1. Fetch RM stock from product_stock table
                                    $rm_q = $this->db->select_sum('recive_stock_level', 'qty')
                                                     ->get_where('product_stock', array('product_id' => $in_id))
                                                     ->row_array();
                                    $rm_stock = isset($rm_q['qty']) ? floatval($rm_q['qty']) : 0;
                                    
                                    // 2. Fetch WIP stock from stock table where stock_dept = 'WIP'
                                    $wip_q = $this->db->select_sum('weight', 'qty')
                                                      ->get_where('stock', array('product_id' => $in_id, 'stock_dept' => 'WIP'))
                                                      ->row_array();
                                    $wip_stock = isset($wip_q['qty']) ? floatval($wip_q['qty']) : 0;
                                    
                                    $total_available_rm = $rm_stock + $wip_stock;
                                    
                                    // 3. Fetch FG stock from stock table where product_id = out_product_id AND stock_dept = 'FG'
                                    $fg_q = $this->db->select_sum('weight', 'qty')
                                                     ->get_where('stock', array('product_id' => $data['out_product_id'], 'stock_dept' => 'FG'))
                                                     ->row_array();
                                    $fg_stock = isset($fg_q['qty']) ? floatval($fg_q['qty']) : 0;
                                    
                                    // Calculations
                                    $net_plan_qty = $data['total_plan_qty'] - $fg_stock;
                                    if ($net_plan_qty < 0) $net_plan_qty = 0;
                                    
                                    $rm_deficit = $net_plan_qty - $total_available_rm;
                                    if ($rm_deficit < 0) $rm_deficit = 0;
                                    
                                    $tot_req_m += $data['total_plan_qty'];
                                    $tot_rm_m += $rm_stock;
                                    $tot_wip_m += $wip_stock;
                                    $tot_avail_m += $total_available_rm;
                                    $tot_fg_m += $fg_stock;
                                    $tot_net_m += $net_plan_qty;
                                    $tot_deficit_m += $rm_deficit;
                                    $tot_purchase_m += $rm_deficit;
                                    
                                    // Daily consumption rate (Kgs/day)
                                    $daily_consumption = $data['daily_speed_sum'];
                                    
                                    if ($daily_consumption > 0) {
                                        $lifespan_days = $total_available_rm / $daily_consumption;
                                        $lifespan_str = sprintf("%.1f Days", $lifespan_days);
                                    } else {
                                        $lifespan_str = "N/A (No Machines)";
                                    }
                            ?>
                                <tr class="mrp-row" style="border-bottom: 1px solid #334155 !important;"
                                    data-total-plan="<?php echo $data['total_plan_qty']; ?>"
                                    data-rm-stock="<?php echo $rm_stock; ?>"
                                    data-wip-stock="<?php echo $wip_stock; ?>"
                                    data-fg-stock="<?php echo $fg_stock; ?>"
                                    data-net-plan-qty="<?php echo $net_plan_qty; ?>"
                                    data-daily-consumption="<?php echo $daily_consumption; ?>">
                                    <td class="px-4 py-3 font-weight-bold" style="color: #cbd5e1 !important;"><?php echo $data['in_name']; ?></td>
                                    <td class="px-4 py-3 text-right font-weight-bold"><?php echo number_format($data['total_plan_qty'], 2); ?></td>
                                    <td class="px-4 py-3 text-right font-weight-bold" style="color: #ffffff !important;"><?php echo number_format($rm_stock, 2); ?></td>
                                    <td class="px-4 py-3 text-right text-warning font-weight-bold"><?php echo number_format($wip_stock, 2); ?></td>
                                    <td class="px-4 py-3 text-right font-weight-bold cell-available" style="color: #f1f5f9 !important;"><?php echo number_format($total_available_rm, 2); ?></td>
                                    <td class="px-4 py-3 font-weight-bold" style="color: #94a3b8 !important;"><?php echo $data['out_name']; ?></td>
                                    <td class="px-4 py-3 text-right text-success font-weight-bold"><?php echo number_format($fg_stock, 2); ?></td>
                                    <td class="px-4 py-3 text-right font-weight-bold" style="color: #a855f7 !important;"><?php echo number_format($net_plan_qty, 2); ?></td>
                                    <td class="px-4 py-3 text-right font-weight-bold cell-deficit" style="color: <?php echo $rm_deficit > 0 ? '#ff6b6b' : '#4dfa73'; ?> !important;">
                                        <?php echo $rm_deficit > 0 ? number_format($rm_deficit, 2) : 'Surplus'; ?>
                                    </td>
                                    <td class="px-4 py-3 text-right font-weight-bold cell-lifespan" style="color: #fed7aa !important;"><?php echo $lifespan_str; ?></td>
                                    <td class="px-4 py-3 text-right font-weight-bold cell-purchase" style="color: #ff6b6b !important;">
                                        <?php echo number_format($rm_deficit, 2); ?>
                                    </td>
                                </tr>
                            <?php 
                                }
                            } 
                            ?>
                        </tbody>
                        <?php if (!empty($grouped_rm)) { ?>
                            <tfoot>
                                <tr style="background-color: #0f172a !important; font-weight: bold; border-top: 2px solid #475569 !important;">
                                    <td class="px-4 py-3 text-white">TOTALS:</td>
                                    <td class="px-4 py-3 text-right" style="color: #ffffff !important;"><?php echo number_format($tot_req_m, 2); ?></td>
                                    <td class="px-4 py-3 text-right text-white"><?php echo number_format($tot_rm_m, 2); ?></td>
                                    <td class="px-4 py-3 text-right text-warning"><?php echo number_format($tot_wip_m, 2); ?></td>
                                    <td class="px-4 py-3 text-right" id="mrp-total-available" style="color: #f1f5f9 !important;"><?php echo number_format($tot_avail_m, 2); ?></td>
                                    <td class="px-4 py-3"></td>
                                    <td class="px-4 py-3 text-right text-success"><?php echo number_format($tot_fg_m, 2); ?></td>
                                    <td class="px-4 py-3 text-right" style="color: #a855f7 !important;"><?php echo number_format($tot_net_m, 2); ?></td>
                                    <td class="px-4 py-3 text-right" id="mrp-total-deficit" style="color: #ff6b6b !important;"><?php echo number_format($tot_deficit_m, 2); ?></td>
                                    <td class="px-4 py-3"></td>
                                    <td class="px-4 py-3 text-right" id="mrp-total-purchase" style="color: #ff6b6b !important;"><?php echo number_format($tot_purchase_m, 2); ?></td>
                                </tr>
                            </tfoot>
                        <?php } ?>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row mt-4 mb-5">
    <div class="col-md-12">
        <div class="card bg-slate-800 text-white shadow-lg mb-4" style="background-color: #333333 !important; border: 1px solid #444444 !important; border-radius: 8px !important;">
            <div class="card-header" style="background-color: #222222 !important; border-bottom: 1px solid #444444 !important; border-radius: 8px 8px 0 0 !important; padding: 15px 20px;">
                <h4 class="card-title mb-0 text-white font-weight-bold"><i class="i-Folder-Archive mr-2 text-info"></i>All Production Plans (Filterable History & Status Tracker)</h4>
            </div>
            <div class="card-body p-3">
                <!-- Filters row -->
                <div class="row mb-4">
                    <div class="col-md-2 col-sm-6 mb-2">
                        <label class="text-11 text-muted font-weight-bold">From Date</label>
                        <input type="date" id="filter_from" class="form-control text-white bg-dark border-secondary text-12">
                    </div>
                    <div class="col-md-2 col-sm-6 mb-2">
                        <label class="text-11 text-muted font-weight-bold">To Date</label>
                        <input type="date" id="filter_to" class="form-control text-white bg-dark border-secondary text-12">
                    </div>
                    <div class="col-md-2 col-sm-6 mb-2">
                        <label class="text-11 text-muted font-weight-bold">Input Specification</label>
                        <select id="filter_in" class="form-control text-white bg-dark border-secondary text-12">
                            <option value="">All Inputs</option>
                            <?php 
                            $unique_ins = array_unique(array_column($all_plans, 'in_name'));
                            asort($unique_ins);
                            foreach ($all_plans as $ap) {
                                $unique_in_map[$ap['in_product_id']] = $ap['in_name'];
                            }
                            asort($unique_in_map);
                            foreach($unique_in_map as $in_id => $in_name) {
                                echo '<option value="'.$in_id.'">'.$in_name.'</option>';
                            }
                            ?>
                        </select>
                    </div>
                    <div class="col-md-2 col-sm-6 mb-2">
                        <label class="text-11 text-muted font-weight-bold">Output Specification</label>
                        <select id="filter_out" class="form-control text-white bg-dark border-secondary text-12">
                            <option value="">All Outputs</option>
                            <?php 
                            foreach ($all_plans as $ap) {
                                $unique_out_map[$ap['out_product_id']] = $ap['out_name'];
                            }
                            if(!empty($unique_out_map)){
                                asort($unique_out_map);
                                foreach($unique_out_map as $out_id => $out_name) {
                                    echo '<option value="'.$out_id.'">'.$out_name.'</option>';
                                }
                            }
                            ?>
                        </select>
                    </div>
                    <div class="col-md-2 col-sm-6 mb-2">
                        <label class="text-11 text-muted font-weight-bold">Grade</label>
                        <select id="filter_grade" class="form-control text-white bg-dark border-secondary text-12">
                            <option value="">All Grades</option>
                            <?php 
                            foreach ($all_plans as $ap) {
                                $unique_grade_map[$ap['grade_id']] = $ap['gname'];
                            }
                            if(!empty($unique_grade_map)){
                                asort($unique_grade_map);
                                foreach($unique_grade_map as $g_id => $g_name) {
                                    if(!empty($g_name)) echo '<option value="'.$g_id.'">'.$g_name.'</option>';
                                }
                            }
                            ?>
                        </select>
                    </div>
                    <div class="col-md-2 col-sm-6 mb-2">
                        <label class="text-11 text-muted font-weight-bold">Status</label>
                        <select id="filter_status" class="form-control text-white bg-dark border-secondary text-12">
                            <option value="">All Statuses</option>
                            <option value="Planned">Planned</option>
                            <option value="Running">Running</option>
                            <option value="Completed">Completed</option>
                            <option value="Cancelled">Cancelled</option>
                        </select>
                    </div>
                </div>
                
                <div class="table-responsive">
                    <table class="table table-dark table-striped mb-0 text-white" style="background-color: #333333 !important; font-size: 11px !important;">
                        <thead>
                            <tr style="background-color: <?php echo $this->Company->table_bg_color(); ?> !important; color: <?php echo $this->Company->table_ft_color(); ?> !important;">
                                <th class="border-0 px-4 py-3">Plan Code</th>
                                <th class="border-0 px-4 py-3">Save Date</th>
                                <th class="border-0 px-4 py-3">Inlet Specification &rarr; Outlet Specification</th>
                                <th class="border-0 px-4 py-3">Grade</th>
                                <th class="border-0 px-4 py-3 text-right">Target Qty (Kgs)</th>
                                <th class="border-0 px-4 py-3 text-right">Produced Qty (Kgs)</th>
                                <th class="border-0 px-4 py-3 text-right">Remaining Qty (Kgs)</th>
                                <th class="border-0 px-4 py-3 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody id="history-table-body">
                            <?php 
                            $tot_target3 = 0;
                            $tot_produced3 = 0;
                            $tot_remaining3 = 0;
                            
                            if (empty($all_plans)) {
                                echo '<tr><td colspan="8" class="text-center text-muted py-4">No plans found in database.</td></tr>';
                            } else {
                                foreach($all_plans as $ap) {
                                    $rem3 = floatval($ap['target_qty']) - floatval($ap['produced_qty']);
                                    if ($rem3 < 0) $rem3 = 0;
                                    
                                    $tot_target3 += floatval($ap['target_qty']);
                                    $tot_produced3 += floatval($ap['produced_qty']);
                                    $tot_remaining3 += $rem3;
                                    
                                    $status_badge_style = "";
                                    if ($ap['status'] === 'Completed') {
                                        $status_badge_style = "background-color: #dcfce7 !important; color: #15803d !important; border: 1px solid #15803d !important;";
                                    } elseif ($ap['status'] === 'Cancelled') {
                                        $status_badge_style = "background-color: #fee2e2 !important; color: #b91c1c !important; border: 1px solid #b91c1c !important;";
                                    } elseif ($ap['status'] === 'Running') {
                                        $status_badge_style = "background-color: #dbeafe !important; color: #1d4ed8 !important; border: 1px solid #1d4ed8 !important;";
                                    } else {
                                        $status_badge_style = "background-color: #fef9c3 !important; color: #a16207 !important; border: 1px solid #ca8a04 !important;";
                                    }
                            ?>
                                <tr class="history-row" style="border-bottom: 1px solid #334155 !important;"
                                    data-save-date="<?php echo date('Y-m-d', strtotime($ap['save_date'])); ?>"
                                    data-in-id="<?php echo $ap['in_product_id']; ?>"
                                    data-out-id="<?php echo $ap['out_product_id']; ?>"
                                    data-grade-id="<?php echo $ap['grade_id']; ?>"
                                    data-status="<?php echo $ap['status']; ?>"
                                    data-target="<?php echo $ap['target_qty']; ?>"
                                    data-produced="<?php echo $ap['produced_qty']; ?>"
                                    data-remaining="<?php echo $rem3; ?>">
                                    <td class="px-4 py-3 font-weight-bold" style="color: #60a5fa !important;"><?php echo $ap['plan_code'] ? $ap['plan_code'] : 'P'.$ap['plan_id']; ?></td>
                                    <td class="px-4 py-3"><?php echo date('d-m-Y', strtotime($ap['save_date'])); ?></td>
                                    <td class="px-4 py-3 font-weight-bold"><?php echo $ap['in_name']; ?> &rarr; <?php echo $ap['out_name']; ?></td>
                                    <td class="px-4 py-3"><?php echo $ap['gname']; ?></td>
                                    <td class="px-4 py-3 text-right font-weight-bold"><?php echo number_format($ap['target_qty'], 2); ?></td>
                                    <td class="px-4 py-3 text-right" style="color: #4dfa73 !important;"><?php echo number_format($ap['produced_qty'], 2); ?></td>
                                    <td class="px-4 py-3 text-right font-weight-bold" style="color: #ff6b6b !important;"><?php echo number_format($rem3, 2); ?></td>
                                    <td class="px-4 py-3 text-center">
                                        <span class="badge font-weight-bold text-11 px-2 py-1" style="<?php echo $status_badge_style; ?>">
                                            <?php echo $ap['status']; ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php 
                                }
                            } 
                            ?>
                        </tbody>
                        <?php if (!empty($all_plans)) { ?>
                            <tfoot>
                                <tr style="background-color: #0f172a !important; font-weight: bold; border-top: 2px solid #475569 !important;">
                                    <td colspan="4" class="px-4 py-3 text-white">TOTALS:</td>
                                    <td class="px-4 py-3 text-right" id="hist-total-target" style="color: #ffffff !important;"><?php echo number_format($tot_target3, 2); ?></td>
                                    <td class="px-4 py-3 text-right" id="hist-total-produced" style="color: #4dfa73 !important;"><?php echo number_format($tot_produced3, 2); ?></td>
                                    <td class="px-4 py-3 text-right" id="hist-total-remaining" style="color: #ff6b6b !important;"><?php echo number_format($tot_remaining3, 2); ?></td>
                                    <td class="px-4 py-3"></td>
                                </tr>
                            </tfoot>
                        <?php } ?>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Plan Form Modal -->
<div class="modal fade plan-modal-lg" role="dialog" aria-labelledby="myLargeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content" style="background-color: #1e1e1e !important; color: #cbd5e1 !important; border: 1px solid #444444 !important;">
            <div class="modal-header text-white" style="background-color: #121212 !important; border-bottom: 1px solid #444444 !important;">
                <h5 class="modal-title font-weight-bold" id="exampleModalLabel" style="color: #ffffff !important;"><i class="i-Add mr-2 text-success"></i>Manage Production Plan</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color: #ffffff !important; opacity: 1;">
                    <span aria-hidden="true" style="color: #ffffff !important;">&times;</span>
                </button>
            </div>
            <div id="modelDis" style="background-color: #1e1e1e !important;">
                <!-- Loaded via AJAX -->
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        // Initialize jQuery UI Sortable
        $(".machine-column, #unassigned-pool").sortable({
            connectWith: ".machine-column, #unassigned-pool",
            placeholder: "ui-state-highlight",
            cursor: "grabbing",
            stop: function(event, ui) {
                saveAllColumnOrders();
            }
        }).disableSelection();

        // Attach listeners for Table 2 MRP toggle buttons
        $('.mrp-toggle-btn').click(function() {
            $('.mrp-toggle-btn').removeClass('active').css({
                'background-color': '#1e293b',
                'color': '#cbd5e1'
            });
            $(this).addClass('active').css({
                'background-color': '#0284c7',
                'color': '#ffffff'
            });
            updateMRPTable();
        });
        
        // Initial Table 2 calculation
        updateMRPTable();

        // Attach listeners for Table 3 filters
        $('#filter_from, #filter_to, #filter_in, #filter_out, #filter_grade, #filter_status').on('change keyup', function() {
            filterTable3();
        });
        
        // Initial Table 3 filter/calc
        filterTable3();
    });

    var currentMrpMode = 'both'; // Global variable to hold active mode

    function updateMRPTable() {
        var mode = $('.mrp-toggle-btn.active').attr('data-value') || 'both';
        
        var totalPlan = 0;
        var totalRm = 0;
        var totalWip = 0;
        var totalAvail = 0;
        var totalFg = 0;
        var totalNet = 0;
        var totalDeficit = 0;
        var totalPurchase = 0;
        
        $('.mrp-row').each(function() {
            var row = $(this);
            var planQty = parseFloat(row.attr('data-total-plan')) || 0;
            var rm = parseFloat(row.attr('data-rm-stock')) || 0;
            var wip = parseFloat(row.attr('data-wip-stock')) || 0;
            var fg = parseFloat(row.attr('data-fg-stock')) || 0;
            var net = parseFloat(row.attr('data-net-plan-qty')) || 0;
            var daily = parseFloat(row.attr('data-daily-consumption')) || 0;
            
            var avail = 0;
            if (mode === 'both') {
                avail = rm + wip;
            } else if (mode === 'rm') {
                avail = rm;
            } else if (mode === 'wip') {
                avail = wip;
            }
            
            var deficit = net - avail;
            if (deficit < 0) deficit = 0;
            
            var purchase = deficit;
            
            var lifespan_str = "";
            if (daily > 0) {
                var days = avail / daily;
                lifespan_str = days.toFixed(1) + " Days";
            } else {
                lifespan_str = "N/A (No Machines)";
            }
            
            row.find('.cell-available').text(avail.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}));
            row.find('.cell-deficit').text(deficit > 0 ? deficit.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}) : 'Surplus');
            row.find('.cell-deficit').css('color', deficit > 0 ? '#ff6b6b' : '#4dfa73');
            row.find('.cell-lifespan').text(lifespan_str);
            row.find('.cell-purchase').text(purchase.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}));
            row.find('.cell-purchase').css('color', '#ff6b6b');
            
            totalPlan += planQty;
            totalRm += rm;
            totalWip += wip;
            totalAvail += avail;
            totalFg += fg;
            totalNet += net;
            totalDeficit += deficit;
            totalPurchase += purchase;
        });
        
        // Update footer totals
        $('#mrp-total-available').text(totalAvail.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}));
        $('#mrp-total-deficit').text(totalDeficit.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})).css('color', totalDeficit > 0 ? '#ff6b6b' : '#4dfa73');
        $('#mrp-total-purchase').text(totalPurchase.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})).css('color', '#ff6b6b');
    }

    function filterTable3() {
        var from = $('#filter_from').val();
        var to = $('#filter_to').val();
        var inProd = $('#filter_in').val();
        var outProd = $('#filter_out').val();
        var grade = $('#filter_grade').val();
        var status = $('#filter_status').val();
        
        var totalTarget = 0;
        var totalProduced = 0;
        var totalRemaining = 0;
        
        $('.history-row').each(function() {
            var row = $(this);
            var rowDate = row.attr('data-save-date'); // Y-m-d
            var rowIn = row.attr('data-in-id');
            var rowOut = row.attr('data-out-id');
            var rowGrade = row.attr('data-grade-id');
            var rowStatus = row.attr('data-status');
            
            var match = true;
            
            if (from && rowDate < from) match = false;
            if (to && rowDate > to) match = false;
            if (inProd && rowIn !== inProd) match = false;
            if (outProd && rowOut !== outProd) match = false;
            if (grade && rowGrade !== grade) match = false;
            if (status && rowStatus !== status) match = false;
            
            if (match) {
                row.show();
                totalTarget += parseFloat(row.attr('data-target')) || 0;
                totalProduced += parseFloat(row.attr('data-produced')) || 0;
                totalRemaining += parseFloat(row.attr('data-remaining')) || 0;
            } else {
                row.hide();
            }
        });
        
        // Update totals
        $('#hist-total-target').text(totalTarget.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}));
        $('#hist-total-produced').text(totalProduced.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}));
        $('#hist-total-remaining').text(totalRemaining.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}));
    }

    function saveAllColumnOrders() {
        var data = {};
        
        // 1. Collect Unassigned Pool order
        var unassigned = [];
        $('#unassigned-pool .plan-card').each(function() {
            var plan_id = $(this).attr('data-plan-id');
            if (plan_id) unassigned.push(plan_id);
        });
        data['unassigned'] = unassigned;
        
        // 2. Collect Machine columns orders
        $('.machine-column').each(function() {
            var mc_id = $(this).attr('data-mc-id');
            var plans = [];
            $(this).find('.plan-card').each(function() {
                var plan_id = $(this).attr('data-plan-id');
                if (plan_id) plans.push(plan_id);
            });
            data['mc_' + mc_id] = plans;
        });

        jQuery.post("<?php echo base_url().'index.php/Production/plan_bulk_reorder';?>", 
        {
            orders: JSON.stringify(data)
        }, 
        function(response) {
            if (response === "Success") {
                location.reload();
            } else {
                alert(response);
            }
        });
    }

    // Prevent dropdown closing when clicking inside the checklist
    $(document).on('click', '.dropdown-menu-keep-open', function (e) {
        e.stopPropagation();
    });

    function saveMachineToggle(plan_id, mc_id, checked) {
        jQuery.post("<?php echo base_url().'index.php/Production/plan_toggle_machine';?>", 
        {
            plan_id: plan_id,
            mc_id: mc_id,
            checked: checked
        }, 
        function(data) {
            if (data.trim() === "Success") {
                location.reload();
            } else {
                alert("Server Response: " + data);
            }
        }).fail(function(xhr, status, error) {
            alert("AJAX Error: " + error);
        });
    }

    function loadPlanModal(plan_id) {
        $('#modelDis').html('<div class="p-4 text-center text-white">Loading Plan Form...</div>');
        jQuery.post("<?php echo base_url().'index.php/Production/plan_entry';?>", 
        {
            plan_id: plan_id
        }, 
        function(data) {
            $('#modelDis').html(data);
        });
    }

    function deletePlan(plan_id) {
        if (confirm("Are you sure you want to delete this plan?")) {
            jQuery.post("<?php echo base_url().'index.php/Production/plan_delete';?>", 
            {
                plan_id: plan_id
            }, 
            function(data) {
                if (data === "Success") {
                    location.reload();
                } else {
                    alert(data);
                }
            });
        }
    }
</script>

<?php $this->load->view('js/production_js');?>
