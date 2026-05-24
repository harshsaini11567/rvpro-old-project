
@extends('layouts.app')
@section('title')@lang('quickadmin.customer-management.fields.list')@endsection
@section('customCss')
<meta name="csrf-token" content="{{ csrf_token() }}" >
<link rel="stylesheet" href="{{ asset('admintheme/assets/css/printView-datatable.css')}}">
<link rel="stylesheet" type="text/css" href="//cdn.jsdelivr.net/bootstrap.daterangepicker/2/daterangepicker.css" />
<style>
    /* @media print {
        table, table tr, table td {
            border: 1px solid #3d3c3c;
        }
    } */
    table, table tr, table td {
        text-align: center;
        font-weight: 600 !important;
    }
    table thead tr th{
        font-weight: 600 !important;
    }
    .custom-select2 select{
        width: 200px;
        z-index: 1;
        position: relative;
    }
    .custom-select2 .form-control-inner{
        position: relative;
    }
    .custom-select2 .form-control-inner label{
        position: absolute;
        left: 10px;
        top: -8px;
        background-color: #fff;
        padding: 0 5px;
        z-index: 1;
        font-size: 12px;
    }
    .select2-results{
        padding-top: 48px;
        position: relative;
    }
    .select2-link2{
        position: absolute;
        top: 6px;
        left: 5px;
        width: 100%;
    }
    .select2-container--default .select2-selection--single,
    .select2-container--default .select2-selection--single .select2-selection__arrow{
        height: 40px;
    }
    .select2-container--default .select2-selection--single .select2-selection__rendered{
        line-height: 41px;
    }
    .select2-search--dropdown .select2-search__field{
        padding: 10px;
        font-size: 15px;
    }
    .select2-search--dropdown .select2-search__field:focus{
        outline: none;
    }
    .select2-link2 .btns {
        color: #3584a5;
        background-color: transparent;
        border: none;
        font-size: 14px;
        padding: 7px 15px;
        cursor: pointer;
        border: 1px solid #3584a5;
        border-radius: 60px;
    }
    #centerModal, #editModal{
        z-index: 99999;
    }
    #centerModal::before, #editModal::before{
        display: none;
    }

    .modal-open .modal-backdrop.show{
        display: block !important;
        z-index: 9999;
    }

    .select2-dropdown{
        z-index: 99999;
    }
    .cart_filter_box{
        border-bottom: 1px solid #e5e9f2;
    }
    #editModal .select2-results{
        padding-top: 0px !important;
    }
        .datapikergroup .lhs .form-control  {
        border-top-right-radius: 0px;
        border-bottom-right-radius: 0px;
    }
    .datapikergroup .rhs .form-control  {
        border-top-left-radius: 0px;
        border-bottom-left-radius: 0px;
    }
     .cart_filter_box {
        border-bottom: 1px solid #e5e9f2;
        padding-bottom: 4px;
    }

    /* for Hide input Field At datepicker */
    .daterangepicker .daterangepicker_input {
        display: none !important;
        }

    .ranges li {
        padding: 0px 13px !important;
        margin-bottom: 6px !important;
    }
    /* ///////////////// Calender CSS /////////// */
    .daterangepicker.dropdown-menu>.ranges>ul>li{line-height: 21px !important;font-size: 12px !important;margin-bottom: 4px !important;} 
    .daterangepicker.dropdown-menu>.ranges>.range_inputs>.btn{line-height: 19px !important;}
    .daterangepicker.dropdown-menu .calendar th, .daterangepicker.dropdown-menu .daterangepicker .calendar td{height: 35px !important;}
    /* ///////////////// END /////////// */
    .whatsapp-btn svg path {
        fill: #555 !important;
    }
    .whatsapp-btn:hover svg path {
        fill: #25D366 !important;
    }
    .print-invoice-btn:hover svg path {
        fill: #284561 !important;
    }
    .last_btn_list .dt-responsive tbody tr td:last-child .btn:hover,
    .last_btn_list .dt-responsive tbody tr td:last-child .btn:focus,
    .last_btn_list .dt-responsive tbody tr td:last-child .btn:active{
        background-color: transparent !important;
    }
    .last_btn_list .dt-responsive tbody tr.selected td:last-child .btn:hover svg path,
    .last_btn_list .dt-responsive tbody tr.selected td:last-child .btn:focus svg path,
    .last_btn_list .dt-responsive tbody tr.selected td:last-child .btn:active svg path{
        fill: #fff !important;
    }

