
<script>

/*
//-------------------------------getting product
function fun_cat(id)
{
	var id2 = id.split("_");
	var id_no=id2[1];
	//--------------------------------------------------cat
	var cat_id = "#cat_".concat(id_no);
	var cat_val=$(cat_id).val();
	//-------------------------------------------------- goods
	var goods_id = "#goods_".concat(id_no);
	
		
		$('.loader').show();
		setTimeout(function() {
				jQuery.post("<?php echo base_url().'index.php/Ajex/get_goods_from_cat';?>", 
						{
							cat_val:cat_val,
						}, 
						
						function(data, textStatus)
						{	
							//alert(data);
							$(goods_id).html(data);
							$('.loader').hide();
						});
			 });
			 
}//function close

//-------------------------------getting product
function fun_goods_unit(id)
{
	 	
	
	var id2 = id.split("_");
	var id_no=id2[1];
	
	//--------------------------------------------------unit
	var goods_id = "#goods_".concat(id_no);
	var goods_val=$(goods_id).val();
	
	
	//-------------------------------------------------- goods
	var unitname_id = "#unitname_".concat(id_no);
	
		
		$('.loader').show();
		setTimeout(function() {
				jQuery.post("<?php echo base_url().'index.php/Ajex/get_unit_from_good';?>", 
						{
							product_id:goods_val,
						}, 
						
						function(data, textStatus)
						{	
							//alert(data);
							$(unitname_id).val(data);
							$('.loader').hide();
						});
			 });
			 
}//function close
*/


function fun_not_delete_msg()
{
	fun_message('error','Error','Not Able to delete. Becouse Qty is already received in this Order','toast-bottom-right');
	return false;
}//function close

function delete_item(id)
{
	var id2 = id.split("_");
	var id_no=id2[1];
	var po_details_id2 = "#podetailsid_".concat(id_no);
	var po_details_val2=$(po_details_id2).val();
	if(po_details_val2>0)
	{
		var div_id = "#qunt_".concat(id_no);$(div_id).val(0);
		var div_id = "#rate_".concat(id_no);$(div_id).val(0);
		var div_id = "#disc_".concat(id_no);$(div_id).val(0);
		var div_id = "#amount_".concat(id_no);$(div_id).val(0);
		var div_id = "#itemsgst_".concat(id_no);$(div_id).val(0);
		var div_id = "#itemcgst_".concat(id_no);$(div_id).val(0);
		var div_id = "#itemigst_".concat(id_no);$(div_id).val(0);
		var div_id = "#itemgstrs_".concat(id_no);$(div_id).val(0);
	
		$('.loader').show();
		setTimeout(function() {
			jQuery.post("<?php echo base_url().'index.php/Po/delete_po_product';?>", 
			{
				po_details_val2:po_details_val2,
			}, 
			
			function(data, textStatus)
			{	
				//alert(data);
				if(data=='Deleted')
				{
					//fun_message('success',data,'Product Deleted To Save Permanent Click on Save Button. ','toast-bottom-right');
					fun_message_popup('info','Product Deleted!','To Save Permanent Click on Save Button.','btn btn-lg btn-info','');//popup box'
					showPage(url);
				}
				else
				{
					fun_message('error','Error',data,'toast-bottom-right');
				}
				$('.loader').hide();
			});//jquery
		});//loader
	}//database delete
	fun_gst(id);
}//function close




function fun_ffc_gst(str)
{
	var ffc_charge=$('#ffc_charge').val();
	var per=((+ffc_charge)/100)*(+str);
	var ffc_amt=per.toFixed(0);
	$('#ffc_gst_amt').val(ffc_amt);
	var total=(+ffc_charge)+(+ffc_amt);
	var total1=total.toFixed(0);
	$('#ffc_amt').val(total1);
	fun_grand_total();
}//function close
//-------------------------------getting price
function fun_net_total1(id)
{
	var id2 = id.split("_");
	var id_no=id2[1];
	//--------------------------------------------------qty
	var qunt_id = "#qunt_".concat(id_no);
	var qunt_val=$(qunt_id).val();
	//-------------------------------------------------- rate
	var rate_id = "#rate_".concat(id_no);
	var rate_val=$(rate_id).val();
	//-------------------------------------------------- dis
	var disc_id = "#disc_".concat(id_no);
	var disc_val=$(disc_id).val();
	var total_dis=(+disc_val)/100;
	var total_dis=(+total_dis)*(+rate_val);
	//-------------------------------------------------- net
	var net_amount=(+rate_val)-(+total_dis)
	var net_id = "#net_".concat(id_no);
	var net_amount=net_amount.toFixed(3)
	$(net_id).val(net_amount);
	//-------------------------------------------------- total amount
	var total_amount=(+qunt_val)*(+net_amount);
	var amount_id = "#amount_".concat(id_no);
	var total_amount=total_amount.toFixed(2)
	$(amount_id).val(total_amount);
	fun_gst(id);
}//function close


function fun_gst(id)
{
	var id2 = id.split("_");
	var id_no=id2[1];
	var amount_id = "#amount_".concat(id_no);
	var amount_val=$(amount_id).val();
	//--------------------------------------------------sgst
	var itemsgst_id = "#itemsgst_".concat(id_no);
	var itemsgst_val=$(itemsgst_id).val();
	//--------------------------------------------------cgst
	var itemcgst_id = "#itemcgst_".concat(id_no);
	var itemcgst_val=$(itemcgst_id).val();
	//--------------------------------------------------sgst
	var itemigst_id = "#itemigst_".concat(id_no);
	var itemigst_val=$(itemigst_id).val();
	if(itemigst_val>0)//IGST
	{
		var per=((+amount_val)/100)*(+itemigst_val);
		var gst_amount=per.toFixed(2);
	}
	else
	{
		var per=((+amount_val)/100)*(+itemsgst_val);
		var sgst_amount=per.toFixed(2);
		var per=((+amount_val)/100)*(+itemcgst_val);
		var cgst_amount=per.toFixed(2);
		var gst_amount=(+sgst_amount)+(+cgst_amount);
	}
	//--------------------------------------------------gst amount
	var itemgstrs_id = "#itemgstrs_".concat(id_no);
	$(itemgstrs_id).val(gst_amount);
	fun_net_total();
}//function close
//--------------------------------------total amount
function fun_net_total()
{
	var i=1
	var amount_sum=0;
	$(".total_amount").each(function(){
		
		if(this.value>0)
		{
			var val=this.value;
			amount_sum=(+amount_sum)+(+val);
			//alert(this.value);
		}
		i++;
	});
	//alert(amount_sum);
	var amount_sum2=amount_sum.toFixed(2)
	$("#total_old").val(amount_sum2);
	//-------------------------dis add
	new_dis();
	//-------------------------dis add
	var amount_sum21=0;
	var sgst_sum=0;
	var cgst_sum=0;
	var igst_sum=0;
	$(".po-item-row").each(function(){
		if ($(this).attr('id') === 'readrootjr' || $(this).css('display') === 'none') return;
		var rowAmt = parseFloat($(this).find('.total_amount').val()) || 0;
		var rowSgst = parseFloat($(this).find('.itemsgst').val()) || 0;
		var rowCgst = parseFloat($(this).find('.itemcgst').val()) || 0;
		var rowIgst = parseFloat($(this).find('.itemigst').val()) || 0;
		var rowGstRs = parseFloat($(this).find('.itemgstrs').val()) || 0;
		if (rowGstRs > 0) {
			amount_sum21 += rowGstRs;
		}
		if (rowAmt > 0) {
			if (rowIgst > 0) {
				igst_sum += (rowAmt * rowIgst) / 100;
			} else {
				sgst_sum += (rowAmt * rowSgst) / 100;
				cgst_sum += (rowAmt * rowCgst) / 100;
			}
		}
	});
	$("#sgst_total").val(sgst_sum.toFixed(2));
	$("#cgst_total").val(cgst_sum.toFixed(2));
	$("#igst_total").val(igst_sum.toFixed(2));
	var amount_sum22=amount_sum21.toFixed(2);
	$("#gstcharge").val(amount_sum22);
	fun_grand_total();
}//function close


//---new discount
function new_dis()
{
	var old_total=$("#total_old").val();
	var dis_per=$("#dis_per").val();
	var dis_amt=(dis_per/100)*old_total;
	var dis_amt=dis_amt.toFixed(2)
	$("#dis_amt").val(dis_amt);
	var dis_amt2=(+old_total)-(+dis_amt);
	var dis_amt2=dis_amt2.toFixed(2)
	$("#total").val(dis_amt2);
	fun_grand_total();
}//function close
function fun_grand_total()
{
	var total=$("#total").val();
	var ffc_amt=$('#ffc_amt').val();
	var gstcharge=$("#gstcharge").val();
	var roundoff=$("#roundoff").val();
	var amount_sum3=(+total)+(+gstcharge)+(+ffc_amt);
	x=amount_sum3;
	int_part = Math.trunc(x); // returns 3
	var float_part = Number((x-int_part).toFixed(2)); // return 0.2
	if(float_part<0.50)
	{
		var roundoff_total=(+amount_sum3)-(+roundoff);
	}
	else
	{
		var roundoff_total=(+amount_sum3)+(+roundoff);
	}
	var roundoff_total2=roundoff_total.toFixed(2);
    $("#grandtotal").val(roundoff_total2);
	//-------------in words
	var roundoff_total3=roundoff_total.toFixed(0);
	jQuery.post("<?php echo base_url().'index.php/Etc/convert_number_to_words';?>", 
	{
		rs:roundoff_total3,
	}, 
	function(data, textStatus)
	{	
		//alert(data);
		document.getElementById('rs_word').value=data;
	});
}//function close

