<?php 
    $login_emp_id = $this->session->userdata('login_emp_id');
    $empData = $this->Base->emp_details_from_emp_code($login_emp_id);
?>





            <!-- ============ Body content start ============= -->
            <div class="main-content" >
                <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px; background:var(--erp-surface); border:1px solid var(--erp-border); border-radius:12px; padding:10px 15px; margin-bottom:14px; box-shadow:var(--erp-shadow);">
                    <div>
                        <strong style="font-size:15px; color:var(--erp-text-strong);">HR Unified Dashboard (Headcount, Payroll, Live Attendance &amp; Analytics)</strong>
                        <div style="font-size:11.5px; color:var(--erp-text-muted);">Combined HR Dashboard 1 &amp; HR Dashboard 2 + 30-Day Visual HR Analytics</div>
                    </div>
                    <div style="display:flex; flex-wrap:wrap; gap:6px;">
                        <a href="#hr_sec_overview" class="btn btn-sm btn-outline-primary" style="font-weight:700;">Headcount &amp; Payroll</a>
                        <a href="#hr_sec_attendance" class="btn btn-sm btn-outline-success" style="font-weight:700;">Daily Attendance &amp; Matrix</a>
                        <a href="#hr_sec_analytics" class="btn btn-sm btn-outline-warning" style="font-weight:700;">30-Day Visual Graphs</a>
                    </div>
                </div>

                <div id="hr_sec_overview"></div>
                    
                  
                            <div class="row" >
                                <?php 
                                
                                    $this->Hrmodel->hr_total_employee_box(2,'#12AFCB','white');
                                    $this->Hrmodel->hr_total_employee_staff_box(2,'#12AFCB','white');
                                    $this->Hrmodel->hr_total_employee_tech_box(2,'#12AFCB','white');
                                    $this->Hrmodel->hr_total_employee_male_box(2,'#12AFCB','white');
                                    $this->Hrmodel->hr_total_employee_female_box(2,'#12AFCB','white');
                                    $this->Hrmodel->hr_total_employee_newjoin_box(2,'#f25656','white');
                                    $this->Hrmodel->hr_total_employee_resign_box(2,'#E39E9F','white');
                                    $this->Hrmodel->hr_total_deactive_employee_box(2,'#E39E9F','white');
                                ?>
                                         
                            </div><!--  Row -->

                            <div class="row">
                                <div class="col-lg-12 col-md-12">
                                    <div class="card mb-4">
                                        <div class="card-body">
                                            <?php 
                                                $this->Hrmodel->contract_wise_salary_graph('success','primary','600px','12');  
                                            ?>
                                        </div>
                                    </div>
                                </div>
                            </div>

                           

                            <div class="row">
                                <div class="col-lg-6 col-md-12">
                                    <div class="card mb-4">
                                        <div class="card-body">
                                            <?php 
                                                 $this->Hrmodel->yearly_salary_graph('success','300px','100%','#12AFCB','orange');
                                            ?>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-lg-6 col-md-12">
                                    <div class="card mb-4">
                                        <div class="card-body">
                                            <?php 
                                                $this->Hrmodel->yearly_ot_hours_graph('danger','300px','100%','#12AFCB','orange'); 
                                            ?>
                                        </div>
                                    </div>
                                </div>
                            </div>


                            <div class="row">
                                <div class="col-lg-6 col-md-12">
                                    <div class="card mb-4">
                                        <div class="card-body">
                                            <?php 
                                                $this->Hrmodel->emp_join_monthly('white','300px','100%','#12AFCB','orange');
                                            ?>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-lg-6 col-md-12">
                                    <div class="card mb-4">
                                        <div class="card-body">
                                            <?php 
                                                $this->Hrmodel->emp_attrition_monthly('white','300px','100%','#12AFCB','orange');
                                            ?>
                                        </div>
                                    </div>
                                </div>
                            </div>

                             <div class="row">
                                <div class="col-lg-12 col-md-12">
                                    <div class="card mb-4">
                                        <div class="card-body">
                                            <?php 
                                                $this->Hrmodel->dept_wise_salary_graph('success','primary','200px','200px');
                                            ?>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div id="hr_sec_attendance" style="margin-top:24px; padding-top:18px; border-top:2px dashed var(--erp-border-strong, #cbd5e1);">
                                <?php $this->load->view('main/dashboard/hr3', array('embedded_in_hr2' => true, 'hr_extra' => $hr_extra ?? array())); ?>
                            </div>

                            <div id="hr_sec_analytics">
                                <?php $this->load->view('main/dashboard/hr_extra_charts', array('hr_extra' => $hr_extra ?? array())); ?>
                            </div>

            </div><!-- end of main-content -->
      
            
 



   