</style>
@endsection
@section('main-content')

<section class="section roles" style="z-index: unset">
    <div class="section-body">
          <div class="row">
            <div class="col-12">
              <div class="card pt-2">
                {{-- <div class="card-header d-flex justify-content-between align-items-center">
                  <h4>@lang('quickadmin.customer-management.fields.list')</h4>
                  @can('customer_create')
                  <button type="button" class="btn btn-outline-dark addRecordBtn" data-toggle="modal" data-target="#centerModal" data-href="{{ route('customers.create')}}"><i class="fas fa-plus"></i> @lang('quickadmin.roles.fields.add')</button>
                  @endcan
                </div> --}}

                <div class="card-body">
                    <div class="row align-items-center mb-4 cart_filter_box pb-3">
                        <div class="col">
                            <form id="citiwise-filter-form">
                                <div class="row">
                                    {{-- <div class="col-md-3 pr-0">
                                        <div class="custom-select2 fullselect2">
                                            <div class="form-control-inner">
                                                <label>@lang('quickadmin.customers.fields.select_address')</label>
                                                <select class="form-control filter-address-select @error('address_id') is-invalid @enderror" name="address_id" id="address_id" tabindex="0">
                                                    <option value="">@lang('quickadmin.customers.fields.select_address')</option>
                                                    @foreach($addresses as $address)
                                                    <option value="{{ $address->id }}">{{ $address->address }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                    </div> --}}

                                <div class="col-md-6 col-lg-6 col-xl-4 pr-xl-0">
                                    <div class="custom-select2 fullselect2">
                                        <div class="form-control-inner">
                                            <label for="customer_id">@lang('quickadmin.order.fields.customer_name')</label>
                                            <select class="form-control filter-customer-select @error('customer_id') is-invalid @enderror" name="customer_id" id="customer_id" tabindex="0">
                                                <option value="">@lang('quickadmin.order.fields.select_customer')</option>
                                                @foreach($customers as $customer)
                                                <option 
                                                    value="{{ $customer->id }}"
                                                    data-phone="{{ $customer->phone }}"
                                                    data-phone2="{{ $customer->phone2 }}"
                                                    {{ (isset($customer_id) && $customer_id == $customer->id) ? 'selected' : '' }}
                                                >
                                                    {{ $customer->full_name }}
                                                </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                    @can('invoice_date_filter')
                                    <div class="col-md-6 col-lg-6 col-xl-3 pr-xl-0">
                                        <div class="mx-0 datapikergroup custom-select2">
                                            <div class="form-control-inner">
                                                <label for="reportrange">Select Date</label>
                                                <div id="reportrange" class="pull-right" style="background: #fff; cursor: pointer; padding: 5px 10px; border: 1px solid #ccc; width: 100%">
                                                    <i class="glyphicon glyphicon-calendar fa fa-calendar"></i>&nbsp;
                                                    <span></span> <b class="caret"></b>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    @endcan
                                    <div class="col-md-3 text-end">
                                        <div class="form-group d-flex mb-0">
                                            <button type="submit" class="btn btn-primary mr-1 col" id="apply-filter">@lang('quickadmin.qa_submit')</button>
                                            <button type="reset" class="btn btn-primary mr-1 col" id="reset-filter">@lang('quickadmin.qa_reset')</button>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>

                        <div class="col-md-auto col-12 mt-md-0 mt-3">
                            <div class="row align-items-center">
                                <div class="col-auto px-md-1 pr-1">
                                    @can('customer_create')
                                    <button type="button" class="addnew-btn addRecordBtn sm_btn circlebtn"  data-href="{{ route('customers.create')}}" title="@lang('quickadmin.qa_add_new')"><x-svg-icon icon="add" /></button>
                                    @endcan
                                </div>
                                <div class="col-auto px-1">
                                    @can('customer_print')
                                    <a href="{{ route('customers.print') }}" class="btn printbtn h-10 col circlebtn"  id="print-button" title="@lang('quickadmin.qa_print')"> <x-svg-icon icon="print" /></a>
                                    @endcan
                                </div>
                                <div class="col-auto pl-1">
                                    @can('customer_export')
                                    <a href="{{ route('customers.export') }}" class="btn excelbtn h-10 col circlebtn"  id="excel-button" title="@lang('quickadmin.qa_excel')"><x-svg-icon icon="excel" /></a>
                                    @endcan
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive fixed_Search last_btn_list">
                        {{$dataTable->table(['class' => 'table dt-responsive customerTable dropdownBtnTable', 'style' => 'width:100%;','id'=>'dataaTable'])}}
                    </div>
                </div>
              </div>
            </div>
          </div>
        </div>
  </section>
  <div class="popup_render_div"></div>
@endsection


@section('customJS')
{!! $dataTable->scripts() !!}
  <script src="{{ asset('admintheme/assets/bundles/datatables/datatables.min.js') }}"></script>
  <script src="{{ asset('admintheme/assets/bundles/datatables/DataTables-1.10.16/js/dataTables.bootstrap4.min.js') }}"></script>

  <!-- Page Specific JS File -->
  <script src="{{ asset('admintheme/assets/js/page/datatables.js') }}"></script>
  <script type="text/javascript" src="//cdn.jsdelivr.net/bootstrap.daterangepicker/2/daterangepicker.js"></script>


<script>

$(document).ready(function () {
    ////********************** Select Box


    var DataaTable = $('#dataaTable').DataTable();

    $('#print-button').printPage();

    // Page show from top when page changes
    $(document).on('draw.dt','#dataaTable', function (e) {
        e.preventDefault();
        $('html, body').animate({
            scrollTop: 0
        }, 'fast');
    });

    $(".filter-address-select").select2({
    }).on('select2:open', function () {
        let a = $(this).data('select2');
        if (!$('.select2-link').length) {
            a.$results.parents('.select2-results')
                .append('<div class="select2-link2"><button class="btns addNewAddressBtn"><i class="fa fa-plus-circle"></i> Add New</button></div>');
        }
    });

    $(document).on('click','.addNewAddressBtn',function(e){
        e.preventDefault();
        var hrefUrl = '{{ route('address.create') }}';
        $.ajax({
            type: 'get',
            url: hrefUrl,
            dataType: 'json',
            success: function (response) {
                //$('#preloader').css('display', 'none');
                if(response.success) {
                    $('.popup_render_div').html(response.htmlView);
                    $('#centerModal').modal('show');
                    $(".js-example-basic-single").select2({
                        dropdownParent: $('.popup_render_div #centerModal') // Set the dropdown parent to the modal
                    });
                }
            }
        });

        $('#citiwise-filter-form #address_id').select2('close');
    });

    $(document).on('click' , 'excel-button' , function(e){
        e.preventDefault();
        var iframe = document.createElement('iframe');
        iframe.style.display = 'none';
        iframe.src = '/customers-export'; // Replace with the actual URL for your export route
        document.body.appendChild(iframe);
    });

    $(document).on('click', '.select2-container .get-city', function (e) {
        e.preventDefault();
        var gethis = $(this);
        var hrefUrl = "{{ route('address.create') }}";
        $('.modal-backdrop').remove();
        // Fetch data and populate the second modal
        $.ajax({
            type: 'get',
            url: hrefUrl,
            dataType: 'json',
            success: function (response) {
                if (response.success) {
                    $('.addressmodalbody').remove();
                    $('.popup_render_div #address_id').select2('close');
                    $('.popup_render_div').after('<div class="addressmodalbody" style="display: block;"></div>');
                    $('.addressmodalbody').html(response.htmlView);
                    $('.addressmodalbody #centerModal').modal('show');
                    $('.addressmodalbody #centerModal').attr('style', 'z-index: 100000');
                }
            }
        });
    });

    $(document).on('hidden.bs.modal','.addressmodalbody .modal', function (e) {
        e.preventDefault();
        $('.addressmodalbody').remove();
    });

    $(document).on('click', '.addRecordBtn', function (e) {
        e.preventDefault();
        var hrefUrl = $(this).attr('data-href');
        $.ajax({
            type: 'get',
            url: hrefUrl,
            dataType: 'json',
            success: function (response) {
                if (response.success) {
                    $('.popup_render_div').html(response.htmlView);
                    $('.popup_render_div #centerModal').modal('show');
                    // Initialize select2 for the first modal
                    $(".js-example-basic-single").select2({
                    dropdownParent: $('.popup_render_div #centerModal') // Set the dropdown parent to the modal
                    }).on('select2:open', function () {
                        let a = $(this).data('select2');
                        if (!$('.select2-link').length) {
                            a.$results.parents('.select2-results')
                            .append('<div class="select2-link2"><button class="btns get-city close-select2"><i class="fa fa-plus-circle"></i> Add New</button></div>');
                        }
                    });
                }
            }
        });
    });


    $("body").on("click", ".edit-customers-btn", function () {
            var hrefUrl = $(this).attr('data-href');
            $.ajax({
                type: 'get',
                url: hrefUrl,
                dataType: 'json',
                success: function (response) {
                    //$('#preloader').css('display', 'none');
                    if(response.success) {
                        $('.popup_render_div').html(response.htmlView);
                        $('#editModal').modal('show');
                         // Initialize select2 for the first modal
                        $(".js-example-basic-single").select2({
                            dropdownParent: $('.popup_render_div #editModal') // Set the dropdown parent to the modal
                        });
                        setTimeout(() => {
                            $('.modal-backdrop').not(':first').remove();
                        }, 300);
                    }
                }
            });
    });

    $("body").on("click", ".edit-password-btn", function () {
            var hrefUrl = $(this).attr('data-href');
            $.ajax({
                type: 'get',
                url: hrefUrl,
                dataType: 'json',
                success: function (response) {
                    //$('#preloader').css('display', 'none');
                    if(response.success) {
                        $('.popup_render_div').html(response.htmlView);
                        $('#passwordModal').modal('show');
                    }
                }
            });
    });

    /// Add Party
    $(document).on('submit', '#centerModal #AddForm', function (e) {
        e.preventDefault();

        $("#centerModal #AddForm button[type=submit]").prop('disabled',true);
        $(".error").remove();
        $(".is-invalid").removeClass('is-invalid');
        var formData = $(this).serialize();
        var formAction = $(this).attr('action');
        $.ajax({
            url: formAction,
            type: 'POST',
            headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            data: formData,
            success: function (response) {
                    $('#centerModal').modal('hide');
                    var alertType = response['alert-type'];
                    var message = response['message'];
                    var title = "{{ trans('quickadmin.customers.customer') }}";
                    showToaster(title,alertType,message);
                    $('#centerModal #AddForm')[0].reset();
                   // location.reload();
                   DataaTable.ajax.reload();
                   $("#centerModal #AddForm button[type=submit]").prop('disabled',false);
            },
            error: function (xhr) {
                var errors= xhr.responseJSON.errors;
                console.log(xhr.responseJSON);

                for (const elementId in errors) {
                    $("#centerModal #"+elementId).addClass('is-invalid');
                    var errorHtml = '<div><span class="error text-danger">'+errors[elementId]+'</span></';
                    $(errorHtml).insertAfter($("#centerModal #"+elementId).parent());
                }
                $("#centerModal #AddForm button[type=submit]").prop('disabled',false);
            }
        });
    });


    $(document).on('submit', '#EditForm', function (e) {
        e.preventDefault();
        $("#EditForm button[type=submit]").prop('disabled',true);
        $(".error").remove();
        $(".is-invalid").removeClass('is-invalid');
        var formData = $(this).serialize();
        var formAction = $(this).attr('action');
        $.ajax({
            url: formAction,
            type: 'PUT',
            headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        },
            data: formData,
            success: function (response) {
                    $('#editModal').modal('hide');
                    var alertType = response['alert-type'];
                    var message = response['message'];
                    var title = "{{ trans('quickadmin.customers.customer') }}";
                    showToaster(title,alertType,message);
                    $('#EditForm')[0].reset();
                    //location.reload();
                    DataaTable.ajax.reload();
                    $("#EditForm button[type=submit]").prop('disabled',false);
            },
            error: function (xhr) {
                var errors= xhr.responseJSON.errors;
                console.log(xhr.responseJSON);

                for (const elementId in errors) {
                    $("#EditForm #"+elementId).addClass('is-invalid');
                    var errorHtml = '<div><span class="error text-danger">'+errors[elementId]+'</span></';
                    $(errorHtml).insertAfter($("#EditForm #"+elementId).parent());
                }
                $("#EditForm button[type=submit]").prop('disabled',false);
            }
        });
    });

    $(document).on('submit', '#EditPasswordForm', function (e) {
        e.preventDefault();
        $("#EditPasswordForm button[type=submit]").prop('disabled',true);
        $(".error").remove();
        $(".is-invalid").removeClass('is-invalid');
        var formData = $(this).serialize();
        var formAction = $(this).attr('action');
        $.ajax({
            url: formAction,
            type: 'PUT',
            headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        },
            data: formData,
            success: function (response) {
                    $('#passwordModal').modal('hide');
                    var alertType = response['alert-type'];
                    var message = response['message'];
                    var title = "{{ trans('quickadmin.customers.customer') }}";
                    showToaster(title,alertType,message);
                    $('#EditPasswordForm')[0].reset();
                    //location.reload();
                    DataaTable.ajax.reload();
                    $("#EditPasswordForm button[type=submit]").prop('disabled',false);
            },
            error: function (xhr) {
                var errors= xhr.responseJSON.errors;
                console.log(xhr.responseJSON);

                for (const elementId in errors) {
                    $("#EditPasswordForm #"+elementId).addClass('is-invalid');
                    var errorHtml = '<div><span class="error text-danger">'+errors[elementId]+'</span></';
                    $(errorHtml).insertAfter($("#EditPasswordForm #"+elementId).parent());
                }
                $("#EditPasswordForm button[type=submit]").prop('disabled',false);
            }
        });
    });

    $(document).on('submit', '.deleteForm', function(e) {
        e.preventDefault();
        var formAction = $(this).attr('action');
        swal({
        title: "{{ trans('messages.deletetitle') }}",
        text: "{{ trans('messages.areYouSure') }}",
        icon: 'warning',
        buttons: {
        confirm: 'Yes, delete it',
        cancel: 'No, cancel',
         },
        dangerMode: true,
        }).then((willDelete) => {
        if (willDelete) {
            $.ajax({
            url: formAction,
            type: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function (response) {
                var alertType = response['alert-type'];
                    var message = response['message'];
                    var title = "{{ trans('quickadmin.customers.customer') }}";
                    showToaster(title,alertType,message);
                    DataaTable.ajax.reload();
                    // location.reload();

            },
            error: function (xhr) {
                // Handle error response
                swal("{{ trans('quickadmin.customers.customer') }}", 'some mistake is there.', 'error');
            }
            });
        }
        });
    });

    // Add Address Instatntly

    $(document).on('submit', '#AddaddressForm', function (e) {
        e.preventDefault();

        $("#AddaddressForm button[type=submit]").prop('disabled',true);
        $(".error").remove();
        $(".is-invalid").removeClass('is-invalid');
        var form = $(this);
        var formData = $(this).serialize();
        var formAction = $(this).attr('action');
        $.ajax({
            url: formAction,
            type: 'POST',
            headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        },
            data: formData,
            success: function (response) {

                    form.closest('#centerModal').modal('hide');
                    // Create a new option element for the first select
                    //var newOption1 = new Option(response.address.address, response.address.id);
                    // Append the new option to the first select and trigger change event
                    // $('#citiwise-filter-form #address_id').append(newOption1).trigger('change');
                    var addressSelect = $('#citiwise-filter-form #address_id');
                    var newOption = $('<option>', { value: response.address.id, text: response.address.address });
                    addressSelect.append(newOption).html(
                        $('option', addressSelect).sort((x, y) => $(x).text().localeCompare($(y).text()))
                    ).prepend(addressSelect.find('option[value=""]').detach()).trigger('change');

                    // Create a new option element for the second select
                    var newOption2 = new Option(response.address.address, response.address.id, true, true);
                    // Append the new option to the second select and trigger change event
                    $('#AddForm #address_id').append(newOption2).trigger('change');

                    var alertType = response['alert-type'];
                    var message = response['message'];
                    var title = "{{ trans('quickadmin.address.address') }}";
                    showToaster(title,alertType,message);
                    $('#AddaddressForm')[0].reset();
                    //location.reload();
                    //DataaTable.ajax.reload();
                    $("#AddaddressForm button[type=submit]").prop('disabled',false);
            },
            error: function (xhr) {
                var errors= xhr.responseJSON.errors;
                console.log(xhr.responseJSON);
                for (const elementId in errors) {
                    $("#"+elementId).addClass('is-invalid');
                    var errorHtml = '<div><span class="error text-danger">'+errors[elementId]+'</span></';
                    $(errorHtml).insertAfter($("#"+elementId).parent());
                }
                $("#AddaddressForm button[type=submit]").prop('disabled',false);
            }
        });
    });


    // $('#reset-filter').on('click', function(e) {
    //     e.preventDefault();
    //     $('#citiwise-filter-form')[0].reset();
    //     var select2Element = $('#address_id');

    //     select2Element.val(null).trigger('change');

    //     DataaTable.ajax.url("{{ route('customers.index') }}").load();

    //     originalExportUrl = "{{ route('customers.export') }}";
    //     originalPrintUrl = "{{ route('customers.print') }}";
    //     $('#excel-button').attr('href', originalExportUrl);
    //     $('#print-button').attr('href', originalPrintUrl);
    // });

    $('#reset-filter').on('click', function(e) {
        e.preventDefault();

        // Reset form
        $('#citiwise-filter-form')[0].reset();

        // Reset select2
        $('#address_id').val(null).trigger('change');

        $('#customer_id').val(null).trigger('change');

        // Reset daterangepicker
        var picker = $('#reportrange').data('daterangepicker');
        if (picker) {
            // picker.setStartDate(moment());
            // picker.setEndDate(moment());
            // $('#reportrange span').html('Select Date Range'); // optional UI reset
            var start = defaultStartDate ?? null;
            var end = defaultEndDate ?? null;

            $('#reportrange').data('daterangepicker').setStartDate(start);
            $('#reportrange').data('daterangepicker').setEndDate(end);
            $('#reportrange span').html(start.format('DD MMM, YYYY') + ' - ' + end.format('DD MMM, YYYY'));
        }

        // Reload table WITHOUT filters
        DataaTable.ajax.url("{{ route('customers.index') }}").load();

        // Reset export/print URLs (NO params)
        $('#excel-button').attr('href', "{{ route('customers.export') }}");
        $('#print-button').attr('href', "{{ route('customers.print') }}");
    });


    $('#citiwise-filter-form').on('submit', function(e) {
        e.preventDefault();

        var picker = $('#reportrange').data('daterangepicker');

        var from_date = '';
        var to_date = '';

        if (picker && picker.startDate && picker.endDate) {
            from_date = picker.startDate.format('YYYY-MM-DD');
            to_date = picker.endDate.format('YYYY-MM-DD');
        }

        var address_id = $('#address_id').val() || '';
        var customer_id = $('#customer_id').val() || '';

        var params = {
            customer_id: customer_id,
            address_id: address_id,
            from_date: from_date,
            to_date: to_date
        };

        //  DataTable reload
        DataaTable.ajax.url("{{ route('customers.index') }}?" + $.param(params)).load();

        //  IMPORTANT: Avoid double slashes
        var exportUrl = "{{ route('customers.export') }}"
            + '/' + (customer_id || 'null')
            + '/' + (address_id || 'null')
            + '/' + (from_date || 'null')
            + '/' + (to_date || 'null');

        var printUrl = "{{ route('customers.print') }}"
            + '/' + (customer_id || 'null')
            + '/' + (address_id || 'null')
            + '/' + (from_date || 'null')
            + '/' + (to_date || 'null');

        $('#excel-button').attr('href', exportUrl);
        $('#print-button').attr('href', printUrl);

        //  NEW: Invoice print update
        var invoicePrintUrl = "{{ route('orders.allprint') }}"
                + '?customer_id=' + encodeURIComponent(customer_id)
                + '&from_date=' + encodeURIComponent(from_date)
                + '&to_date=' + encodeURIComponent(to_date);
                + '&sendwhatsapp=true';

        $('.invoice-print-btn').attr('href', invoicePrintUrl);


    });

    // Trgigger Submit on ready Function
    // $('#apply-filter').submit();
    
});