function get_supplier_basic_details(str)
{
	if (!str) {
		$('#supplier_info_bar').hide();
		$('#gst_type').val('');
		$('#s_person_name').val('');
		$('#s_person_mob').val('');
		$('#s_email').val('');
		return;
	}
	//-------------------------------getting supplier_details
	$('.loader').show();
	setTimeout(function() {
		jQuery.post("<?php echo base_url().'index.php/Supplier/get_supplier_basic_details';?>", 
		{
			id:str,
		}, 
		function(data, textStatus)
		{	
			var out = data.split("~");
			$('#gst_type').val(out[0] || '');
			if (out[1]) $('#payment_terms').val(out[1]);
			if (out[2]) $('#del_place').val(out[2]);
			if (out[3]) $('#mod_of_dis').val(out[3]);

			// Populate Supplier Info Bar & Contact Snapshot
			if ($('#supplier_info_bar').length) {
				$('#sup_info_gst').text(out[4] ? out[4] : 'N/A');
				$('#sup_info_gst_reg').text(out[5] ? out[5] : 'Regular');
				$('#sup_info_tax_type').text(out[0] ? out[0] : '-');
				var locParts = [];
				if (out[12]) locParts.push(out[12]);
				if (out[6]) locParts.push(out[6]);
				$('#sup_info_state').text(locParts.length ? locParts.join(', ') : '-');
				$('#sup_info_credit_days').text((out[10] && parseInt(out[10], 10) > 0) ? (out[10] + ' Days') : '0 Days');
				$('#supplier_info_bar').show();
			}

			$('#s_person_name').val(out[7] || '');
			$('#s_person_mob').val(out[8] || '');
			$('#s_email').val(out[9] || '');
			if (out[11] && !$('#po_type').val()) {
				$('#po_type').val(out[11]);
			}

			// Auto-apply Supplier GST Type (CGST+SGST vs IGST) to any already-filled PO item rows
			var taxType = String(out[0] || '').toUpperCase();
			var isIgst = (taxType.indexOf('IGST') !== -1 || taxType.indexOf('INTER') !== -1);
			var isSgst = (taxType.indexOf('SGST') !== -1 || taxType.indexOf('CGST') !== -1 || taxType.indexOf('INTRA') !== -1 || taxType.indexOf('LOCAL') !== -1);
			if (isIgst || isSgst) {
				$('.po-item-row').each(function() {
					var pidVal = $(this).find('.goods').val();
					if (!pidVal || pidVal === '0') return;
					var $sg = $(this).find('.itemsgst');
					var $cg = $(this).find('.itemcgst');
					var $ig = $(this).find('.itemigst');
					var curSum = (parseFloat($sg.val()) || 0) + (parseFloat($cg.val()) || 0) + (parseFloat($ig.val()) || 0);
					var totGst = curSum > 0 ? curSum : 18;
					if (isIgst) {
						$sg.val(0);
						$cg.val(0);
						$ig.val(totGst);
					} else {
						var half = +(totGst / 2).toFixed(2);
						$sg.val(half);
						$cg.val(half);
						$ig.val(0);
					}
					if ($sg.attr('id') && typeof fun_gst === 'function') {
						fun_gst($sg.attr('id'));
					}
				});
			}

			$('.loader').hide();
		});
	});//loader
}//function close







function fun_check_product(str)
{
	 	var product_cat=$('#product_cat').val();
		
		jQuery.post("<?php echo base_url().'index.php/Ajex/fun_check_product';?>", 
			{
				name:str,
				category_id:product_cat,
			}, 
			
			function(data, textStatus)
			{	
				//alert(data);
				$('#product_dis_id').html(data);
				
			});
}//function close

