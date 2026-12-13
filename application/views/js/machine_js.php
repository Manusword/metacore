<script>
$(function () {
	if (typeof $.fn.datepicker !== 'undefined') {
		$("#entry_date").datepicker({ dateFormat: 'dd-mm-yy', maxDate: -1 });
		$("#entry_date2, #search_date1, #search_date2").datepicker({ dateFormat: 'dd-mm-yy' });
	}
});

$(document).ready(function(e) {

	$('#machine_save').off('click.mcSave').on('click.mcSave', function(){
		var url = $('#url').val();
		var id = $('#id').val();
		var dept = $('#dept').val();
		if (dept == '') { $('#dept').focus(); fun_message('warning','Warning','Select Department','toast-bottom-right'); return false; }

		var type = $('#type').val() || '';
		if (type == '') { $('#type').focus(); fun_message('warning','Warning','Select Machine Type','toast-bottom-right'); return false; }

		var process_stage = $('#process_stage').val() || '';
		if (process_stage == '') { $('#process_stage').focus(); fun_message('warning','Warning','Select Process Stage','toast-bottom-right'); return false; }

		var name = $.trim($('#name').val() || '');
		if (name == '') { $('#name').focus(); fun_message('warning','Warning','Enter Machine Name / No.','toast-bottom-right'); return false; }

		var machine_code = $('#machine_code').val() || '';
		var no_of_bobbins = $('#no_of_bobbins').val() || '0';
		var payoff_bobbin_size = $('#payoff_bobbin_size').val() || '';
		var takeup_bobbin_size = $('#takeup_bobbin_size').val() || '';
		var supported_constructions = $('#supported_constructions').val() || '';
		var material_supported = $('#material_supported').val() || 'SS / GI';
		var lay_length_min = $('#lay_length_min').val() || '';
		var lay_length_max = $('#lay_length_max').val() || '';
		var lay_direction = $('#lay_direction').val() || 'Both (RH/LH)';
		var preforming_unit = $('#preforming_unit').val() || 'Yes';
		var capstan = $('#capstan').val() || '';
		var max_speed = $('#max_speed').val() || '';
		var line_speed_mpm = $('#line_speed_mpm').val() || '';
		var motor_hp = $('#motor_hp').val() || '';
		var min_base_size = $('#min_base_size').val() || '';
		var max_base_size = $('#max_base_size').val() || '';
		var min_finish_size = $('#min_finish_size').val() || '';
		var max_finish_size = $('#max_finish_size').val() || '';
		var remarks = $('#remarks').val() || '';

		// Validate capacity product rows (skip hidden template #readrootjr2)
		var bad_prod = null;
		$('#mc_target_container .goods2').each(function(){
			var g2_val = $.trim($(this).val() || '');
			if (g2_val.length > 0) {
				var g2_id = $(this).attr('id') || '';
				var idx = g2_id.substring('goods2_'.length);
				var gid = $.trim($('#goods_' + idx).val() || '');
				if (gid === '' || gid === '0') {
					bad_prod = '#goods2_' + idx;
					return false;
				}
			}
		});
		if (bad_prod !== null) {
			fun_message('warning','Warning','Product not found. Please type and select from dropdown.','toast-bottom-right');
			$(bad_prod).focus();
			return false;
		}

		var details_id_arr = [], goods_arr = [], hours_arr = [], qunt_arr = [], eff_arr = [];
		$('#mc_target_container .mc-target-row').each(function(){
			var row = $(this);
			details_id_arr.push(row.find('.details_id').val() || '0');
			goods_arr.push(row.find('.goods').val() || '');
			hours_arr.push(row.find('.hours').val() || '24');
			qunt_arr.push(row.find('.qunt').val() || '');
			eff_arr.push(row.find('.eff').val() || '');
		});

		var rope_mc_details_id_arr = [], tool_id_arr = [], lenght_arr = [];
		$('.rope_mc_details_id').each(function(){ rope_mc_details_id_arr.push($(this).val() || '0'); });
		$('.tool_id').each(function(){ tool_id_arr.push($(this).val() || '0'); });
		$('.lenght').each(function(){ lenght_arr.push($(this).val() || '0'); });

		var status = $('#status').val();
		if (status == '') { $('#status').focus(); fun_message('warning','Warning','Select Status','toast-bottom-right'); return false; }
		var hide_status = $('#hide_status').val();
		if (hide_status == '') { $('#hide_status').focus(); fun_message('warning','Warning','Select Show / Hide Status','toast-bottom-right'); return false; }

		$('#wait').show();
		$('#machine_save').hide();
		setTimeout(function() {
			jQuery.post("<?php echo base_url().'index.php/Machine/save';?>",
			{
				id: id,
				dept: dept,
				type: type,
				process_stage: process_stage,
				name: name,
				machine_code: machine_code,
				no_of_bobbins: no_of_bobbins,
				payoff_bobbin_size: payoff_bobbin_size,
				takeup_bobbin_size: takeup_bobbin_size,
				supported_constructions: supported_constructions,
				material_supported: material_supported,
				lay_length_min: lay_length_min,
				lay_length_max: lay_length_max,
				lay_direction: lay_direction,
				preforming_unit: preforming_unit,
				capstan: capstan,
				max_speed: max_speed,
				line_speed_mpm: line_speed_mpm,
				motor_hp: motor_hp,
				min_base_size: min_base_size,
				max_base_size: max_base_size,
				min_finish_size: min_finish_size,
				max_finish_size: max_finish_size,
				remarks: remarks,
				status: status,
				hide_status: hide_status,

				details_id: details_id_arr.join('~'),
				goods: goods_arr.join('~'),
				hours: hours_arr.join('~'),
				qunt: qunt_arr.join('~'),
				eff: eff_arr.join('~'),

				tool_id: tool_id_arr.join('~'),
				lenght: lenght_arr.join('~'),
				machine_pro_tool_target_id: rope_mc_details_id_arr.join('~'),
			},
			function(data, textStatus)
			{
				var resp = $.trim(data);
				if (resp == 'Save') {
					fun_message('success', resp, 'Machine Saved Successfully', 'toast-bottom-right');
					showPage(url);
				} else if (resp == 'Update') {
					fun_message('success', resp, 'Machine Updated Successfully', 'toast-bottom-right');
					showPage(url);
				} else {
					fun_message('error', 'Error', resp, 'toast-bottom-right');
				}
				$('#wait').hide();
				$('#machine_save').show();
			});
		});
	});

	$('#machine_search').off('click.mcSearch').on('click.mcSearch', function(){
		var dept = $('#dept').val();
		var process_stage = $('#process_stage').val();
		var type = $('#type').val();
		var name = $('#name').val();
		var status = $('#status').val();
		var hide_status = $('#hide_status').val();
		var search1 = 1;

		$('.loader').show();
		setTimeout(function() {
			jQuery.post("<?php echo base_url().'index.php/Machine/list';?>",
			{
				dept: dept,
				process_stage: process_stage,
				type: type,
				name: name,
				status: status,
				hide_status: hide_status,
				search1: search1,
			},
			function(data, textStatus)
			{
				$('#table_show').html(data);
				$('.loader').hide();
			});
		});
	});

	$('#machine_reset').off('click.mcReset').on('click.mcReset', function(){
		$('#dept, #process_stage, #type, #name, #status, #hide_status').val('');
		$('#machine_search').trigger('click');
	});

	$(document).off('keypress.mcEnter').on('keypress.mcEnter', '.mc-enter-search', function(e){
		if (e.which === 13) {
			e.preventDefault();
			$('#machine_search').trigger('click');
		}
	});
});
</script>