</script>
<script type="text/javascript">
        $(function() {
            //  var date = '{{ config("app.start_date")}}'; 
            var date = moment();
            var start = moment(date, 'YYYY-MM-DD'); /*.moment().startOf('month')*/
            var end = moment();

            var oldestStartDate = moment('{{ config("app.oldest_start_date") }}', 'YYYY-MM-DD');
            
            function cb(start, end) {
                $('#reportrange span').html(start.format('DD MMM, YYYY') + ' - ' + end.format('DD MMM, YYYY'));
            }

            $('#reportrange').daterangepicker({
                startDate: start,
                endDate: end,
                ranges: {
                'Today': [moment(), moment()],
                'Yesterday': [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
                'Last 7 Days': [moment().subtract(6, 'days'), moment()],
                'Last 15 Days': [moment().subtract(14, 'days'), moment()],
                'This Month': [moment().startOf('month'), moment().endOf('month')],
                'Last Month': [moment().subtract(1, 'month').startOf('month'), moment().subtract(1, 'month').endOf('month')],
                'Last 3 Month': [moment().subtract(3, 'month').startOf('month'), moment().subtract(1, 'month').endOf('month')],
                'Last 6 Month': [moment().subtract(6, 'month').startOf('month'), moment().subtract(1, 'month').endOf('month')],
                'Last 1 year': [moment().subtract(1, 'year').startOf('year'), moment().subtract(1, 'year').endOf('year')],
                'This Year': [moment().startOf('year'), moment().endOf('year')],
                'All Time': [oldestStartDate, moment()]
                }
            }, cb);

            cb(start, end);

        });
        // var defaultStartDate = moment('{{ config("app.start_date") }}', 'YYYY-MM-DD');
        // var defaultEndDate = moment();
        var date = moment();
        var defaultStartDate = moment(date, 'YYYY-MM-DD');;
        var defaultEndDate = moment();

</script>


<script>
$(document).ready(function () {
    $(".filter-customer-select").select2({
            matcher: function(params, data) {

                if ($.trim(params.term) === '') {
                    return data;
                }

                if (!data.element) {
                    return data;
                }

                var term = params.term.toLowerCase();

                // visible text (name)
                var text = data.text.toLowerCase();

                // hidden phone values
                var phone = $(data.element).data('phone')?.toString() || '';
                var phone2 = $(data.element).data('phone2')?.toString() || '';

                if (
                    text.includes(term) ||
                    phone.includes(term) ||
                    phone2.includes(term)
                ) {
                    return data;
                }

                return null;
            }
        })
        .on('select2:open', function () {
        let a = $(this).data('select2');
        if (!$('.select2-link').length) {
            a.$results.parents('.select2-results')
                .append('<div class="select2-link2"><button class="btns addNewCustomerBtn get-customer"><i class="fa fa-plus-circle"></i> Add New</button></div>');
        }
    });


    $(document).on('click', '.select2-container .get-customer', function (e) {
            e.preventDefault();
            var gethis = $(this);
            var hrefUrl = "{{ route('customers.create') }}";
            $('.modal-backdrop').remove();
            $.ajax({
                type: 'get',
                url: hrefUrl,
                dataType: 'json',
                success: function (response) {
                    if(response.success) {
                        //$("body").addClass("modal-open");
                        $('.popup_render_div').html(response.htmlView);
                        // Show the first modal
                        $('.popup_render_div #centerModal').modal('show');
                        // Initialize select2 for the first modal
                        $(".js-example-basic-single").select2({
                        dropdownParent: $('.popup_render_div #centerModal') // Set the dropdown parent to the modal
                        }).on('select2:open', function () {
                            let a = $(this).data('select2');
                            if (!$('.select2-link').length) {
                                a.$results.parents('.select2-results')
                                .append('<div class="select2-link2"><button class="btns get-city close-select2"><i class="fa fa-plus-circle"></i> Add New</button></div>');
                            }
                        });
                    }
                }
            });

            // $('#invoice-filter-form #customer_id').select2('close');
            $('.filter-customer-select').select2('close');
    });

});

 // Single Customer Invoice Print
$('#invoice-print').printPage();
$(document).on('click','.print-invoice-btn', function(e){
    e.preventDefault();

    var actionurl = $(this).data('href');

    $.ajax({
        url: actionurl,
        method: 'GET',
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        },
        success: function (response) {

            //  remove old iframe (important)
            $('.printFrame').remove();

            //  Create iframe
            var printFrame = $('<iframe>', {
                name: 'myiframe',
                class: 'printFrame',
                width: '100%',
                height: '100%',
            });

            $('body').append(printFrame);
            $('body .printFrame').css('display', 'none');

            //  response is now HTML directly
            printFrame.contents().find('body').html(response);

            printFrame.focus();
            printFrame.get(0).contentWindow.print();
        },
        error: function (xhr, status, error) {
            console.error('Error fetching print:', error);
        }
    });
});