//-----------------------------------------------------------save
$(document).ready(function(e) {
    
	$('#save_formet').hide();
	$("#search_date2").datepicker({dateFormat: 'dd-mm-yy'});  

	$("#search_date1").datepicker({ 
		dateFormat: 'dd-mm-yy', 
        /*onSelect: function($input){  $("#search_date2").val($input); }*/  
	}); 
	
	$( "#po_date" ).datepicker({
       dateFormat: 'dd-mm-yy',
	   maxDate: 0,
    });
	$( "#po_valid" ).datepicker({
       dateFormat: 'dd-mm-yy',
    });

	$( "#quotation_date" ).datepicker({
       dateFormat: 'dd-mm-yy',
       maxDate: 0,
    });

	$( "#expected_delivery_date" ).datepicker({
       dateFormat: 'dd-mm-yy',
    });

	$( "#invoice_date" ).datepicker({
       dateFormat: 'dd-mm-yy',
	   maxDate: 0,
	   onSelect: function() {
		   if (typeof updateInvoiceDueDate === 'function') updateInvoiceDueDate();
	   }
    });

	$( "#due_date" ).datepicker({
       dateFormat: 'dd-mm-yy',
    });

	$('#ext_weight_bridge, #int_weight_bridge').off('input.wbDiff').on('input.wbDiff', function() {
		var extVal = parseFloat($('#ext_weight_bridge').val());
		var intVal = parseFloat($('#int_weight_bridge').val());
		if (!isNaN(extVal) && !isNaN(intVal)) {
			$('#diff_weight_bridge').val((extVal - intVal).toFixed(2));
		} else {
			$('#diff_weight_bridge').val('');
		}
	});
	
	$( "#product_invoice_save_date" ).datepicker({
       dateFormat: 'dd-mm-yy',
	   maxDate: 0,
	});
	
	$( "#gate_entry_date" ).datepicker({
	   dateFormat: 'dd-mm-yy',
	   maxDate: 0,
    });

	

	$( "#rec_date" ).datepicker({
       dateFormat: 'dd-mm-yy',
	   maxDate: 0,
    });
   
   
   
   
    	$('#po_save').click(function(){
	 		var url=$('#url').val();
			var id=$('#id').val();
			var po_no2=$('#po_no').val();
			var current_stage=$('#current_stage').val();
			
			
			var supplier_id=$('#supplier_id').val();if(supplier_id==''){$('#supplier_id').focus();fun_message('warning','Warning','Select Supplier','toast-bottom-right');return false;}
			var po_date=$('#po_date').val();if(po_date==''){$('#po_date').focus();fun_message('warning','Warning','Select PO Date','toast-bottom-right');return false;}
			var po_valid=$('#po_valid').val();if(po_valid==''){$('#po_valid').focus();fun_message('warning','Warning','Select PO valid Date','toast-bottom-right');return false;}
			
			
			//------------------------------------------------------------------product validation
			var taxamountid;
			var b;
			$(".goods2").each(function(){<!--geting each value-->
				var goods2_val=$(this).val();
				if(goods2_val.length>0)
				{
					var goods2_id=$(this).attr('id');<!--geting each id-->
					var inamount_str = goods2_id.split("_");<!--splid id-->
					var good2_id="#goods2_".concat(inamount_str[1]);<!--concatenent id-->
					var itemid="#goods_".concat(inamount_str[1]);<!--concatenent id-->
					var itemval=$(itemid).val();<!--geting value-->
					if(itemval=='' && itemval==0)
					{
						b=good2_id;
						return false;
					}
				}//if
			});//foreach
		
			if(b!=null)
			{
				form_validation('Product Not Found. please Type To select ');
				$(b).focus();
				return false
			}
			//--------------------------------------------------------------------product
			
			
			
			//------------------------------------------------------------------amount validation
			var taxamountid;
			var a;
			$(".goods").each(function(){<!--geting each value-->
				var goods_val=$(this).val();
				if(goods_val>0)
				{
					var goods_id=$(this).attr('id');<!--geting each id-->
					var inamount_str = goods_id.split("_");<!--splid id-->
					//alert(inamount_str[1]);
					var priceid="#net_".concat(inamount_str[1]);<!--concatenent id-->
					var pricevalue=$(priceid).val();<!--geting value-->
					//alert(intaxtypevalue);
					if(pricevalue=='')
					{
						a=priceid;
						//alert("Select Tax Type");
						//$(taxamountid).focus();
						return false;
					}
				}//if
			});//foreach
		
			if(a!=null)
			{
				form_validation('Fill  Quantity, Rate, GST Amount and All Information.  ');
				$(a).focus();
				return false
			}
			
			//------------------------------------------------------------------amount validation
			
			
			
			var po_type=$('#po_type').val() || '';
			var com_qut_ref=$('#com_qut_ref').val();
			var quotation_date=$('#quotation_date').val() || '';
			var com_indent_ref=$('#com_indent_ref').val();
			var expected_delivery_date=$('#expected_delivery_date').val() || '';
			var s_person_name=$('#s_person_name').val() || '';
			var s_person_mob=$('#s_person_mob').val() || '';
			var s_email=$('#s_email').val() || '';
		
			
			<!---------------------------------------------------row-------------------------------->
			var po_details_id="";
			var goods="";
			var goodsdetails="";
			var hsn="";
			var unitname="";
			var qunt="";
			var rate="";
			var disc="";
			var net="";
			var total_amount="";
			var itemsgst="";
			var itemcgst="";
			var itemigst="";
			var itemgstrs="";
			
			$(".po_details_id").each(function(){	po_details_id=po_details_id.concat('~').concat($(this).val());		});
			$(".goods").each(function(){			goods=goods.concat('~').concat($(this).val());						});
			$(".goodsdetails").each(function(){		goodsdetails=goodsdetails.concat('~').concat($(this).val());		});
			$(".hsn").each(function(){				hsn=hsn.concat('~').concat($(this).val());							});
			$(".unitname").each(function(){			unitname=unitname.concat('~').concat($(this).val());				});
			$(".qunt").each(function(){				qunt=qunt.concat('~').concat($(this).val());						});
			$(".rate").each(function(){				rate=rate.concat('~').concat($(this).val());						});
			$(".disc").each(function(){				disc=disc.concat('~').concat($(this).val());						});
			$(".net").each(function(){				net=net.concat('~').concat($(this).val());							});
			$(".total_amount").each(function(){		total_amount=total_amount.concat('~').concat($(this).val());		});
			$(".itemsgst").each(function(){			itemsgst=itemsgst.concat('~').concat($(this).val());				});
			$(".itemcgst").each(function(){			itemcgst=itemcgst.concat('~').concat($(this).val());				});
			$(".itemigst").each(function(){			itemigst=itemigst.concat('~').concat($(this).val());				});
			$(".itemgstrs").each(function(){		itemgstrs=itemgstrs.concat('~').concat($(this).val());				});
			
			<!---------------------------------------------------row-------------------------------->
			
			var total_old=$('#total_old').val();
			var dis_per=$('#dis_per').val();
			var dis_amt=$('#dis_amt').val();
			var total=$('#total').val();
			var ffc_charge=$('#ffc_charge').val();
			var ffc_gst_per=$('#ffc_gst_per').val();
			var ffc_gst_amt=$('#ffc_gst_amt').val();
			var ffc_amt=$('#ffc_amt').val();
			var gst_type=$('#gst_type').val();
			var gstcharge=$('#gstcharge').val();
			var sgst_total=$('#sgst_total').val() || '0.00';
			var cgst_total=$('#cgst_total').val() || '0.00';
			var igst_total=$('#igst_total').val() || '0.00';
			var roundoff=$('#roundoff').val();
			var rs_word=$('#rs_word').val();
			var grandtotal=$('#grandtotal').val();
			var remarks=$('#remarks').val();
			var terms_conditions=$('#terms_conditions').val() || '';
			var del_schedule=$('#del_schedule').val();
			var payment_terms=$('#payment_terms').val();
			var del_place=$('#del_place').val();
			var mod_of_dis=$('#mod_of_dis').val();
			var loading_charge=$('#loading_charge').val();
			var mtc_required=$('#mtc_required').val() || 'No';
			var order_by=$('#order_by').val() || '';
			var department=$('#department').val() || '';
			var mc_no=$('#mc_no').val();

			if (!jQuery("#chk").is(":checked")) {
				fun_message('warning','Warning','Select Checkbox','toast-bottom-right');
				return false;
			}
			
			//-------------------------------save
			  	$('#wait').show();
			  	$('#po_save').hide();
			  	setTimeout(function() {
					jQuery.post("<?php echo base_url().'index.php/Po/save';?>", 
							{
								id:id,
								po_no2:po_no2,
								current_stage:current_stage,
								supplier_id:supplier_id,
								po_type:po_type,
								po_date:po_date,
								po_valid:po_valid,
								com_qut_ref:com_qut_ref,
								quotation_date:quotation_date,
								com_indent_ref:com_indent_ref,
								expected_delivery_date:expected_delivery_date,
								s_person_name:s_person_name,
								s_person_mob:s_person_mob,
								s_email:s_email,
								
								total_old:total_old,
								dis_per:dis_per,
								dis_amt:dis_amt,
								total:total,
								ffc_charge:ffc_charge,
								ffc_gst_per:ffc_gst_per,
								ffc_gst_amt:ffc_gst_amt,
								ffc_amt:ffc_amt,
								gst_type:gst_type,
								gstcharge:gstcharge,
								sgst_total:sgst_total,
								cgst_total:cgst_total,
								igst_total:igst_total,
								roundoff:roundoff,
								rs_word:rs_word,
								grandtotal:grandtotal,
								remarks:remarks,
								terms_conditions:terms_conditions,
								del_schedule:del_schedule,
								payment_terms:payment_terms,
								del_place:del_place,
								mod_of_dis:mod_of_dis,
								loading_charge:loading_charge,
								mtc_required:mtc_required,
								order_by:order_by,
								department:department,
								mc_no:mc_no,
								po_details_id:po_details_id,
								goods:goods,
								goodsdetails:goodsdetails,
								hsn:hsn,
								unitname:unitname,
								qunt:qunt,
								rate:rate,
								disc:disc,
								net:net,
								total_amount:total_amount,
								itemsgst:itemsgst,
								itemcgst:itemcgst,
								itemigst:itemigst,
								itemgstrs:itemgstrs,
						}, 
						function(data, textStatus)
						{	
							if(data=='Save')
							{
									if (typeof window.erpClearFormDraft === 'function') window.erpClearFormDraft();
									//fun_message('success',data,'Save Successfully','toast-bottom-right');
									fun_message_popup('success','Save Successfully','','btn btn-lg btn-success','');
									showPage(url);
							}
							else if(data=='Update')
							{
									if (typeof window.erpClearFormDraft === 'function') window.erpClearFormDraft();
									//fun_message('success',data,'Updated Successfully','toast-bottom-right');
									fun_message_popup('success','Updated Successfully','','btn btn-lg btn-success','');
									showPage(url);
							}
							else
							{
									fun_message('error','Error',data,'toast-bottom-right');
							}
							$('#wait').hide();
							$('#po_save').show();
					
					});//jquery
				});//loader
		});//save




















	//-----------------------------------------------search
 	function runPoListSearch() {
		var po_search_stage=$('#po_search_stage').val();
		var unified_mode=$('#po_unified_mode').val() || '';
		var search_date1=$('#search_date1').val();
		var search_date2=$('#search_date2').val();
		var po_type=$('#po_filter_type').val() || '';
		var name=$('#name').val();
		var pono=$('#pono').val();
		var search1=1;
		$('.loader').show();
		setTimeout(function() {
			jQuery.post("<?php echo base_url().'index.php/Po/po_search';?>", 
			{
				po_search_stage:po_search_stage,
				unified_mode:unified_mode,
				search_date1:search_date1,
				search_date2:search_date2,
				po_type:po_type,
				name:name,
				pono:pono,
				search1:search1,
			}, 
			function(data, textStatus)
			{	
				$('#table_show').html(data);
				$('.loader').hide();
			});
		});
	}
	window.runPoListSearch = runPoListSearch;

	window.poFilterStageTab = function(stage, btnEl) {
		$('#po_search_stage').val(stage);
		$('#poStageTabs .po-stage-tab').removeClass('active');
		if (btnEl) {
			$(btnEl).addClass('active');
		}
		runPoListSearch();
	};

	window.openPoSendEmailModal = function(poId) {
		if (!poId) return;
		$('#poMailErrBox').hide().text('');
		$('#poMailDisabledWarn').hide();
		$('#poMailSendBtn').prop('disabled', false).html('📨 Send Email to Supplier');
		$('#poMailMarkOnlyBtn').prop('disabled', false);
		$('#poEmailPreviewFrame').attr('src', 'about:blank');
		$('.loader').show();

		jQuery.post("<?php echo base_url('index.php/Po/get_po_send_email_data'); ?>", { po_id: poId }, function(resp) {
			$('.loader').hide();
			var res = resp;
			if (typeof resp === 'string') {
				try { res = JSON.parse(resp); } catch (e) { res = { status: 'error', message: resp }; }
			}
			if (!res || res.status !== 'success') {
				alert((res && res.message) ? res.message : 'Unable to load PO email details.');
				return;
			}
			$('#poMailTargetId').val(res.po_id);
			$('#poMailTargetNo').val(res.po_no);
			$('#poMailHdrNo').text('#' + res.po_no);
			$('#poMailPdfName').text('PO_' + String(res.po_no || res.po_id).replace(/[^A-Za-z0-9_\-]/g, '_') + '.pdf');
			$('#poMailFromAddr').text(res.from_email || 'Not Configured');
			$('#poMailSupName').text(res.supplier_name || '-');
			$('#poMailSupContact').text(res.contact_person || '-');
			$('#poMailSupMob').text(res.supplier_mob || '-');
			$('#poMailSupGst').text(res.supplier_gst || 'Unregistered');
			$('#poMailSupCity').text(res.supplier_city || '-');
			$('#poMailGrandTotal').text('₹' + (res.grandtotal || '0.00'));

			$('#poMailTo').val(res.supplier_email || '');
			$('#poMailCc').val('');
			$('#poMailSubject').val(res.default_subject || '');
			$('#poMailIntroNote').val(res.default_note || '');
			$('#poMailOpenPrintLink').attr('href', res.print_url || '#');
			$('#poEmailPreviewFrame').attr('src', res.preview_url || 'about:blank');

			if (!res.mail_enabled) {
				$('#poMailDisabledWarn').show();
				$('#poMailSendBtn').prop('disabled', true);
			}
			if (parseInt(res.po_stage, 10) >= 5) {
				$('#poMailMarkOnlyBtn').hide();
			} else {
				$('#poMailMarkOnlyBtn').show();
			}
			$('#poSendEmailModal').modal('show');
		}).fail(function() {
			$('.loader').hide();
			alert('Server error loading PO email details.');
		});
	};

	window.submitPoEmailToSupplier = function(skipEmail) {
		var poId = $('#poMailTargetId').val();
		var poNo = $('#poMailTargetNo').val();
		var toEmail = $.trim($('#poMailTo').val() || '');
		var ccEmail = $.trim($('#poMailCc').val() || '');
		var subject = $.trim($('#poMailSubject').val() || '');
		var introNote = $.trim($('#poMailIntroNote').val() || '');

		$('#poMailErrBox').hide().text('');
		if (!skipEmail) {
			if (toEmail === '') {
				$('#poMailErrBox').text('Please enter recipient email address.').show();
				$('#poMailTo').focus();
				return;
			}
			if (subject === '') {
				$('#poMailErrBox').text('Please enter email subject.').show();
				$('#poMailSubject').focus();
				return;
			}
			if (introNote === '') {
				$('#poMailErrBox').text('Please enter email body message.').show();
				$('#poMailIntroNote').focus();
				return;
			}
		} else {
			if (!window.confirm('Mark PO #' + poNo + ' as Sent to Supplier without sending an email?')) {
				return;
			}
		}

		function postToServer(pdfBase64) {
			$('#poMailSendBtn').prop('disabled', true).html(skipEmail ? '📨 Send Email to Supplier' : '⏳ Sending Email + PDF...');
			$('#poMailMarkOnlyBtn').prop('disabled', true);
			$('.loader').show();

			jQuery.post("<?php echo base_url('index.php/Po/send_po_email_to_supplier'); ?>", {
				po_id: poId,
				to_email: toEmail,
				cc_email: ccEmail,
				subject: subject,
				intro_note: introNote,
				pdf_base64: pdfBase64 || '',
				skip_email: skipEmail ? 1 : 0
			}, function(resp) {
				$('.loader').hide();
				$('#poMailSendBtn').prop('disabled', false).html('📨 Send Email to Supplier');
				$('#poMailMarkOnlyBtn').prop('disabled', false);

				var res = resp;
				if (typeof resp === 'string') {
					try { res = JSON.parse(resp); } catch (e) { res = { status: 'error', message: resp }; }
				}
				if (res && res.status === 'success') {
					$('#poSendEmailModal').modal('hide');
					$('#poResIcon').text('📨');
					$('#poResTitle').text(skipEmail ? 'Marked Sent to Supplier!' : 'PO Email + PDF Sent!');
					$('#poResMsg').text(res.message || ('PO #' + poNo + ' sent to supplier!'));
					if (res.print_url) {
						$('#poResPrintBtn').attr('href', res.print_url).show();
					} else {
						$('#poResPrintBtn').hide();
					}
					$('#poStatusResultModal').modal('show');
					runPoListSearch();
				} else {
					$('#poMailErrBox').text((res && res.message) ? res.message : 'Failed to send PO email.').show();
				}
			}).fail(function(xhr) {
				$('.loader').hide();
				$('#poMailSendBtn').prop('disabled', false).html('📨 Send Email to Supplier');
				$('#poMailMarkOnlyBtn').prop('disabled', false);
				$('#poMailErrBox').text('Server error while sending email (' + (xhr.status || 'network') + ').').show();
			});
		}

		if (skipEmail) {
			postToServer('');
			return;
		}

		// Generate in-memory A4 PDF directly inside the PO preview iframe (exact print CSS, zero server disk storage)
		var frame = document.getElementById('poEmailPreviewFrame');
		var fwin = frame && frame.contentWindow;
		if (!fwin || typeof fwin.generatePoPdfBase64 !== 'function') {
			$('#poMailErrBox').text('PO preview is still loading. Please wait 1 second and click Send again.').show();
			return;
		}

		$('#poMailSendBtn').prop('disabled', true).html('⏳ Creating PO PDF...');
		$('#poMailMarkOnlyBtn').prop('disabled', true);
		$('.loader').show();

		var safePo = String(poNo || poId).replace(/[^A-Za-z0-9_\-]/g, '_');
		fwin.generatePoPdfBase64('PO_' + safePo + '.pdf').then(function(pdfDataUri) {
			postToServer(pdfDataUri);
		}).catch(function(err) {
			$('.loader').hide();
			$('#poMailSendBtn').prop('disabled', false).html('📨 Send Email to Supplier');
			$('#poMailMarkOnlyBtn').prop('disabled', false);
			$('#poMailErrBox').text('PDF generation error: ' + (err && err.message ? err.message : err)).show();
		});
	};

	window.poQuickAction = function(poId, op, poNo) {
		var confirmTxt = '';
		if (op === 'approve') {
			confirmTxt = 'Approve PO #' + poNo + '?';
		} else if (op === 'send_supplier') {
			confirmTxt = 'Mark PO #' + poNo + ' as Sent to Supplier?';
		}
		if (confirmTxt && !window.confirm(confirmTxt)) {
			return;
		}
		$('.loader').show();
		jQuery.post("<?php echo base_url('index.php/Po/quick_po_status_action'); ?>", {
			po_id: poId,
			op: op,
			comment: ''
		}, function(resp) {
			$('.loader').hide();
			var res = resp;
			if (typeof resp === 'string') {
				try { res = JSON.parse(resp); } catch (e) { res = { status: 'error', message: resp }; }
			}
			if (res && res.status === 'success') {
				if (op === 'send_supplier') {
					$('#poResIcon').text('📨');
					$('#poResTitle').text('Sent to Supplier!');
					$('#poResMsg').text(res.message || ('PO #' + poNo + ' has been marked as Sent to Supplier.'));
					if (res.print_url) {
						$('#poResPrintBtn').attr('href', res.print_url).show();
					} else {
						$('#poResPrintBtn').hide();
					}
					$('#poStatusResultModal').modal('show');
				} else {
					$('#poResIcon').text('✅');
					$('#poResTitle').text('PO Approved!');
					$('#poResMsg').text(res.message || ('PO #' + poNo + ' Approved!'));
					$('#poResPrintBtn').hide();
					$('#poStatusResultModal').modal('show');
				}
				runPoListSearch();
			} else {
				alert((res && res.message) ? res.message : 'Unable to update PO status.');
			}
		}).fail(function() {
			$('.loader').hide();
			alert('Server error while updating PO status.');
		});
	};

	window.poQuickRejectModal = function(poId, poNo) {
		$('#poRejectTargetId').val(poId);
		$('#poRejectTargetNo').text('#' + poNo);
		$('#poRejectCommentInput').val('');
		$('#poQuickRejectModal').modal('show');
		setTimeout(function() { $('#poRejectCommentInput').focus(); }, 220);
	};

	window.poConfirmRejectSubmit = function() {
		var poId = $('#poRejectTargetId').val();
		var comment = $.trim($('#poRejectCommentInput').val() || '');
		if (!poId) return;
		$('#poQuickRejectModal').modal('hide');
		$('.loader').show();
		jQuery.post("<?php echo base_url('index.php/Po/quick_po_status_action'); ?>", {
			po_id: poId,
			op: 'reject',
			comment: comment
		}, function(resp) {
			$('.loader').hide();
			var res = resp;
			if (typeof resp === 'string') {
				try { res = JSON.parse(resp); } catch (e) { res = { status: 'error', message: resp }; }
			}
			if (res && res.status === 'success') {
				$('#poResIcon').text('❌');
				$('#poResTitle').text('PO Rejected');
				$('#poResMsg').text(res.message || 'PO has been rejected.');
				$('#poResPrintBtn').hide();
				$('#poStatusResultModal').modal('show');
				runPoListSearch();
			} else {
				alert((res && res.message) ? res.message : 'Unable to reject PO.');
			}
		}).fail(function() {
			$('.loader').hide();
			alert('Server error while rejecting PO.');
		});
	};

 	$('#po_list_search').off('click').on('click', function(){
		runPoListSearch();
	});

	$('#pono').off('keydown.poSearch').on('keydown.poSearch', function(e) {
		if (e.key === 'Enter' || e.which === 13) {
			e.preventDefault();
			runPoListSearch();
		}
	});

	$('#po_list_reset').off('click').on('click', function(){
		$('#search_date1').val('');
		$('#search_date2').val('');
		$('#po_filter_type').val('');
		$('#name').val('');
		$('#pono').val('');
		if ($('#po_unified_mode').val() === '1') {
			$('#po_search_stage').val('ALL');
			$('#poStageTabs .po-stage-tab').removeClass('active');
			$('#poStageTabs .po-stage-tab[data-stage="ALL"]').addClass('active');
		}
		runPoListSearch();
	});//search close



	//-----------------------------------------------search
 	function runPoProductStatusSearch() {
		var search_date1=$('#search_date1').val() || '';
		var search_date2=$('#search_date2').val() || '';
		var supplier=$('#supplier').val() || '';
		var product=$('#pst_product').length ? ($('#pst_product').val() || '') : ($('#name_').val() || '');
		var product_text=$.trim($('#pst_product_text').val() || '');
		var po_no=$.trim($('#pst_po_no').val() || '');
		var po_stage=$('#pst_stage').val() || 'all';
		var delivery_status=$('#pst_delivery_status').val() || '';
		var po_type=$('#pst_po_type').val() || '';
		var report_type=$('#report_type').val() || 'table_expand';
		var search1=1;
		$('.loader').show();
		setTimeout(function() {
			jQuery.post("<?php echo base_url().'index.php/Po/po_product_status';?>", 
			{
				search_date1:search_date1,
				search_date2:search_date2,
				supplier:supplier,
				product:product,
				product_text:product_text,
				po_no:po_no,
				po_stage:po_stage,
				delivery_status:delivery_status,
				po_type:po_type,
				report_type:report_type,
				search1:search1,
			}, 
			function(data, textStatus)
			{	
				$('#table_show').html(data);
				$('.loader').hide();
			});
		});
	}

 	$('#po_product_search').off('click').on('click', function(){
		runPoProductStatusSearch();
	});

	$('#po_product_reset').off('click').on('click', function(){
		$('#search_date1').val('');
		$('#search_date2').val('');
		$('#supplier').val('');
		$('#pst_product').val('');
		$('#pst_product_text').val('');
		$('#pst_po_no').val('');
		$('#pst_stage').val('all');
		$('#pst_delivery_status').val('');
		$('#pst_po_type').val('');
		$('#report_type').val('table_expand');
		runPoProductStatusSearch();
	});

	$('#pst_po_no, #pst_product_text').off('keydown.pstSearch').on('keydown.pstSearch', function(e) {
		if (e.key === 'Enter' || e.which === 13) {
			e.preventDefault();
			runPoProductStatusSearch();
		}
	});

	$('#report_type').off('change.pstMode').on('change.pstMode', function() {
		if ($('#po_product_search').length) {
			runPoProductStatusSearch();
		}
	});

	$(document).off('click.pstExpandAll', '#pst_toggle_all_items').on('click.pstExpandAll', '#pst_toggle_all_items', function() {
		var $btn = $(this);
		var isExpanded = $btn.attr('data-expanded') === '1';
		if (isExpanded) {
			$('.pst-detail-row').hide();
			$('.pst-items-btn').removeClass('active').find('.toggle-arrow').text('▾');
			$btn.attr('data-expanded', '0').text('Expand All Items');
		} else {
			$('.pst-detail-row').show();
			$('.pst-items-btn').addClass('active').find('.toggle-arrow').text('▴');
			$btn.attr('data-expanded', '1').text('Collapse All Items');
		}
	});//search close



































<!------------------------------------------------------------Accept PO ------------------------------>

	$('#po_accept').click(function(){
	 	
			var url=$('#url').val();
			var po_id=$('#po_id').val();
			var current_status=$('#current_status').val();
			var comment=$('#comment').val();
			var action='accept';

			if (!jQuery("#chk").is(":checked")) {
				fun_message('warning','Warning','Select Checkbox','toast-bottom-right');
				return false;
			}
			
			$('.loader').show();
			setTimeout(function() {
					jQuery.post("<?php echo base_url().'index.php/Po/po_action_save';?>", 
					{
						po_id:po_id,
						current_status:current_status,
						comment:comment,
						action:action,
					}, 
					function(data, textStatus)
					{	
						if(data=='Save')
						{
						fun_message('success',data,(current_status=='4' ? 'PO Sent to Supplier Successfully' : 'PO Approved Successfully'),'toast-bottom-right');
						$('#take_action').html('<div class="alert alert-success mb-0" style="font-weight:700;">✅ ' + (current_status=='4' ? 'PO Sent to Supplier Successfully!' : 'PO Approved Successfully! You can now send it to supplier from PO List.') + '</div>');
						try { if (window.opener && typeof window.opener.runPoListSearch === 'function') { window.opener.runPoListSearch(); } } catch(e) {}
						}
						else
						{
							fun_message('error','Error',data,'toast-bottom-right');
						}
						$('.loader').hide();
					});//jquery
			});//loader
	});//accept PO 


	$('#po_reject').click(function(){
	 	
			var url=$('#url').val();
			var po_id=$('#po_id').val();
			var current_status=$('#current_status').val();
			var comment=$('#comment').val();
			var action='reject';

			if (!jQuery("#chk").is(":checked")) {
				fun_message('warning','Warning','Select Checkbox','toast-bottom-right');
				return false;
			}
			
			$('.loader').show();
			setTimeout(function() {
					jQuery.post("<?php echo base_url().'index.php/Po/po_action_save';?>", 
					{
						po_id:po_id,
						current_status:current_status,
						comment:comment,
						action:action,
					}, 
					function(data, textStatus)
					{	
						if(data=='Save')
							{
							fun_message('success',data,'PO Rejected Successfully','toast-bottom-right');
							$('#take_action').html('<div class="alert alert-danger mb-0" style="font-weight:700;">❌ PO Rejected Successfully!</div>');
							try { if (window.opener && typeof window.opener.runPoListSearch === 'function') { window.opener.runPoListSearch(); } } catch(e) {}
						}
						else
						{
							fun_message('error','Error',data,'toast-bottom-right');
						}
						$('.loader').hide();
					});//jquery
			});//loader
	});//reject PO 


	//----------------------------------Invoice save
	$('#po_invoice_save').click(function(){
	 		var url=$('#url').val();
			var id=$('#id').val();
			var invoice_no=$('#invoice_no').val();
			var old_invoice_no=$('#old_invoice_no').val();
			var old_entry_date=$('#old_entry_date').val();
			
			
			var product_invoice_save_date=$('#product_invoice_save_date').val();if(product_invoice_save_date==''){$('#product_invoice_save_date').focus();fun_message('warning','Warning','Select Recive Date','toast-bottom-right');return false;}
			var supplier_id=$('#supplier_id').val();if(supplier_id==''){$('#supplier_id').focus();fun_message('warning','Warning','Select Supplier','toast-bottom-right');return false;}
			var type=$('#type').val();if(type==''){$('#type').focus();fun_message('warning','Warning','Enter type','toast-bottom-right');return false;}
			var invoice_no=$('#invoice_no').val();if(invoice_no==''){$('#invoice_no').focus();fun_message('warning','Warning','Enter Invoice / Challan No.','toast-bottom-right');return false;}
			var invoice_date=$('#invoice_date').val();if(invoice_date==''){$('#invoice_date').focus();fun_message('warning','Warning','Date Of Invoice / Challan','toast-bottom-right');return false;}
			var due_date=$('#due_date').val() || '';
			var transport_mode=$('#transport_mode').val();
			var vehicle_no=$('#vehicle_no').val();
			var gate_pass_no=$('#gate_pass_no').val();
			var eway_bill_no=$('#eway_bill_no').val() || '';
			var lr_no=$('#lr_no').val() || '';
			var po_ref_no=$('#po_ref_no').val() || '';
			var same_company=$('#same_company').val();if(same_company==''){$('#same_company').focus();fun_message('warning','Warning','Select same_company','toast-bottom-right');return false;}
			
			var raw_material_from=$('#raw_material_from').val() || '';
			
			
			//------------------------------------------------------------------Row Validation
			  var taxamountid;
			  var a;
			  $(".goods").each(function(){<!--geting each value-->
				  var goods_val=$(this).val();
				  if(goods_val>0)
				  {
					  var goods_id=$(this).attr('id');<!--geting each id-->
					  var inamount_str = goods_id.split("_");<!--splid id-->
					  //alert(inamount_str[1]);
					  var priceid="#net_".concat(inamount_str[1]);<!--concatenent id-->
					  var pricevalue=$(priceid).val();<!--geting value-->
					  //alert(intaxtypevalue);
					  if(pricevalue=='')
					  {
						  a=priceid;
						  //alert("Select Tax Type");
						  //$(taxamountid).focus();
						  return false;
					  }
				  }//if
			  });//foreach
			  
			  
			  if(a!=null)
			  {
				  //alert("Fill Net Weight, Price, and all information.  ");
				  $(a).focus();
				  fun_message('warning','Warning','Fill Net Weight, Price, and all information.  ','toast-bottom-right');
				  return false;
				  
			  }
			
			<!---------------------------------------------------row-------------------------------->
			var details_id="";
			var oldqty="";
			var oldamt="";
			var oldlot="";
			var oldgrade="";
			var oldpoid="";
			var oldqc="";
			var oldproduct="";
			var oldpkg="";
			var goods="";
			var poid="";
			var totalqty="";
			var recqty="";
			var remqty="";
			var amount_weight="";
			var unitname="";
			var hsn="";
			var package="";
			var discount="";
			var prePrice="";
			var price="";
			var total_amount="";
			var itemsgst="";
			var itemcgst="";
			var itemigst="";
			var itemgstrs="";
			var notrepeat="";
			
			$(".details_id").each(function(){		details_id=details_id.concat('~').concat($(this).val());			});
			$(".oldqty").each(function(){			oldqty=oldqty.concat('~').concat($(this).val());					});
			$(".oldamt").each(function(){			oldamt=oldamt.concat('~').concat($(this).val());					});
			$(".oldlot").each(function(){			oldlot=oldlot.concat('~').concat($(this).val());					});
			$(".oldgrade").each(function(){			oldgrade=oldgrade.concat('~').concat($(this).val());				});
			$(".oldpoid").each(function(){			oldpoid=oldpoid.concat('~').concat($(this).val());					});
			$(".oldqc").each(function(){			oldqc=oldqc.concat('~').concat($(this).val());						});
			$(".oldproduct").each(function(){		oldproduct=oldproduct.concat('~').concat($(this).val());			});
			$(".oldpkg").each(function(){			oldpkg=oldpkg.concat('~').concat($(this).val());					});
			$(".goods").each(function(){			goods=goods.concat('~').concat($(this).val());						});
			$(".poid").each(function(){				poid=poid.concat('~').concat($(this).val());						});
			$(".totalqty").each(function(){			totalqty=totalqty.concat('~').concat($(this).val());				});
			$(".recqty").each(function(){			recqty=recqty.concat('~').concat($(this).val());					});
			$(".remqty").each(function(){			remqty=remqty.concat('~').concat($(this).val());					});
			$(".amount_weight").each(function(){	amount_weight=amount_weight.concat('~').concat($(this).val());		});
			$(".unitname").each(function(){			unitname=unitname.concat('~').concat($(this).val());				});
			$(".hsn").each(function(){				hsn=hsn.concat('~').concat($(this).val());							});
			$(".package").each(function(){			package=package.concat('~').concat($(this).val());					});
			
			$(".prePrice").each(function(){			prePrice=prePrice.concat('~').concat($(this).val());						});
			$(".discount").each(function(){			discount=discount.concat('~').concat($(this).val());						});
			$(".price").each(function(){			price=price.concat('~').concat($(this).val());						});
			
			$(".total_amount").each(function(){		total_amount=total_amount.concat('~').concat($(this).val());		});
			$(".itemsgst").each(function(){			itemsgst=itemsgst.concat('~').concat($(this).val());				});
			$(".itemcgst").each(function(){			itemcgst=itemcgst.concat('~').concat($(this).val());				});
			$(".itemigst").each(function(){			itemigst=itemigst.concat('~').concat($(this).val());				});
			$(".itemgstrs").each(function(){		itemgstrs=itemgstrs.concat('~').concat($(this).val());				});
			$(".notrepeat").each(function(){		notrepeat=notrepeat.concat('~').concat($(this).val());				});
			<!---------------------------------------------------row-------------------------------->
			
			var total_old=$('#total_old').val();
			var dis_per=$('#dis_per').val();
			var dis_amt=$('#dis_amt').val();
			var total=$('#total').val();
			var ffc_charge=$('#ffc_charge').val();
			var ffc_gst_per=$('#ffc_gst_per').val();
			var ffc_gst_amt=$('#ffc_gst_amt').val();
			var ffc_amt=$('#ffc_amt').val();
			var gst_type=$('#gst_type').val();
			var gstcharge=$('#gstcharge').val();
			var sgst_total=$('#sgst_total').val() || '0.00';
			var cgst_total=$('#cgst_total').val() || '0.00';
			var igst_total=$('#igst_total').val() || '0.00';
			var roundoff=$('#roundoff').val();
			var amount_weight_sum=$('#amount_weight_sum').val();
			var grandtotal=$('#grandtotal').val();
			var remarks=$('#remarks').val();
			var status=$('#status').val() || 'Active';

			var ext_weight_bridge=$('#ext_weight_bridge').val();
			var int_weight_bridge=$('#int_weight_bridge').val();
			var diff_weight_bridge=$('#diff_weight_bridge').val();
			var coil_wise_details=$('#coil_wise_details').val();

			

			
			
			if (!jQuery("#chk").is(":checked")) {
				fun_message('warning','Warning','Select Checkbox','toast-bottom-right');
				return false;
			}
			
			//-------------------------------save
			  $('#wait').show();
			 $('#po_invoice_save').hide();
			  setTimeout(function() {
					  jQuery.post("<?php echo base_url().'index.php/Po/add_invoice_save';?>", 
							  {
									id:id,
									invoice_no:invoice_no,
									status:status,
									old_entry_date:old_entry_date,
									old_invoice_no:old_invoice_no,
									product_invoice_save_date:product_invoice_save_date,
									supplier_id:supplier_id,
									type:type,
									raw_material_from:raw_material_from,
									invoice_no:invoice_no,
									invoice_date:invoice_date,
									due_date:due_date,
									transport_mode:transport_mode,
									vehicle_no:vehicle_no,
									gate_pass_no:gate_pass_no,
									eway_bill_no:eway_bill_no,
									lr_no:lr_no,
									po_ref_no:po_ref_no,
									same_company:same_company,
									details_id:details_id,
									oldqty:oldqty,
									oldamt:oldamt,
									oldlot:oldlot,
									oldgrade:oldgrade,
									oldpoid:oldpoid,
									oldqc:oldqc,
									oldproduct:oldproduct,
									oldpkg:oldpkg,
									poid:poid,
									goods:goods,
									totalqty:totalqty,
									recqty:recqty,
									remqty:remqty,
									amount_weight:amount_weight,
									unitname:unitname,
									hsn:hsn,
									package:package,
									prePrice:prePrice,
									discount:discount,
									price:price,
									total_amount:total_amount,
									itemsgst:itemsgst,
									itemcgst:itemcgst,
									itemigst:itemigst,
									itemgstrs:itemgstrs,
									notrepeat:notrepeat,
									total_old:total_old,
								  	dis_per:dis_per,
								  	dis_amt:dis_amt,
									total:total,
									ffc_charge:ffc_charge,
									ffc_gst_per:ffc_gst_per,
									ffc_gst_amt:ffc_gst_amt,
									ffc_amt:ffc_amt,
									gst_type:gst_type,
									gstcharge:gstcharge,
									sgst_total:sgst_total,
									cgst_total:cgst_total,
									igst_total:igst_total,
									roundoff:roundoff,
									amount_weight_sum:amount_weight_sum,
									grandtotal:grandtotal,
									remarks:remarks,
									ext_weight_bridge:ext_weight_bridge,
									int_weight_bridge:int_weight_bridge,
									diff_weight_bridge:diff_weight_bridge,
									coil_wise_details:coil_wise_details,
								 
							}, 
							  function(data, textStatus)
							  {	
									if(data=='Save')
									{
											if (typeof window.erpClearFormDraft === 'function') window.erpClearFormDraft();
											//fun_message('success',data,'Save Successfully','toast-bottom-right');
											fun_message_popup('success','Save Successfully','','btn btn-lg btn-success','');
											showPage(url);
									}
									else if(data=='Update')
									{
											if (typeof window.erpClearFormDraft === 'function') window.erpClearFormDraft();
											//fun_message('success',data,'Updated Successfully','toast-bottom-right');
											fun_message_popup('success','Updated Successfully','','btn btn-lg btn-success','');
											showPage(url);
									}
									else
									{
											fun_message('error','Error',data,'toast-bottom-right');
									}
									$('#wait').hide();
									$('#po_invoice_save').show();
								
								
								 
								});
					});
			 //-------------------------------save
		});




		
	window.setInvProductTypeTab = function(btn, pt) {
		$('.inv-pt-tab').removeClass('active');
		$(btn).addClass('active');
		$('#inv_filter_product_type').val(pt);
		runPoInvoiceSearch();
	};

	//-----------------------------------------------search
	function runPoInvoiceSearch() {
		var search_date1=$('#search_date1').val() || '';
		var search_date2=$('#search_date2').val() || '';
		var supplier=$('#supplier').val() || '';
		var product_type=$('#inv_filter_product_type').val() || '';
		var product_id=$('#inv_filter_product').val() || '';
		var product_text=$.trim($('#inv_filter_product_text').val() || '');
		var invoice_no=$.trim($('#invoice_no').val() || '');
		var gate_pass=$.trim($('#gate_pass').val() || '');
		var bill_type=$('#inv_filter_type').val() || '';
		var status=$('#inv_filter_status').val() || 'Active';
		var search1=1;
		$('.loader').show();
		setTimeout(function() {
			jQuery.post("<?php echo base_url().'index.php/Po/invoice_list';?>", 
			{
				search_date1:search_date1,
				search_date2:search_date2,
				supplier:supplier,
				product_type:product_type,
				product_id:product_id,
				product_text:product_text,
				invoice_no:invoice_no,
				gate_pass:gate_pass,
				bill_type:bill_type,
				status:status,
				search1:search1,
			}, 
			function(data, textStatus)
			{	
				$('#table_show').html(data);
				$('.loader').hide();
			});
		});
	}

	$('#po_invoice_search').off('click').on('click', function(){
		runPoInvoiceSearch();
	});

	$('#po_invoice_reset').off('click').on('click', function(){
		$('#search_date1').val('');
		$('#search_date2').val('');
		$('#supplier').val('');
		$('#inv_filter_product_type').val('');
		$('.inv-pt-tab').removeClass('active');
		$('.inv-pt-tab[data-pt=""]').addClass('active');
		$('#inv_filter_product').val('');
		$('#inv_filter_product_text').val('');
		$('#invoice_no').val('');
		$('#gate_pass').val('');
		$('#inv_filter_type').val('');
		$('#inv_filter_status').val('Active');
		runPoInvoiceSearch();
	});

	$('#invoice_no, #gate_pass, #inv_filter_product_text').off('keydown.invSearch').on('keydown.invSearch', function(e) {
		if (e.key === 'Enter' || e.which === 13) {
			e.preventDefault();
			runPoInvoiceSearch();
		}
	});

	$(document).off('click.invExpandAll', '#inv_toggle_all_items').on('click.invExpandAll', '#inv_toggle_all_items', function() {
		var $btn = $(this);
		var isExpanded = $btn.attr('data-expanded') === '1';
		if (isExpanded) {
			$('.inv-items-detail-row').hide();
			$('.inv-items-toggle-btn').removeClass('active').find('.toggle-arrow').text('▾');
			$btn.attr('data-expanded', '0').text('Expand All Items');
		} else {
			$('.inv-items-detail-row').show();
			$('.inv-items-toggle-btn').addClass('active').find('.toggle-arrow').text('▴');
			$btn.attr('data-expanded', '1').text('Collapse All Items');
		}
	});//search close


	//-----------------------------------------------search
	$('#po_invoice_product_search').click(function(){
		var search_date1=$('#search_date1').val();
		var search_date2=$('#search_date2').val();
		var supplier=$('#supplier').val();
		var product=$('#name_').val();
		var search1=1;
		//-------------------------------getting gst type
		$('.loader').show();
		setTimeout(function() {
			jQuery.post("<?php echo base_url().'index.php/Po/invoice_list_product';?>", 
			{
				search_date1:search_date1,
				search_date2:search_date2,
				supplier:supplier,
				product:product,
				search1:search1,
			}, 
			function(data, textStatus)
			{	
				//alert(data);
				$('#table_show').html(data);
				$('.loader').hide();
			});
		});
	});//search close



	
	//-----------------------------------------------search
	$('#po_invoice_rod_search').click(function(){
		var search_date1=$('#search_date1').val();
		var search_date2=$('#search_date2').val();
		var supplier=$('#supplier').val();
		var product=$('#name_').val();
		var issue=$('#issue').val();
		
		var search1=1;
		//-------------------------------getting gst type
		$('.loader').show();
		setTimeout(function() {
			jQuery.post("<?php echo base_url().'index.php/Po/invoice_list_product_for_rod';?>", 
			{
				search_date1:search_date1,
				search_date2:search_date2,
				supplier:supplier,
				product:product,
				issue:issue,
				search1:search1,
			}, 
			function(data, textStatus)
			{	
				//alert(data);
				$('#table_show').html(data);
				$('.loader').hide();
			});
		});
	});//search close







});//Document 









































