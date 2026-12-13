<script>

$(document).ready(function(e) {
    // Load Categories based on Product Type
    function loadSupplierCategories(productType, selectCatId) {
        var $cat = $('#category_id');
        if (!$cat.length) return;
        if (!productType) {
            $cat.html('<option value="">Select Product Type first</option>');
            return;
        }
        $cat.html('<option value="">Loading categories...</option>');
        jQuery.post(
            "<?php echo base_url().'index.php/Product/get_categories_by_type';?>",
            {
                product_type: productType,
                selected_cat_id: selectCatId || ''
            },
            function(res) {
                if (typeof res === 'string') {
                    try { res = JSON.parse(res); } catch (err) { res = { status: 'error', categories: [] }; }
                }
                $cat.empty();
                var list = (res && res.categories) ? res.categories : [];
                if (list.length === 0) {
                    $cat.append($('<option></option>').val('').text('No category found'));
                    return;
                }
                $cat.append($('<option></option>').val('').text('Select'));
                $.each(list, function(idx, item) {
                    var $opt = $('<option></option>').val(item.category_id).text(item.name);
                    if (selectCatId && String(item.category_id) === String(selectCatId)) {
                        $opt.prop('selected', true);
                    }
                    $cat.append($opt);
                });
            }
        ).fail(function() {
            $cat.html('<option value="">Unable to load categories</option>');
        });
    }

    $('#product_type').off('change.supCat').on('change.supCat', function() {
        loadSupplierCategories($(this).val(), '');
    });

    // GST Type toggle (Unregistered makes GST optional/disabled)
    function syncGstTypeState() {
        var gstType = $('#gst_type').val();
        if (gstType === 'Unregistered') {
            $('#gst').val('').prop('disabled', true);
            $('#gst_req_star').text('');
            $('#gst_ab').text('');
        } else {
            $('#gst').prop('disabled', false);
            $('#gst_req_star').text('*');
        }
    }
    $('#gst_type').off('change.gstType').on('change.gstType', syncGstTypeState);

    // Auto-extract PAN from 15-char GSTIN
    $('#gst').off('input.panExtract blur.panExtract').on('input.panExtract blur.panExtract', function() {
        var gstVal = $.trim($(this).val()).toUpperCase();
        if (gstVal.length >= 12) {
            var extractedPan = gstVal.substring(2, 12);
            if (/^[A-Z]{5}[0-9]{4}[A-Z]$/.test(extractedPan)) {
                var currentPan = $.trim($('#pan_no').val());
                if (currentPan === '' || $('#pan_no').data('autoFilled')) {
                    $('#pan_no').val(extractedPan).data('autoFilled', true);
                }
            }
        }
    });
    $('#pan_no').off('input.panManual').on('input.panManual', function() {
        $(this).data('autoFilled', false);
    });

    // TDS Applicable toggle
    function syncTdsState() {
        if ($('#tds_applicable').val() === '1') {
            $('#tds_percent').prop('disabled', false);
        } else {
            $('#tds_percent').val('0.00').prop('disabled', true);
        }
    }
    $('#tds_applicable').off('change.tdsToggle').on('change.tdsToggle', syncTdsState);

    // Save / Update Supplier
    $('#supplier_save').off('click').on('click', function(){
        var url = $('#url').val();
        var id = $('#id').val();
        var approved_no = $.trim($('#approved_no').val());
        var type = $('#type').val();
        if (type == '') { $('#type').focus(); fun_message('warning','Warning','Select Type Of Supplier','toast-bottom-right'); return false; }

        var product_type = $('#product_type').val();
        if (product_type == '') { $('#product_type').focus(); fun_message('warning','Warning','Select Product Type','toast-bottom-right'); return false; }

        var category_id = $('#category_id').val() || '';

        var name = $.trim($('#name').val());
        if (name == '') { $('#name').focus(); fun_message('warning','Warning','Enter Supplier Name','toast-bottom-right'); return false; }

        var telphone = $.trim($('#telphone').val());
        if (telphone == '') { $('#telphone').focus(); fun_message('warning','Warning','Enter Telephone Number','toast-bottom-right'); return false; }

        var email = $.trim($('#email').val());
        var address = $.trim($('#address').val());
        if (address == '') { $('#address').focus(); fun_message('warning','Warning','Enter Address','toast-bottom-right'); return false; }

        var city = $.trim($('#city').val());
        if (city == '') { $('#city').focus(); fun_message('warning','Warning','Enter City','toast-bottom-right'); return false; }

        var state = $('#state').val();
        if (state == '') { $('#state').focus(); fun_message('warning','Warning','Select State','toast-bottom-right'); return false; }

        var country = $.trim($('#country').val());
        if (country == '') { $('#country').focus(); fun_message('warning','Warning','Enter Country','toast-bottom-right'); return false; }

        var zip = $.trim($('#zip').val());

        var gst_type = $('#gst_type').val() || 'Regular';
        var gst = (gst_type === 'Unregistered') ? '' : $.trim($('#gst').val()).toUpperCase();
        if (gst_type !== 'Unregistered' && gst == '') {
            $('#gst').focus();
            fun_message('warning','Warning','Enter GST Number','toast-bottom-right');
            return false;
        }

        var pan_no = $.trim($('#pan_no').val()).toUpperCase();
        var msme_no = $.trim($('#msme_no').val()).toUpperCase();
        var tds_applicable = $('#tds_applicable').val() || '0';
        var tds_percent = (tds_applicable === '1') ? $.trim($('#tds_percent').val()) : '0.00';
        if (tds_applicable === '1' && (tds_percent === '' || isNaN(tds_percent) || parseFloat(tds_percent) <= 0 || parseFloat(tds_percent) > 100)) {
            $('#tds_percent').focus();
            fun_message('warning','Warning','Enter valid TDS % (0 - 100)','toast-bottom-right');
            return false;
        }

        var payment_terms = $.trim($('#payment_terms').val());
        var credit_days = $.trim($('#credit_days').val()) || '0';
        var credit_limit = $.trim($('#credit_limit').val()) || '0.00';
        var opening_balance = $.trim($('#opening_balance').val()) || '0.00';
        var opening_type = $('#opening_type').val() || 'Cr';
        var del_place = $.trim($('#del_place').val());
        var mod_of_dis = $.trim($('#mod_of_dis').val());
        var logistrick = $.trim($('#logistrick').val());

        var bank_name = $.trim($('#bank_name').val());
        var bank_acc_holder = $.trim($('#bank_acc_holder').val());
        var bank_acc_no = $.trim($('#bank_acc_no').val());
        var bank_ifsc = $.trim($('#bank_ifsc').val()).toUpperCase();
        var bank_branch = $.trim($('#bank_branch').val());

        var con_name1 = $.trim($('#con_name1').val());
        var con_mob1 = $.trim($('#con_mob1').val());
        var con_email1 = $.trim($('#con_email1').val());
        var designation1 = $.trim($('#designation1').val());
        var con_name2 = $.trim($('#con_name2').val());
        var con_mob2 = $.trim($('#con_mob2').val());
        var con_email2 = $.trim($('#con_email2').val());
        var designation2 = $.trim($('#designation2').val());

        var active = $('#active').val();

        //-------------------------------save
        $('#wait').show();
        $('#supplier_save').hide();
        setTimeout(function() {
            jQuery.post("<?php echo base_url().'index.php/Supplier/save';?>",
            {
                id: id,
                type: type,
                product_type: product_type,
                category_id: category_id,
                approved_no: approved_no,
                name: name,
                telphone: telphone,
                email: email,
                address: address,
                city: city,
                state: state,
                country: country,
                zip: zip,
                gst_type: gst_type,
                gst: gst,
                pan_no: pan_no,
                msme_no: msme_no,
                tds_applicable: tds_applicable,
                tds_percent: tds_percent,
                con_name1: con_name1,
                con_mob1: con_mob1,
                con_email1: con_email1,
                designation1: designation1,
                con_name2: con_name2,
                con_mob2: con_mob2,
                con_email2: con_email2,
                designation2: designation2,
                payment_terms: payment_terms,
                credit_days: credit_days,
                credit_limit: credit_limit,
                opening_balance: opening_balance,
                opening_type: opening_type,
                del_place: del_place,
                mod_of_dis: mod_of_dis,
                logistrick: logistrick,
                bank_name: bank_name,
                bank_acc_holder: bank_acc_holder,
                bank_acc_no: bank_acc_no,
                bank_ifsc: bank_ifsc,
                bank_branch: bank_branch,
                active: active
            },
            function(data, textStatus)
            {
                if (data == 'Save')
                {
                    fun_message('success', data, 'Save Successfully', 'toast-bottom-right');
                    showPage(url);
                }
                else if (data == 'Update')
                {
                    fun_message('success', data, 'Updated Successfully', 'toast-bottom-right');
                    showPage(url);
                }
                else
                {
                    fun_message('error', 'Error', data, 'toast-bottom-right');
                }
                $('#wait').hide();
                $('#supplier_save').show();
            }).fail(function() {
                fun_message('error', 'Error', 'Request failed. Please try again.', 'toast-bottom-right');
                $('#wait').hide();
                $('#supplier_save').show();
            });
        });
    });

    //-----------------------------------------------search
    $('#supplier_search').off('click').on('click', function(){
        var type = $('#type').val();
        var name = $('#name').val();
        var city = $('#city').val();

        $('.loader').show();
        setTimeout(function() {
            jQuery.post("<?php echo base_url().'index.php/Supplier/list';?>",
            {
                search1: 1,
                type: type,
                name: name,
                city: city
            },
            function(data, textStatus)
            {
                $('#table_show').html(data);
                $('.loader').hide();
            });
        });
    });
});

</script>