$(document).on('click', '.send-whatsapp-invoice', function () {

    var customer_id = $(this).data('customer');

    var picker = $('#reportrange').data('daterangepicker');

    var from_date = '';
    var to_date = '';

    if (picker && picker.startDate && picker.endDate) {
        from_date = picker.startDate.format('YYYY-MM-DD');
        to_date = picker.endDate.format('YYYY-MM-DD');
    }

    var url = "{{ route('customer.invoices.send.whatsapp') }}"
        + '?customer_id=' + encodeURIComponent(customer_id)
        + '&from_date=' + encodeURIComponent(from_date)
        + '&to_date=' + encodeURIComponent(to_date);

    $.ajax({
        url: url,
        method: 'GET',
        beforeSend: function () {
            // Optional loader
            $('.send-whatsapp-invoice').prop('disabled', true);
        },
        success: function (response) {

            if (response.success) {
                    iziToast.success({
                    title: 'All Invoices',
                    message: 'Successfully sent to customer on WhatsApp',
                    position: 'topRight'
                });
            } else {
                iziToast.error({
                    title: 'Error',
                    message: response.message || 'Failed to send invoices on WhatsApp',
                    position: 'topRight'
                });
            }

        },
        complete: function () {
            $('.send-whatsapp-invoice').prop('disabled', false);
        },
        error: function () {
            iziToast.error({
                title: 'Error',
                message: 'An error occurred while sending invoices on WhatsApp',
                position: 'topRight'
            });
        }
    });

});

</script>
@endsection