//---------------------------------------------------------INVOICE
function updateInvoiceDueDate()
{
	var invDateStr = $.trim($('#invoice_date').val() || '');
	var creditDays = parseInt($('#inv_supplier_info_bar').attr('data-credit-days'), 10) || 0;
	if (!invDateStr || creditDays <= 0) return;
	var parts = invDateStr.split('-');
	if (parts.length !== 3) return;
	var dt = new Date(parseInt(parts[2], 10), parseInt(parts[1], 10) - 1, parseInt(parts[0], 10));
	if (isNaN(dt.getTime())) return;
	dt.setDate(dt.getDate() + creditDays);
	var dd = ('0' + dt.getDate()).slice(-2);
	var mm = ('0' + (dt.getMonth() + 1)).slice(-2);
	var yyyy = dt.getFullYear();
	$('#due_date').val(dd + '-' + mm + '-' + yyyy);
}

function direct_invoice_product_callback(id_no, product_id)
{
	var supplier_id = $('#supplier_id').val() || 0;
	jQuery.post("<?php echo base_url().'index.php/Po/get_product_last_purchase_details';?>",
	{
		product_id: product_id,
		supplier_id: supplier_id
	},
	function(data) {
		var parts = data.split("~");
		if (parts.length > 2) {
			if (parts[0]) $('#unitname_' + id_no).val(parts[0]);
			if (parts[1] !== '') $('#prePrice_' + id_no).val(parts[1]);
			if (parts[3] !== '') $('#hsn_' + id_no).val(parts[3]);
			if (parts[5] !== '') $('#discount_' + id_no).val(parts[5]);
			if (parts[6] !== '') $('#price_' + id_no).val(parts[6]);
			$('#itemsgst_' + id_no).val(parts[7] || '0');
			$('#itemcgst_' + id_no).val(parts[8] || '0');
			$('#itemigst_' + id_no).val(parts[9] || '0');
			fun_invoice_price('net_' + id_no);
		}
	});
}

