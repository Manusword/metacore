<script>


	//-----------stock finish / dispatch entry
	function getAllWdCoils()
	{
		var productid=$('#goods_').val();
		var dept=$('#dept').val();
		var grade=$('#grade').val();
		var dia=$('#dia').val();
		var oil=$('#oil').val();
		
		var search1='1';
		$('#wait').show();
		$('#dis_output').html('please wait...');
		jQuery.post("<?php echo base_url().'index.php/Qc/getAllWdCoils';?>", 
			{
				productid:productid,
				dept:dept,
				grade:grade,
				dia:dia,
				oil:oil,
				search1:search1,
			}, 
			function(data, textStatus)
			{	
				$('#dis_output').html(data);
				$('#wait').hide();
				//getAllWdCoilsList(productid,grade,dia);
			});
			
			
	}//function close

	function getAllWdCoilsList()
	{
		var productid=$('#goods_').val();
		var dept=$('#dept').val();
		var grade=$('#grade').val();
		var dia=$('#dia').val();
		let search1='1';
		$('#wait').show();
		$('#dis_output2').html('please wait...');
		jQuery.post("<?php echo base_url().'index.php/Qc/getAllWdCoilsList';?>", 
			{
				productid:productid,
				grade:grade,
				dia:dia,
				search1:search1,
			}, 
			function(data, textStatus)
			{	
				$('#dis_output2').html(data);
				$('#wait').hide();
			});
	}//function close

	
	function stockDelete(stockid)
	{
		if (confirm("Confirm to Delete!") == true) {
			let search1='1';
			$('#wait').show();
			jQuery.post("<?php echo base_url().'index.php/Store/stockDelete';?>", 
				{
					stockid:stockid,
					search1:search1,
				}, 
				function(data, textStatus)
				{	
					alert(data + ', '+ 'Reload to see change');
					$('#wait').hide();
				});
		} 
	}//function close






$(function () {
	$( "#entry_date" ).datepicker({
       dateFormat: 'dd-mm-yy',
	   maxDate: -0,
	});
	
	$( "#search_date1" ).datepicker({
       dateFormat: 'dd-mm-yy',
    });


	$( "#search_date2" ).datepicker({
       dateFormat: 'dd-mm-yy',
	});
	
});



function fun_update_stock_row(id)
{
	var id2 = id.split("_");
	var id_no=id2[1];
	var productid_id = "#productid_".concat(id_no);var productid_id = $(productid_id).val();
	var totalgrade_id = "#totalgrade_".concat(id_no);var totalgrade_val = $(totalgrade_id).val();
	var totalqty_id = "#totalqty_".concat(id_no);var totalqty_val = $(totalqty_id).val();
	var totalcost_id = "#totalcost_".concat(id_no);var totalcost_val = $(totalcost_id).val();
	var totalpkg_id = "#totalpkg_".concat(id_no);var totalpkg_val = $(totalpkg_id).val();
	var status_id = "#status_".concat(id_no);var status_val = $(status_id).val();

	var fullrowid_id = "#fullrowid_".concat(id_no);

	jQuery.post("<?php echo base_url().'index.php/Store/stock_update_direct_save';?>", 
	{
		productid_id:productid_id,
		totalgrade_val:totalgrade_val,
		totalqty_val:totalqty_val,
		totalcost_val:totalcost_val,
		totalpkg_val:totalpkg_val,
		status_val:status_val,
	}, 
	function(data, textStatus)
	{	
		//alert(data);
		if(data == "Save")
		{
			$(fullrowid_id).css('backgroundColor', '#92d1a3');
		}
		else
		{
			$(fullrowid_id).css('backgroundColor', '#b88482');
			alert(data);
		}
		
	});//query
}//function close




