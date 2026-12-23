<div class="table-responsive">
  <table class="table table-bordered table-striped table-sm" id="printed_table">
    <thead style="background-color:<?php echo $this->Company->table_bg_color();?>; color:<?php echo $this->Company->table_ft_color();?>;">
      <tr>
          <th>#</th>
          <th>Name</th>
          <th>Approved No.</th>
          <th>Type</th>
          <th>Product Type</th>
          <th>Telphone</th>
          <th>Email</th>
          <th>Person 1</th>
          <th>Person 2</th>
          <th>City</th>
          <th>State</th>
          <th>GST Type / No.</th>
          <th>PAN / MSME</th>
          <th>Payment / Credit</th>
          <th>Place Of Delivery</th>
          <th>Mode Of Dispatch</th>
          <th>ID</th>
          <th>Option</th>
      </tr>
    </thead>
    <tbody>
      <?php 
          $i=1;
          foreach($res2 as $r)
          {
          ?>
            <tr <?php  if(isset($r['status'])){if($r['status']=='Banned'){?>style="color:red" <?php }}?>>
                <td>
                  <?php echo $i;?>.
                  <?php  if(isset($r['status'])){if($r['status']=='Active'){?><span class="badge badge-success">A</span> <?php }}?>
                  <?php  if(isset($r['status'])){if($r['status']=='Deactive'){?><span class="badge badge-danger">D</span> <?php }}?>
                  <?php  if(isset($r['status'])){if($r['status']=='Pending'){?><span class="badge badge-warning">P</span> <?php }}?>
                  <?php  if(isset($r['status'])){if($r['status']=='Banned'){?><span class="badge badge-danger">Banned</span> <?php }}?>
                </td>
							  
                <td><?php if(isset($r['name']))echo $r['name'];?></td>
                <td><?php if(!empty($r['approved_no'])){echo $r['approved_no'];}?></td>
								<td><?php if(isset($r['type']))echo $r['type'];?></td>
                <td><?php if(isset($r['product_type']))echo $r['product_type'];?></td>
                <td><a href="tel:<?php if(isset($r['telphone']))echo $r['telphone'];?>"><?php if(isset($r['telphone']))echo $r['telphone'];?></a></td>
                <td><?php if(isset($r['email']))echo $r['email'];?></td>
								<td>
                  <?php if(isset($r['con_name1']))echo $r['con_name1'];?>,
                  <?php if(isset($r['con_mob1']))echo $r['con_mob1'];?>,
                  <?php if(isset($r['con_email1']))echo $r['con_email1'];?>
                </td>
                <td>
                  <?php if(isset($r['con_name2']))echo $r['con_name2'];?>
                  <?php if(isset($r['con_mob2']))echo $r['con_mob2'];?>,
                  <?php if(isset($r['con_email2']))echo $r['con_email2'];?>
                </td>
								<td><?php if(isset($r['city']))echo $r['city'];?></td>
                <td><?php if(isset($r['state']))echo $r['state'];?></td>
                <td>
                  <?php if(!empty($r['gst_type'])) echo '<small>'.$r['gst_type'].'</small><br>';?>
                  <?php if(isset($r['gst_no']))echo $r['gst_no'];?>
                </td>
                <td>
                  <?php if(!empty($r['pan_no'])) echo 'PAN: '.$r['pan_no'].'<br>';?>
                  <?php if(!empty($r['msme_no'])) echo 'MSME: '.$r['msme_no'];?>
                </td>
                <td>
                  <?php if(isset($r['payment_terms']))echo $r['payment_terms'];?>
                  <?php if(!empty($r['credit_days'])) echo '<br><small>'.$r['credit_days'].' Days</small>';?>
                </td>
                <td><?php if(isset($r['del_place']))echo $r['del_place'];?></td>
                <td><?php if(isset($r['mod_of_dis']))echo $r['mod_of_dis'];?></td>
                <td><?php if(isset($r['id']))echo $r['id'];?></td>
								<td style="white-space:nowrap;">
                    <a href="<?php base_url()?>home?Supplier/add/<?php if(isset($r['id']))echo $r['id']?>" target="_blank" class="btn btn-warning btn-sm" title="Edit Supplier">
                      <i class="nav-icon i-Pen-2"></i>
                    </a>
                    <?php if (!empty($r['id'])): $sid_q = intval($r['id']); ?>
                    <a href="<?php echo base_url('index.php/Iso/qms_rm_purchase?supplier_id='.$sid_q); ?>" target="_blank" class="btn btn-info btn-sm" title="RM Purchase Details (MCI-QMS-PUR-01)" style="margin-left:3px;font-weight:600;">
                      RM Purchase &#8599;
                    </a>
                    <a href="<?php echo base_url('index.php/Iso/qms_supplier_eval?supplier_id='.$sid_q); ?>" target="_blank" class="btn btn-success btn-sm" title="Supplier Evaluation Form (MCI-QMS-FRM-07)" style="margin-left:3px;font-weight:600;">
                      Eval &#8599;
                    </a>
                    <?php endif; ?>
                </td>
              </tr>
						<?php
            $i++; 
          }//foreach
          ?>
        </tbody>
    </table>
</div>
                               
            