function fun_invoice_ffc_gst()
{
	var ffc_charge = parseFloat($('#ffc_charge').val()) || 0;
	var ffc_per = parseFloat($('#ffc_gst_per').val()) || 0;
	var ffc_gst = (ffc_charge * ffc_per) / 100;
	$('#ffc_gst_amt').val(ffc_gst.toFixed(2));
	$('#ffc_amt').val((ffc_charge + ffc_gst).toFixed(2));
	fun_invoice_grand_total();
}

function fun_gst_type_and_po_product_invoice_entry(supplier_id)
{
	if (!supplier_id) {
		$('#gst_type').val('');
		$('#inv_supplier_info_bar').hide().attr('data-credit-days', 0);
		return;
	}
	//gst type & supplier info bar
	jQuery.post("<?php echo base_url().'index.php/Supplier/get_supplier_basic_details';?>", 
	{
		id:supplier_id,
	}, 
	function(data, textStatus)
	{	
		var out = data.split("~");
		$('#gst_type').val(out[0] || '');
		if (out[3] && !$('#transport_mode').val()) {
			$('#transport_mode').val(out[3]);
		}
		if ($('#inv_supplier_info_bar').length) {
			$('#inv_sup_gst').text(out[4] ? out[4] : 'N/A');
			$('#inv_sup_gst_reg').text(out[5] ? out[5] : 'Regular');
			$('#inv_sup_tax_type').text(out[0] ? out[0] : '-');
			var locParts = [];
			if (out[12]) locParts.push(out[12]);
			if (out[6]) locParts.push(out[6]);
			$('#inv_sup_loc').text(locParts.length ? locParts.join(', ') : '-');
			var cdays = (out[10] && parseInt(out[10], 10) > 0) ? parseInt(out[10], 10) : 0;
			$('#inv_sup_credit').text(cdays + ' Days');
			$('#inv_supplier_info_bar').attr('data-credit-days', cdays).show();
			if (cdays > 0) updateInvoiceDueDate();
		}
	});
	

	//get product list form po (for PO-based invoice entry)
	jQuery.post("<?php echo base_url().'index.php/Po/get_product_form_po_details_with_supplier_id';?>", 
	{
		id:supplier_id,
	}, 
	function(data, textStatus)
	{	
		$('select.goods').html(data);
	});
}//function close