$(document).ready(function(e) {
    // Load categories based on selected Product Type
    function loadCategoriesByProductType(productType, selectCategoryId) {
        var $select = $('#product_cat');
        if (!productType) {
            $select.html('<option value="">Select Product Type first</option>');
            return;
        }

        $select.html('<option value="">Loading categories...</option>');

        jQuery.post(
            "<?php echo base_url().'index.php/Product/get_categories_by_type';?>",
            {
                product_type: productType,
                selected_cat_id: selectCategoryId || ''
            },
            function(res) {
                if (typeof res === 'string') {
                    try { res = JSON.parse(res); } catch (err) { res = { status: 'error', categories: [] }; }
                }

                $select.empty();
                var list = (res && res.categories) ? res.categories : [];
                if (list.length === 0) {
                    $select.append($('<option></option>').val('').text('No category found (click + to add)'));
                    return;
                }

                $select.append($('<option></option>').val('').text('Select'));
                $.each(list, function(idx, cat) {
                    var $opt = $('<option></option>').val(cat.category_id).text(cat.name);
                    if (selectCategoryId && String(cat.category_id) === String(selectCategoryId)) {
                        $opt.prop('selected', true);
                    }
                    $select.append($opt);
                });
            }
        ).fail(function() {
            $select.html('<option value="">Unable to load categories</option>');
            fun_message('error', 'Error', 'Failed to load categories for selected product type.', 'toast-bottom-right');
        });
    }

    $('#product_type').off('change.catFilter').on('change.catFilter', function() {
        var selectedType = $(this).val();
        loadCategoriesByProductType(selectedType, '');
    });

    // Quick Add Category Modal (move to body to prevent backdrop stacking issues inside AJAX-loaded views)
    if ($('#addCategoryModal').length) {
        $('body > #addCategoryModal').remove();
        $('#addCategoryModal').appendTo('body');
    }

    $('#open_add_category_modal').off('click').on('click', function() {
        var currentProductType = $('#product_type').val() || '';
        $('#new_category_product_type').val(currentProductType);
        $('#new_category_name').val('');
        $('#new_category_short_name').val('');
        $('#addCategoryModal').modal('show');
    });

    $('#addCategoryModal').off('shown.bs.modal').on('shown.bs.modal', function() {
        if (!$('#new_category_product_type').val()) {
            $('#new_category_product_type').trigger('focus');
        } else {
            $('#new_category_name').trigger('focus');
        }
    });

    $('#new_category_name, #new_category_short_name').off('keydown').on('keydown', function(e) {
        if (e.key === 'Enter' || e.which === 13) {
            e.preventDefault();
            $('#save_new_category_btn').trigger('click');
        }
    });

    $('#save_new_category_btn').off('click').on('click', function() {
        var $btn = $(this);
        var catProductType = $.trim($('#new_category_product_type').val());
        var catName = $.trim($('#new_category_name').val());
        var shortName = $.trim($('#new_category_short_name').val());

        if (catProductType === '') {
            $('#new_category_product_type').focus();
            fun_message('warning', 'Warning', 'Select Product Type', 'toast-bottom-right');
            return false;
        }

        if (catName === '') {
            $('#new_category_name').focus();
            fun_message('warning', 'Warning', 'Enter Category Name', 'toast-bottom-right');
            return false;
        }

        $btn.prop('disabled', true).text('Saving...');

        jQuery.post(
            "<?php echo base_url().'index.php/Product/save_category';?>",
            {
                product_type: catProductType,
                name: catName,
                short_name: shortName
            },
            function(res) {
                if (typeof res === 'string') {
                    try { res = JSON.parse(res); } catch (err) { res = { status: 'error', message: res }; }
                }

                if (res && (res.status === 'success' || res.status === 'exists')) {
                    var savedType = res.product_type || catProductType;
                    var $mainType = $('#product_type');
                    var $select = $('#product_cat');

                    if ($mainType.val() !== savedType) {
                        $mainType.val(savedType);
                        loadCategoriesByProductType(savedType, res.category_id);
                    } else if (res.status === 'success') {
                        // Replace empty-state placeholder if present
                        if ($select.find('option').length === 1 && $select.find('option:first').val() === '') {
                            $select.find('option:first').text('Select');
                        }
                        var newOption = $('<option></option>').val(res.category_id).text(res.name);
                        var inserted = false;

                        $select.find('option').each(function() {
                            var optVal = $(this).val();
                            if (optVal !== '' && $(this).text().trim().toLowerCase() > res.name.toLowerCase()) {
                                newOption.insertBefore($(this));
                                inserted = true;
                                return false;
                            }
                        });
                        if (!inserted) {
                            $select.append(newOption);
                        }
                        $select.val(res.category_id).trigger('change');
                    } else {
                        $select.val(res.category_id).trigger('change');
                    }

                    $('#addCategoryModal').modal('hide');
                    if (res.status === 'success') {
                        fun_message('success', 'Saved', res.message || 'Category added successfully.', 'toast-bottom-right');
                    } else {
                        fun_message('warning', 'Already Exists', res.message || 'Category already exists and has been selected.', 'toast-bottom-right');
                    }
                } else {
                    fun_message('error', 'Error', (res && res.message) ? res.message : 'Unable to save category.', 'toast-bottom-right');
                    $('#new_category_name').focus();
                }
            }
        ).fail(function() {
            fun_message('error', 'Error', 'Request failed. Please try again.', 'toast-bottom-right');
        }).always(function() {
            $btn.prop('disabled', false).text('Save Category');
        });
    });

    $('#product_save').click(function(){
	 	
			var url=$('#url').val();
			var id=$('#id').val();
			
			var product_type=$('#product_type').val();if(product_type==''){$('#product_type').focus();fun_message('warning','Warning','Select Product Type','toast-bottom-right');return false;}
			var product_cat=$('#product_cat').val();if(product_cat==''){$('#product_cat').focus();fun_message('warning','Warning','Select Category','toast-bottom-right');return false;}
			var name=$('#productname_').val();if(name==''){$('#productname_').focus();fun_message('warning','Warning','Enter Name','toast-bottom-right');return false;}
			var details=$('#details').val();
		
			var no_of_days=$('#no_of_days').val();if(no_of_days==''){$('#no_of_days').focus();fun_message('warning','Warning','Enter No of Days For Min Level','toast-bottom-right'); return false;}
			var economic=$('#economic').val();if(economic==''){$('#economic').focus(); fun_message('warning','Warning','Enter Min Level','toast-bottom-right');return false;}
			var reorder=$('#reorder').val();if(reorder==''){$('#reorder').focus();fun_message('warning','Warning','Enter Reorder Level','toast-bottom-right');return false;}
			var max_level=$('#max_level').val();if(max_level==''){$('#max_level').focus();fun_message('warning','Warning','Enter Max Level','toast-bottom-right'); return false;}
			
			var unit1=$('#unit1').val();if(unit1==''){$('#unit1').focus(); fun_message('warning','Warning','Select Unit','toast-bottom-right');return false;}
			var size=$('#size').val();

			var is_repeated=$('#is_repeated').val();if(is_repeated==''){$('#is_repeated').focus(); fun_message('warning','Warning','Select is_repeated','toast-bottom-right'); return false;}
			var hsn_code=$('#hsn_code').val();
			var brand=$('#brand').val();
			var purchase_rate=$('#purchase_rate').val();
			var sales_rate=$('#sales_rate').val();
			var cgst=$('#cgst').val();
			var sgst=$('#sgst').val();
			var igst=$('#igst').val();
			var active=$('#active').val();
			
			 
			
			//-------------------------------save
			  $('#wait').show();
			  $('#product_save').hide();
			  setTimeout(function() {
					  jQuery.post("<?php echo base_url().'index.php/Product/save';?>", 
							  {
								  id:id,
								  product_cat:product_cat,
								  name:name,
								  
								  details:details,
								  
								  no_of_days:no_of_days,
								  economic:economic,
								  reorder:reorder,
								  max_level:max_level,
								  
								  size:size,
								  is_repeated:is_repeated,
								  product_type:product_type,
								  hsn_code:hsn_code,
								  brand:brand,
								  purchase_rate:purchase_rate,
								  sales_rate:sales_rate,
								  cgst:cgst,
								  sgst:sgst,
								  igst:igst,
								  
								  unit1:unit1,
								  active:active,
								 
							}, 
							  function(data, textStatus)
							  {	
									if(data=='Save')
									{
										fun_message('success',data,'Save Successfully','toast-bottom-right');
										// showPage(url);
										$('#productname_').val('');
										$('#details').val('');
										//$('#no_of_days').val('');
										//$('#economic').val('');
										//$('#reorder').val('');
										//$('#max_level').val('');
									}
									else if(data=='Update')
									{
										fun_message('success',data,'Updated Successfully','toast-bottom-right');
										showPage(url);
									}
									else
									{
										fun_message('error','Error',data,'toast-bottom-right');
									}
									$('#wait').hide();
									$('#product_save').show();
								  
								  
							  });
						
							  
				   });
			 //-------------------------------save
			
		});






	//-----------------------------------------------search
 	function runProductListSearch() {
		var product_type = $('#filter_product_type').val() || '';
		var cat = $('#cat').val() || '';
		var status = $('#filter_status').val() || '';
		var product_id = $('#name_').val() || '';
		var search_text = product_id ? '' : $.trim($('#name2_').val() || '');
		var search1 = 1;
		
		$('.loader').show();
		setTimeout(function() {
				jQuery.post("<?php echo base_url().'index.php/Product/list';?>", 
				{
					product_type: product_type,
					product_id: product_id,
					search_text: search_text,
					cat: cat,
					status: status,
					search1: search1,
				}, 
				function(data, textStatus)
				{	
					$('#table_show').html(data);
					$('.loader').hide();
				});//query
		});//loader
	}

 	$('#product_search').off('click').on('click', function(){
		runProductListSearch();
	});

	$('#name2_').off('input.clearProdId keydown.prodSearch').on('input.clearProdId', function() {
		if ($.trim($(this).val()) === '') {
			$('#name_').val('');
		}
	}).on('keydown.prodSearch', function(e) {
		if (e.key === 'Enter' || e.which === 13) {
			e.preventDefault();
			runProductListSearch();
		}
	});

	$('#filter_product_type').off('change.filterCatList').on('change.filterCatList', function() {
		var selectedType = $(this).val();
		var $catSelect = $('#cat');
		$catSelect.val('');
		$catSelect.find('option').each(function() {
			var optType = $(this).data('product-type');
			if ($(this).val() === '' || !selectedType || optType === selectedType) {
				$(this).show();
			} else {
				$(this).hide();
			}
		});
	});

	$('#product_search_reset').off('click').on('click', function() {
		$('#filter_product_type').val('').trigger('change');
		$('#cat').val('');
		$('#filter_status').val('');
		$('#name2_').val('');
		$('#name_').val('');
		runProductListSearch();
	});//search close







	//-----------------------------------------------store stock search
	function runStoreStockSearch() {
		var product_type = $('#st_product_type').val() || '';
		var cat = $('#cat').val() || '';
		var product_id = $('#st_product_select').length && $('#st_product_select').val() ? $('#st_product_select').val() : ($('#name_').val() || '');
		var search_text = product_id ? '' : $.trim($('#name2_').val() || '');
		var stock_status = $('#st_stock_status').val() || '';
		var search1 = 1;

		$('.loader').show();
		setTimeout(function() {
			jQuery.post("<?php echo base_url().'index.php/Store/list_stock';?>",
			{
				product_type: product_type,
				cat: cat,
				product_id: product_id,
				search_text: search_text,
				stock_status: stock_status,
				search1: search1
			},
			function(data, textStatus)
			{
				$('#table_show').html(data);
				$('.loader').hide();
			});
		});
	}

	window.quickFilterStoreStatus = function(statusVal) {
		$('#st_stock_status').val(statusVal);
		runStoreStockSearch();
	};

	window.toggleStoreLedgerRow = function(btn) {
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
	};

	window.setStoreProductTypeTab = function(btn, pt) {
		$('.st-pt-tab').removeClass('active');
		$(btn).addClass('active');
		$('#st_product_type').val(pt).trigger('change');
		runStoreStockSearch();
	};

	$('#store_product_search').off('click').on('click', function(){
		runStoreStockSearch();
	});

	$('#store_product_reset').off('click').on('click', function(){
		$('#st_product_type').val('').trigger('change');
		$('.st-pt-tab').removeClass('active');
		$('.st-pt-tab[data-pt=""]').addClass('active');
		$('#cat').val('');
		$('#st_product_select').val('');
		$('#name2_').val('');
		$('#name_').val('');
		$('#st_stock_status').val('');
		runStoreStockSearch();
	});

	$('#st_product_type').off('change.stCatFilter').on('change.stCatFilter', function() {
		var selectedType = $(this).val();
		$('.st-pt-tab').removeClass('active');
		$('.st-pt-tab[data-pt="' + selectedType + '"]').addClass('active');
		var $catSelect = $('#cat');
		$catSelect.val('');
		$catSelect.find('option').each(function() {
			var optType = $(this).data('product-type');
			if ($(this).val() === '' || !selectedType || optType === selectedType) {
				$(this).show();
			} else {
				$(this).hide();
			}
		});
	});

	$('#st_stock_status, #st_product_select').off('change.stAutoSearch').on('change.stAutoSearch', function() {
		if ($('#store_product_search').length) {
			runStoreStockSearch();
		}
	});

	$('#name2_').off('keydown.stEnter').on('keydown.stEnter', function(e) {
		if ((e.key === 'Enter' || e.which === 13) && $('#store_product_search').length) {
			e.preventDefault();
			runStoreStockSearch();
		}
	});

	$(document).off('click.stExpandAll', '#st_toggle_all_ledgers').on('click.stExpandAll', '#st_toggle_all_ledgers', function() {
		var $btn = $(this);
		var isExpanded = $btn.attr('data-expanded') === '1';
		if (isExpanded) {
			$('.st-detail-row').hide();
			$('.st-ledger-btn').removeClass('active').find('.toggle-arrow').text('▾');
			$btn.attr('data-expanded', '0').text('Expand All Ledgers');
		} else {
			$('.st-detail-row').show();
			$('.st-ledger-btn').addClass('active').find('.toggle-arrow').text('▴');
			$btn.attr('data-expanded', '1').text('Collapse All Ledgers');
		}
	});//search close




	//-----------------------------------------------search
	$('#store_product_update_search').click(function(){
	 	
		 var product_id=$('#name_').val();
		 var cat=$('#cat').val();
		 var search1=1;
		 
		 $('.loader').show();
		 setTimeout(function() {
				 jQuery.post("<?php echo base_url().'index.php/Store/list_stock_update';?>", 
				 {
					product_id:product_id,
					cat:cat,
					search1:search1,
				 }, 
				 function(data, textStatus)
				 {	
					//alert(data);
					$('#table_show').html(data);
					$('.loader').hide();
				 });//query
		 });//loader
	 });//search close









	 	//new stock issue
		$('#stock_issue_save').off('click.stockIssue').on('click.stockIssue', function(){
	 		
			var url=$('#url').val();
			var id=$('#id').val();
			var current_stage=$('#current_stage').val();
			
			var entry_date=$('#entry_date').val();if(entry_date==''){$('#entry_date').focus();fun_message('warning','Warning','Select Issue Date','toast-bottom-right');return false;}
			var dept=$('#dept').val();if(dept==''){$('#dept').focus();fun_message('warning','Warning','Select Department','toast-bottom-right');return false;}
			var mc_no=$('#mc_no').val();
			var purpose=$('#purpose').val() || '';
			var shift=$('#shift').val() || '';
			var work_order_no=$('#work_order_no').val() || '';

			var rowScope = $('#iss_items_container .iss-item-card');
			if (!rowScope.length) {
				rowScope = $('.goods2').closest('div');
			}

			//------------------------------------------------------------------product validation
			var bad_prod = null;
			var valid_item_count = 0;
			rowScope.each(function(){
				var card = $(this);
				if (card.attr('id') === 'readrootjr') return;
				var g2 = $.trim(card.find('.goods2').val() || '');
				var gid = $.trim(card.find('.goods').val() || '');
				var iqty = parseFloat(card.find('.issueqty').val()) || 0;
				if (g2.length > 0 && (gid === '' || gid === '0')) {
					bad_prod = card.find('.goods2');
					return false;
				}
				if (gid !== '' && gid !== '0' && iqty > 0) {
					valid_item_count++;
				}
			});
		
			if (bad_prod !== null) {
				fun_message('warning', 'Warning', 'Product not found. Please type and select from the dropdown list.', 'toast-bottom-right');
				bad_prod.focus();
				return false;
			}
			if (valid_item_count === 0) {
				fun_message('warning', 'Warning', 'Please add at least one product with Issue Qty greater than 0.', 'toast-bottom-right');
				return false;
			}
			//--------------------------------------------------------------------product
			
			//------------------------------------------------------------------stock validation
			var qty_err_card = null;
			var qty_err_msg = '';
			rowScope.each(function(){
				var card = $(this);
				if (card.attr('id') === 'readrootjr') return;
				var gid = $.trim(card.find('.goods').val() || '');
				if (gid === '' || gid === '0') return;
				var issue_val = parseFloat(card.find('.issueqty').val()) || 0;
				if (issue_val <= 0) return;
				var total_qty_str = (card.find('.totalqty').val() || '0.00').toString();
				var avail_qty = parseFloat(total_qty_str.split(' ')[0]) || 0;
				var cur_pid = String(card.find('.goods').val() || '');
				var old_pid = String(card.find('.oldproductid').val() || '');
				var cur_lot = String(card.find('.lotno').val() || '');
				var old_lot = String(card.find('.oldlotno').val() || '');
				var same_bucket = (old_pid !== '' && cur_pid === old_pid && (cur_lot === old_lot || ($('#issue_type').val() || '') !== 'RM'));
				var old_qty = same_bucket ? (parseFloat(card.find('.oldqty').val()) || 0) : 0;
				var max_allow = avail_qty + old_qty;
				if (issue_val > max_allow) {
					qty_err_card = card;
					var prod_name = card.find('.goods2').val() || 'Product';
					qty_err_msg = 'Cannot issue ' + issue_val + ' (available: ' + max_allow.toFixed(2) + ') for ' + prod_name;
					return false;
				}
			});
			
			if (qty_err_card !== null) {
				fun_message('warning', 'Warning', qty_err_msg, 'toast-bottom-right');
				qty_err_card.addClass('stock-exceed');
				qty_err_card.find('.issueqty').focus();
				return false;
			}
			//------------------------------------------------------------------stock validation
			
			var oldproductid_arr = [], oldlotno_arr = [], oldgrade_arr = [], oldqty_arr = [], oldamt_arr = [], oldpkg_arr = [];
			var detailsid_arr = [], goods_arr = [], goods2_arr = [], grade_arr = [], lotno_arr = [];
			var reqqty_arr = [], issueqty_arr = [], issuepkg_arr = [], pkgtype_arr = [], receivedby_arr = [], rowremrks_arr = [];

			rowScope.each(function(){
				var card = $(this);
				if (card.attr('id') === 'readrootjr') return;
				oldproductid_arr.push(card.find('.oldproductid').val() || '');
				oldlotno_arr.push(card.find('.oldlotno').val() || '');
				oldgrade_arr.push(card.find('.oldgrade').val() || '');
				oldqty_arr.push(card.find('.oldqty').val() || '0');
				oldamt_arr.push(card.find('.oldamt').val() || '0');
				oldpkg_arr.push(card.find('.oldpkg').val() || '0');
				detailsid_arr.push(card.find('.detailsid').val() || '');
				goods_arr.push(card.find('.goods').val() || '');
				goods2_arr.push((card.find('.goods2').val() || '').replace(/~/g, ' '));
				grade_arr.push(card.find('.grade').val() || '');
				lotno_arr.push(card.find('.lotno').val() || '');
				reqqty_arr.push(card.find('.reqqty').val() || '');
				issueqty_arr.push(card.find('.issueqty').val() || '');
				issuepkg_arr.push(card.find('.issuepkg').val() || '0');
				pkgtype_arr.push(card.find('.pkgtype').val() || 'Coil');
				var recVal = card.find('.receivedby').length ? (card.find('.receivedby').val() || '') : ($('#received_by_global').val() || '');
				receivedby_arr.push(recVal.replace(/~/g, ' '));
				rowremrks_arr.push((card.find('.rowremrks').val() || '').replace(/~/g, ' '));
			});
			
			var comment=$('#comment').val() || '';
			var indentor=$('#indentor').val();if(indentor==''){$('#indentor').focus();fun_message('warning','Warning','Enter Indentor','toast-bottom-right');return false;}
			var request_by=$('#request_by').val();if(request_by==''){$('#request_by').focus();fun_message('warning','Warning','Enter Requested By','toast-bottom-right');return false;}
			var issue_type=$('#issue_type').length ? ($('#issue_type').val() || '') : ($('input[name="issue_type"]:checked').val() || '');
			if(issue_type==''){$('#issue_type').focus();fun_message('warning','Warning','Select Issue Type','toast-bottom-right');return false;}
			
			//-------------------------------save								
			$('#wait').show();						
			$('#stock_issue_save').hide();						
			setTimeout(function() {						
					jQuery.post("<?php echo base_url().'index.php/Store/stock_issue_save';?>", 				
						{		
							id:id,	
							current_stage:current_stage,	
							entry_date:entry_date,	
							dept:dept,	
							mc_no:mc_no,
							purpose:purpose,
							shift:shift,
							work_order_no:work_order_no,
							comment:comment,	
							indentor:indentor,	
							request_by:request_by,	
							
							oldproductid:oldproductid_arr.join('~'),
							oldlotno:oldlotno_arr.join('~'),
							oldgrade:oldgrade_arr.join('~'),
							oldqty:oldqty_arr.join('~'),
							oldamt:oldamt_arr.join('~'),
							oldpkg:oldpkg_arr.join('~'),
							detailsid:detailsid_arr.join('~'),	
							goods:goods_arr.join('~'),	
							goods2:goods2_arr.join('~'),	
							grade:grade_arr.join('~'),	
							lotno:lotno_arr.join('~'),	
							reqqty:reqqty_arr.join('~'),
							issueqty:issueqty_arr.join('~'),
							issuepkg:issuepkg_arr.join('~'),
							pkgtype:pkgtype_arr.join('~'),
							receivedby:receivedby_arr.join('~'),
							rowremrks:rowremrks_arr.join('~'),
							issue_type:issue_type,
						}, 		
						function(data, textStatus)		
						{		
							var resp = $.trim(data);
							if(resp=='Save')
							{
								if (typeof window.erpClearFormDraft === 'function') window.erpClearFormDraft();
								fun_message('success',resp,'Issue Slip Saved Successfully','toast-bottom-right');
								showPage(url);
							}
							else if(resp=='Update')
							{
								if (typeof window.erpClearFormDraft === 'function') window.erpClearFormDraft();
								fun_message('success',resp,'Issue Slip Updated Successfully','toast-bottom-right');
								showPage(url);
							}
							else
							{
								fun_message('error','Error',resp,'toast-bottom-right');
							}
							$('#wait').hide();
							$('#stock_issue_save').show();	
						});		
			});					
		}); //-------------------------------save
 



		//-----------------------------------------------search
		$('#store_issue_search').off('click.issSearch').on('click.issSearch', function(){
			
			var search_date1=$('#search_date1').val();
			var search_date2=$('#search_date2').val();
			var issue_no=$('#issue_no').val();
			var issue_type=$('#issue_type').val();
			var purpose=$('#purpose').val();
			var shift=$('#shift').val();
			var dept=$('#dept').val();
			var mc_no=$('#mc_no').val();
			var grade=$('#grade').val();
			var product_id=$('#name_').val();
			var product_text=$('#product_text').val();
			var req_by=$('#req_by').val();
			var cat=$('#cat').val();
			var status=$('#status').val();
			var search1=1;
			
			$('.loader').show();
			setTimeout(function() {
					jQuery.post("<?php echo base_url().'index.php/Store/issue_list';?>", 
					{
						search_date1:search_date1,
						search_date2:search_date2,
						issue_no:issue_no,
						issue_type:issue_type,
						purpose:purpose,
						shift:shift,
						dept:dept,
						mc_no:mc_no,
						grade:grade,
						product_id:product_id,
						product_text:product_text,
						req_by:req_by,
						cat:cat,
						status:status,
						search1:search1,
					}, 
					function(data, textStatus)
					{	
						$('#table_show').html(data);
						$('.loader').hide();
					});//query
			});//loader
		});//search close

		$('#store_issue_reset').off('click.issReset').on('click.issReset', function(){
			var now = new Date();
			var dd = ('0' + now.getDate()).slice(-2);
			var mm = ('0' + (now.getMonth() + 1)).slice(-2);
			var yyyy = now.getFullYear();
			$('#search_date1').val('01-' + mm + '-' + yyyy);
			$('#search_date2').val(dd + '-' + mm + '-' + yyyy);
			$('#issue_no, #issue_type, #purpose, #shift, #dept, #mc_no, #grade, #name_, #product_text, #req_by, #cat, #status').val('');
			$('#store_issue_search').trigger('click');
		});

		$(document).off('keypress.issEnter').on('keypress.issEnter', '.iss-enter-search', function(e){
			if (e.which === 13) {
				e.preventDefault();
				$('#store_issue_search').trigger('click');
			}
		});


		

	//-----------------------------------------------search
	$('#stock_search').click(function(){
	 	
		 var dept=$('#dept').val();
		 var size=$('#goods_').val();
		 var dia=$('#dia').val();
		 var oil=$('#oil').val();
		 var spool_coil=$('#spool_coil').val();
		 var grade=$('#grade').val();
		 var grade_text=$('#grade_text').val();
		 var unit=$('#unit').val();
		 var search1=1;
		 
		 $('.loader').show();
		 setTimeout(function() {
				 jQuery.post("<?php echo base_url().'index.php/Store/stocklist';?>", 
				 {
					dept:dept,
					size:size,
					dia:dia,
					oil:oil,
					spool_coil:spool_coil,
					grade:grade,
					grade_text:grade_text,
					unit:unit,
					 search1:search1,
				 }, 
				 function(data, textStatus)
				 {	
					 //alert(data);
					 $('#table_show').html(data);
					 $('.loader').hide();
				 });//query
		 });//loader
	 });//search close



	 //new stock inout receive entry
	 $('#receive_stock_save').click(function(){
	 		
			var url=$('#url').val();
			var stock_inout_id=$('#stock_inout_id').val();
			var entry_date=$('#entry_date').val();if(entry_date==''){$('#entry_date').focus();fun_message('warning','Warning','Select Date','toast-bottom-right');return false;}
			var dept=$('#dept').val();if(dept==''){$('#dept').focus();fun_message('warning','Warning','Select dept','toast-bottom-right');return false;}

			var in_from=$('#in_from').val();if(in_from==''){$('#in_from').focus();fun_message('warning','Warning','Select Receive From','toast-bottom-right');return false;}
			//var size=$('#size').val();if(size==''){$('#size').focus();fun_message('warning','Warning','Enter Size','toast-bottom-right');return false;}
			var size=$('#goods_').val();if(size==''){$('#goods2_').focus();fun_message('warning','Warning','Reselect Size','toast-bottom-right');return false;}
			
			var dia=$('#dia').val();if(dia==''){$('#dia').focus();fun_message('warning','Warning','Enter dia','toast-bottom-right');return false;}
			var oil=$('#oil').val();if(oil==''){$('#oil').focus();fun_message('warning','Warning','Select Oil','toast-bottom-right');return false;}
			var grade=$('#grade').val();if(grade==''){$('#grade').focus();fun_message('warning','Warning','Select grade','toast-bottom-right');return false;}
			var no_of_coils=$('#no_of_coils').val();if(no_of_coils==''){$('#no_of_coils').focus();fun_message('warning','Warning','Enter no_of_coils','toast-bottom-right');return false;}
			var weight=$('#weight').val();if(weight==''){$('#weight').focus();fun_message('warning','Warning','Enter weight','toast-bottom-right');return false;}
			var unit=$('#unit').val();if(unit==''){$('#unit').focus();fun_message('warning','Warning','Select unit','toast-bottom-right');return false;}
 			var remarks=$('#remarks').val();

			//var chk_arr =  document.getElementsByName("coilId[]");
			var allcheckBox = Array.from(document.querySelectorAll("input[type=checkbox][name=coilId]"), e => e.value);
			var checkedBox = Array.from(document.querySelectorAll("input[type=checkbox][name=coilId]:checked"), e => e.value);
			 
			  
			//-------------------------------save								
			 $('#wait').show();						
			 $('#receive_stock_save').hide();						
			 setTimeout(function() {						
					 jQuery.post("<?php echo base_url().'index.php/Store/receive_stock_save';?>", 				
						 {		
								stock_inout_id:stock_inout_id,	
								dept:dept,	
								in_from:in_from,
								entry_date:entry_date,	
								
								size:size,
								dia:dia,	
								oil:oil,	
								grade:grade,	
								no_of_coils:no_of_coils,
								weight:weight,
								unit:unit,
								remarks:remarks,
								allcheckBox:allcheckBox,
								checkedBox:checkedBox,
						 }, 		
						 function(data, textStatus)		
						 {		
							 if(data=='Save')
							 {
								 fun_message('success',data,'Save Successfully','toast-bottom-right');
								 $('#size').val('');
								 $('#dia').val('');
								 $('#oil').val('');
								 $('#grade').val('');
								 $('#no_of_coils').val('');
								 $('#weight').val('');
								 $('#unit').val('');
								 $('#remarks').val('');
								 //showPage(url);
							 }
							 else if(data=='Update')
							 {
								 fun_message('success',data,'Updated Successfully','toast-bottom-right');
								 showPage(url);
							 }
							 else
							 {
								 fun_message('error','Error',data,'toast-bottom-right');
							 }
							 $('#wait').hide();
							 $('#receive_stock_save').show();	
						 });		
			 });					
		 }); //-------------------------------save



		//-----------------------------------------------search
		$('#inout_stock_search').click(function(){
				
				var dept=$('#dept').val();
				var in_from=$('#in_from').val();
				var inout=$('#inout').val();
				var search_date1=$('#search_date1').val();
				var search_date2=$('#search_date2').val();
				var inout=$('#inout').val();
				var size=$('#goods_').val();
				var dia=$('#dia').val();
				var oil=$('#oil').val();
				var grade=$('#grade').val();
				var unit=$('#unit').val();
				var search1=1;
				
				$('.loader').show();
				setTimeout(function() {
						jQuery.post("<?php echo base_url().'index.php/Store/stockinoutlist';?>", 
						{
							dept:dept,
							inout:inout,
							in_from:in_from,
							search_date1:search_date1,
							search_date2:search_date2,
							inout:inout,
							size:size,
							dia:dia,
							oil:oil,
							grade:grade,
							unit:unit,
							search1:search1,
						}, 
						function(data, textStatus)
						{	
							//alert(data);
							$('#table_show').html(data);
							$('.loader').hide();
						});//query
				});//loader
			});//search close




			 //new stock inout receive entry
	 $('#despatch_stock_save').click(function(){
	 		
			 var url=$('#url').val();
			 var stock_inout_id=$('#stock_inout_id').val();
			 
			 var entry_date=$('#entry_date').val();if(entry_date==''){$('#entry_date').focus();fun_message('warning','Warning','Select Date','toast-bottom-right');return false;}
			 var dept=$('#dept').val();if(dept==''){$('#dept').focus();fun_message('warning','Warning','Select dept','toast-bottom-right');return false;}
			 
			 var out_to=$('#out_to').val();if(out_to==''){$('#out_to').focus();fun_message('warning','Warning','Select Despatch to','toast-bottom-right');return false;}
			
			 //var size=$('#size').val();if(size==''){$('#size').focus();fun_message('warning','Warning','Enter Size','toast-bottom-right');return false;}
			 var size=$('#goods_').val();if(size==''){$('#goods2_').focus();fun_message('warning','Warning','Reselect Size','toast-bottom-right');return false;}
			 var dia=$('#dia').val();if(dia==''){$('#dia').focus();fun_message('warning','Warning','Enter dia','toast-bottom-right');return false;}
 
			 var oil=$('#oil').val();if(oil==''){$('#oil').focus();fun_message('warning','Warning','Select Oil','toast-bottom-right');return false;}
 
			 var grade=$('#grade').val();if(grade==''){$('#grade').focus();fun_message('warning','Warning','Select grade','toast-bottom-right');return false;}
 
			 var no_of_coils=$('#no_of_coils').val();if(no_of_coils==''){$('#no_of_coils').focus();fun_message('warning','Warning','Enter no_of_coils','toast-bottom-right');return false;}
 
			 var weight=$('#weight').val();if(weight==''){$('#weight').focus();fun_message('warning','Warning','Enter weight','toast-bottom-right');return false;}
 
			 var unit=$('#unit').val();if(unit==''){$('#unit').focus();fun_message('warning','Warning','Select unit','toast-bottom-right');return false;}
  
			 var remarks=$('#remarks').val();
			
			   
			 //-------------------------------save								
			  $('#wait').show();						
			  $('#despatch_stock_save').hide();						
			  setTimeout(function() {						
					  jQuery.post("<?php echo base_url().'index.php/Store/despatch_stock_save';?>", 				
						  {		
							 stock_inout_id:stock_inout_id,	
							  dept:dept,	
							  out_to:out_to,
							  entry_date:entry_date,	
							  
							  size:size,
							  dia:dia,	
							  oil:oil,	
							  grade:grade,	
							  no_of_coils:no_of_coils,
							  weight:weight,
							  unit:unit,
							  remarks:remarks,
						  }, 		
						  function(data, textStatus)		
						  {		
							  if(data=='Save')
							  {
								  fun_message('success',data,'Save Successfully','toast-bottom-right');
								  $('#size').val('');
								  $('#dia').val('');
								  $('#oil').val('');
								  $('#grade').val('');
								  $('#no_of_coils').val('');
								  $('#weight').val('');
								  $('#unit').val('');
								  $('#remarks').val('');
								  //showPage(url);
							  }
							  else if(data=='Update')
							  {
								  fun_message('success',data,'Updated Successfully','toast-bottom-right');
								  showPage(url);
							  }
							  else
							  {
								  fun_message('error','Error',data,'toast-bottom-right');
							  }
							  $('#wait').hide();
							  $('#despatch_stock_save').show();	
						  });		
			  });					
		  }); //-------------------------------save

});
</script>

   
 
       
 