function get_po_no_form_supplier_and_product_invoice_entry(id)
{
	var id2 = id.split("_");
	var id_no=id2[1];
	//product
	var goods_id = "#goods_".concat(id_no);
	var goods_val=$(goods_id).val();
	
	var supplier_id=$('#supplier_id').val();
	if(supplier_id=='')
	{
		fun_message('warning','Warning','Select Supplier','toast-bottom-right');
		$('#supplier_id').focus();
		$(goods_id).val('');
		return false;
	}
	
	//po no selectbox
	var poid = "#poid_".concat(id_no);
	if (!goods_val) {
		$(poid).html('<option value="">Select</option>');
		$("#totalqty_" + id_no).val('');
		$("#recqty_" + id_no).val('');
		$("#remqty_" + id_no).val('');
		$("#net_" + id_no).val('');
		$("#price_" + id_no).val('');
		$("#amount_" + id_no).val('');
		$("#itemsgst_" + id_no).val('');
		$("#itemcgst_" + id_no).val('');
		$("#itemigst_" + id_no).val('');
		$("#itemgstrs_" + id_no).val('');
		fun_invoice_net_total();
		fun_invoice_net_weight();
		return;
	}
		
	$('.loader').show();
	setTimeout(function() {
	jQuery.post("<?php echo base_url().'index.php/Po/get_pono_form_po_details_with_supplier_id_and_product_id';?>", 
			{
				supplier_id:supplier_id,
				product_id:goods_val,
			}, 
			
			function(data, textStatus)
			{	
				$(poid).html(data);
				$('.loader').hide();
			});
	});
			 
}//function close



//--------------------------------------------po details
function fun_po_details(id)
{
	var id2 = id.split("_");
	var id_no=id2[1];
	
	//po row details
	var poid_id = "#poid_".concat(id_no);
	var poid_details_id=$(poid_id).val();
	
	var totalqty = "#totalqty_".concat(id_no);  
	var recqty = "#recqty_".concat(id_no);
	var remqty = "#remqty_".concat(id_no);
	var net_el = "#net_".concat(id_no);
	var unitname = "#unitname_".concat(id_no);
	var hsn = "#hsn_".concat(id_no);
	var price = "#price_".concat(id_no);
	var itemsgst = "#itemsgst_".concat(id_no);
	var itemcgst = "#itemcgst_".concat(id_no);
	var itemigst = "#itemigst_".concat(id_no);

	if (!poid_details_id) {
		$(totalqty).val('');
		$(recqty).val('');
		$(remqty).val('');
		$(net_el).val('');
		$(price).val('');
		$("#amount_" + id_no).val('');
		$(itemsgst).val('');
		$(itemcgst).val('');
		$(itemigst).val('');
		$("#itemgstrs_" + id_no).val('');
		fun_invoice_net_total();
		fun_invoice_net_weight();
		return;
	}
	
	$('.loader').show();
	setTimeout(function() {
		jQuery.post("<?php echo base_url().'index.php/Po/get_po_details';?>", 
		{
			poid_details_id:poid_details_id,
		}, 
		
		function(data, textStatus)
		{	
			var data2 = $.trim(data).split("~");
			if (data2.length >= 9) {
				$(totalqty).val(data2[0]);
				$(recqty).val(data2[1]);
				$(remqty).val(data2[2]);
				$(net_el).val(data2[2]);
				
				$(unitname).val(data2[3]);
				$(hsn).val(data2[4]);
				$(price).val(data2[5]);
				
				$(itemsgst).val(data2[6]);
				$(itemcgst).val(data2[7]);
				$(itemigst).val(data2[8]);
				
				fun_invoice_price('net_' + id_no);
			}
			
			$('.loader').hide();
		});
	});

}//fucntion close





function fun_invoice_price(id)
{
	
	var id2 = id.split("_");
	var id_no=id2[1]
	
	//--------------------------------------------------net weight or qty
	var net_weight_val=$(`#net_${id_no}`).val();
	
	//-------------------------------------------------- price
	var prePrice_input = $(`#prePrice_${id_no}`);
	var price_id_val;
	if (prePrice_input.length > 0) {
		var prePrice_id_val = prePrice_input.val() || 0;
		var discount_id_val = $(`#discount_${id_no}`).val() || 0;
		price_id_val = (+prePrice_id_val - ((+prePrice_id_val) * ((+discount_id_val) / 100))).toFixed(2);
		$(`#price_${id_no}`).val(price_id_val);
	} else {
		price_id_val = $(`#price_${id_no}`).val() || 0;
	}
	
	//-------------------------------------------------- amount
	var amount_val = ((+net_weight_val)*(+price_id_val)).toFixed(2);
	$(`#amount_${id_no}`).val(amount_val);
	


	fun_invoice_gst(id);
	fun_invoice_net_weight();
}


function fun_invoice_gst(id)
{
	
	var id2 = id.split("_");
	var id_no=id2[1];
	
	var amount_id = "#amount_".concat(id_no);
	var amount_val=$(amount_id).val();
	
	
	//--------------------------------------------------sgst
	var itemsgst_id = "#itemsgst_".concat(id_no);
	var itemsgst_val=$(itemsgst_id).val();
	
	
	//--------------------------------------------------cgst
	var itemcgst_id = "#itemcgst_".concat(id_no);
	var itemcgst_val=$(itemcgst_id).val();
	
	//--------------------------------------------------sgst
	var itemigst_id = "#itemigst_".concat(id_no);
	var itemigst_val=$(itemigst_id).val();
	
	if(itemigst_val>0)//IGST
	{
		var per=((+amount_val)/100)*(+itemigst_val);
		var gst_amount=per.toFixed(2);
	}
	else
	{
		var per=((+amount_val)/100)*(+itemsgst_val);
		var sgst_amount=per.toFixed(2);
		
		var per=((+amount_val)/100)*(+itemcgst_val);
		var cgst_amount=per.toFixed(2);
		
		var gst_amount=(+sgst_amount)+(+cgst_amount);
		
	}
	
	
	//--------------------------------------------------gst amount
	var itemgstrs_id = "#itemgstrs_".concat(id_no);
	$(itemgstrs_id).val(gst_amount);
	
	fun_invoice_net_total();
}



//-----------------------------------------------total weight
function fun_invoice_net_weight()
{
	 		var i=1
			var amount_weight_sum=0;
			$(".amount_weight").each(function(){
            	
				if(this.value>0)
				{
					var val=this.value;
					amount_weight_sum=(+amount_weight_sum)+(+val);
					//alert(this.value);
				}
				i++;
			});
			//alert(amount_sum);
			var amount_weight_sum2=amount_weight_sum.toFixed(2)
			$("#amount_weight_sum").val(amount_weight_sum2);
			
			fun_invoice_grand_total();
			
}


//--------------------------------------------total amount
function fun_invoice_net_total()
{
	 		var i=1
			var amount_sum=0;
			$(".total_amount").each(function(){
            	
				if(this.value>0)
				{
					var val=this.value;
					amount_sum=(+amount_sum)+(+val);
					//alert(this.value);
				}
				i++;
			});
			//alert(amount_sum);
			var amount_sum2=amount_sum.toFixed(2)
			$("#total_old").val(amount_sum2);
			
			//-------------------------dis add
			fun_invoice_dis();
			//-------------------------dis add
			
				
			var amount_sum21=0;
			var sgst_sum=0;
			var cgst_sum=0;
			var igst_sum=0;
			if ($('.inv-item-row').length > 0) {
				$('.inv-item-row').each(function() {
					if ($(this).attr('id') === 'readrootjr' || $(this).css('display') === 'none') return;
					var rowAmt = parseFloat($(this).find('.total_amount').val()) || 0;
					var rowSgst = parseFloat($(this).find('.itemsgst').val()) || 0;
					var rowCgst = parseFloat($(this).find('.itemcgst').val()) || 0;
					var rowIgst = parseFloat($(this).find('.itemigst').val()) || 0;
					var rowGstRs = parseFloat($(this).find('.itemgstrs').val()) || 0;
					if (rowGstRs > 0) amount_sum21 += rowGstRs;
					if (rowAmt > 0) {
						if (rowIgst > 0) {
							igst_sum += (rowAmt * rowIgst) / 100;
						} else {
							sgst_sum += (rowAmt * rowSgst) / 100;
							cgst_sum += (rowAmt * rowCgst) / 100;
						}
					}
				});
				$("#sgst_total").val(sgst_sum.toFixed(2));
				$("#cgst_total").val(cgst_sum.toFixed(2));
				$("#igst_total").val(igst_sum.toFixed(2));
			} else {
				$(".itemgstrs").each(function(){
					if(this.value>0)
					{
						var val=this.value;
						amount_sum21=(+amount_sum21)+(+val);
					}
				});
			}
			var amount_sum22=amount_sum21.toFixed(2);
			$("#gstcharge").val(amount_sum22);
			
			
			fun_invoice_grand_total();
			
}

//---new discount
function fun_invoice_dis()
{
	var old_total=$("#total_old").val();
	var dis_per=$("#dis_per").val();
	
	var dis_amt=(dis_per/100)*old_total;
	var dis_amt=dis_amt.toFixed(2)
	$("#dis_amt").val(dis_amt);
	
	var dis_amt2=(+old_total)-(+dis_amt);
	var dis_amt2=dis_amt2.toFixed(2)
	$("#total").val(dis_amt2);
	
	fun_invoice_grand_total();
}
//---new discount

function fun_invoice_grand_total()
{
	var total=$("#total").val();
	var ffc_amt=$('#ffc_amt').val();
	var gstcharge=$("#gstcharge").val();
	var roundoff=$("#roundoff").val();
	
	var amount_sum3=(+total)+(+gstcharge)+(+ffc_amt);
	x=amount_sum3;
	int_part = Math.trunc(x); // returns 3
	var float_part = Number((x-int_part).toFixed(2)); // return 0.2
	
	if(float_part<0.50)
	{
		var roundoff_total=(+amount_sum3)-(+roundoff);
		
	}
	else
	{
		var roundoff_total=(+amount_sum3)+(+roundoff);
		//alert(float_part);
	}
	
	
	
	var roundoff_total2=roundoff_total.toFixed(2);
	$("#grandtotal").val(roundoff_total2);
}//function close


function fun_invoice_product_not_delete_msg()
{
	fun_message('warning','Warning','Not Able to delete. contact admin.','toast-bottom-right');
	return false;
}

function togglePoStatusItemsRow(btn) {
    var $btn = $(btn);
    var target = $btn.attr('data-target');
    var $row = $(target);
    if ($row.is(':visible')) {
        $row.hide();
        $btn.removeClass('active').find('.toggle-arrow').text('▾');
    } else {
        $row.show();
        $btn.addClass('active').find('.toggle-arrow').text('▴');
    }
}

function toggleInvoiceItemsRow(btn) {
    var $btn = $(btn);
    var target = $btn.attr('data-target');
    var $row = $(target);
    if ($row.is(':visible')) {
        $row.hide();
        $btn.removeClass('active').find('.toggle-arrow').text('▾');
    } else {
        $row.show();
        $btn.addClass('active').find('.toggle-arrow').text('▴');
    }
}

function fun_cancel_purchase_invoice(invoice_id) {
    if (confirm("Are you sure you want to cancel this purchase invoice?")) {
        $('.loader').show();
        jQuery.post("<?php echo base_url().'index.php/Ajex/invoice_delete1';?>", 
        {
            dispatch_id: invoice_id,
            action_type: 'Cancel'
        }, 
        function(data) {
            $('.loader').hide();
            if (data.trim() === 'Save') {
                fun_message_popup('success', 'Invoice Cancelled Successfully', '', 'btn btn-lg btn-success', '');
                if (jQuery('#po_invoice_search').length) {
                    jQuery('#po_invoice_search').click();
                } else {
                    location.reload();
                }
            } else {
                fun_message('error', 'Error', data, 'toast-bottom-right');
            }
        });
    }
}

</script>
  
  
  
