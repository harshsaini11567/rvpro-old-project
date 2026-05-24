@extends('layouts.app')
@section('title')@lang('quickadmin.customers.customer_view') @endsection
@section('customCss')
<meta name="csrf-token" content="{{ csrf_token() }}">
@endsection
<style>
    /* Force vertical borders */
    .table-bordered td,
    .table-bordered th {
        border: 1px solid #dee2e6 !important;
    }
    /* Ensure vertical lines are visible */
    .table-bordered tr td + td,
    .table-bordered tr th + th {
        border-left: 1px solid #dee2e6 !important;
    }
    .invoice_num_edit {
        color: #121212 ;
    }
    .invoice_num_edit:hover {
        color: #d30000 ;
    }
</style>
@section('main-content')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<section class="section">
    <div class="section-body">
        <div class="row">
            <div class="col-12 col-md-12 col-lg-12">
                <div class="card">
                    <div class="card-body">
                        <h5><strong>@lang('quickadmin.customers.fields.name'):</strong> {{ $customer->name }}</h5>
                        <h5><strong>@lang('quickadmin.customers.fields.guardian_name'):</strong> {{ $customer->guardian_name }}</h5>
                        <h5><strong>@lang('quickadmin.customers.fields.phone_number'):</strong> {{ $customer->phone }}</h5>
                        <h5><strong>@lang('quickadmin.customers.fields.address'):</strong> {{ $customer->address->address ?? 'N/A' }}</h5>
                    </div>

                    <div class="card mt-3">
                        <div class="card-header">
                            <h4>Invoices / Orders</h4>
                        </div>

                        <div class="card-body">
                            <div class="text-end mb-3 d-flex justify-content-start flex-wrap" style="gap: 15px">
                                <a href="{{ route('customers.print.preview', $customer->id) }}" target="_blank" class="btn btn-primary d-flex justify-content-center align-items-center">
                                    <i class="fas fa-print text-white"></i>&nbsp;&nbsp;Print Preview
                                </a>
                                <button onclick="sendWhatsApp({{ $customer->id }})"
                                    class="btn btn-success d-flex justify-content-center align-items-center"
                                    style="border-radius: 0; width:120px;">
                                    <i class="fab fa-whatsapp text-white"></i>&nbsp;&nbsp;WhatsApp
                                </button>
                                <button class="btn btn-primary d-flex justify-content-center align-items-center" onclick="sendEmail({{ $customer->id }})" style="border-radius: 0; width:120px;">
                                    <i class="fas fa-envelope text-white"></i>&nbsp;&nbsp;Send Email
                                </button>
                         
                                 <a href="{{ route('customer.invoices.allexport', ['customer_id' => $customer->id]) }}" class="btn btn-success d-flex justify-content-center align-items-center" style="border-radius: 0; width:120px;">
                                    <i class="fas fa-file-excel text-white"></i>&nbsp;&nbsp;Export Excel
                                </a>
                            </div>
                            <div id="print-area ">
                                <div class="table-responsive">
                                    <table class="table table-bordered">
                                        <thead>
                                            <tr>
                                                <th>#</th>
                                                <th>@lang('quickadmin.order.fields.invoice_number')</th>
                                                <th>@lang('quickadmin.order.fields.invoice_date')</th>
                                                <th>@lang('quickadmin.customers.fields.created_at')</th>
                                                <th>@lang('quickadmin.order.fields.total_amount')</th>
                                                {{-- <th>Actions</th> --}}
                                            </tr>
                                        </thead>

                                        <tbody>
                                            @foreach($customer->orders as $key => $order)
                                            <tr>
                                                <td>{{ $key + 1 }}</td>
                                                <td>
                                                    {{-- {{ $order->invoice_number }} --}}
                                                    <a class="invoice_num_edit" href="{{ route('orders.edit', $order->id) }}" title="{{ trans('quickadmin.qa_edit') }}">{{ $order->invoice_number }}</a>
                                                </td>
                                                <td>{{ \Carbon\Carbon::parse($order->invoice_date)->format('d-m-Y') }}</td>
                                                <td>{{ \Carbon\Carbon::parse($order->created_date)->format('d-m-Y h:i A') }}</td>
                                                <td>{{ number_format($order->grand_total, 2) }}</td>
                                                {{-- <td>
                                               
                                                    <div class="d-flex justify-content-center">

                                                        @can('invoice_print')
                                                            <a class="btn btn-icon btn-info print-invoice-btn p-1 px-2" 
                                                            data-href="{{ route('orders.orderdetailprint', $order->id) }}" 
                                                            title="@lang('quickadmin.qa_print')">
                                                            <x-svg-icon icon="invoice-print" />
                                                            </a>
                                                        @endcan

                                                        @can('invoice_share')
                                                            <a class="btn btn-icon share-order-btn p-1 px-2 mx-1" 
                                                            data-toggle="modal" 
                                                            data-target="#ShareInvoiceModal{{ $order->id }}" 
                                                            title="@lang('quickadmin.qa_share')">
                                                            <x-svg-icon icon="share" />
                                                            </a>

                                                            <div class="modal fade share-modal" id="ShareInvoiceModal{{ $order->id }}" tabindex="-1" role="dialog" aria-hidden="true">
                                                                <div class="modal-dialog modal-dialog-centered modal-sm" role="document">
                                                                    <div class="modal-content">
                                                                        <div class="modal-header">
                                                                            <h5 class="modal-title">@lang('quickadmin.order.share_invoice')</h5>
                                                                            <button class="close" data-dismiss="modal" aria-label="Close">
                                                                                <span aria-hidden="true">&times;</span>
                                                                            </button>
                                                                        </div>
                                                                        <div class="modal-body">
                                                                            <div class="shareblock">
                                                                                <div class="btnbk">
                                                                                    <a href="javascript:void(0);" 
                                                                                    data-order-id="{{ $order->id }}" 
                                                                                    data-href="{{ route('orders.share-email', $order->id) }}" 
                                                                                    class="btn btn-danger text-white btn-block share-email-btn">
                                                                                    <x-svg-icon icon="mail" />
                                                                                    </a>
                                                                                </div>
                                                                                <div class="btnbk">
                                                                                    <a href="javascript:void(0);" 
                                                                                    class="btn btn-success btn-block share-whatsapp-btn" 
                                                                                    data-order-id="{{ $order->id }}" 
                                                                                    data-recipient-number="{{ $order->customer->phone ?? '' }}" 
                                                                                    data-recipient-name="{{ $order->customer->name ?? '' }}" 
                                                                                    data-href="{{ route('orders.generate-pdf', $order->id) }}">
                                                                                    <x-svg-icon icon="whatsapp" />
                                                                                    </a>
                                                                                </div>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        @endcan

                                                        @can('invoice_delete')
                                                            <form action="{{ route('orders.destroy', $order->id) }}" method="POST" class="deleteForm d-flex p-1 mx-1">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button class="deleteBtn d-inline-flex align-items-center" 
                                                                        title="@lang('quickadmin.qa_delete')" 
                                                                        type="submit" 
                                                                        style="border:0; padding:0;">
                                                                    <x-svg-icon icon="delete" />
                                                                </button>
                                                            </form>
                                                        @endcan

                                                    </div>

                                                   
                                                </td> --}}
                                            </tr>
                                            @endforeach
                                        </tbody>

                                        <tfoot>
                                            <tr>
                                                <th colspan="4">@lang('quickadmin.order.fields.total_amount')</th>
                                                <th style="font-size: 18px; font-weight: bold;">
                                                    {{ number_format($customer->orders_sum_grand_total ?? $customer->orders->sum('grand_total'), 2) }}
                                                </th>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>

                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
</section>


@php
$qr = \App\Models\Setting::where('key','invoice_qr_code')->first();
$qrImage = $qr && $qr->image ? $qr->image->file_url : '';
@endphp
<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/izitoast/dist/css/iziToast.min.css">
<script src="https://cdn.jsdelivr.net/npm/izitoast/dist/js/iziToast.min.js"></script>

<script>
    function printInvoices() {
        let content = document.getElementById('print-area').innerHTML;
        let qrImage = @json($qrImage);

        let printWindow = window.open('', '', 'height=800,width=1000');

        printWindow.document.write(`
        <html>
        <head>
            <title>Customer Invoices</title>
            <style>
                body { font-family: Arial; padding: 20px; }
                table { width: 100%; border-collapse: collapse; margin-top: 20px; }
                table, th, td { border: 1px solid #000; }
                th, td { padding: 8px; text-align: center; }

                .qr-code { margin-top: 80px; }
            </style>
        </head>
        <body>
            <h2>Customer Invoice Report</h2>
            <p><strong>Name:</strong> {{ $customer->name }}</p>
            <p><strong>Phone:</strong> {{ $customer->phone }}</p>
            ${content}
            <div class="qr-code">
                <img id="qrImg" src="${qrImage}" width="100" height="100">
            </div>
        </body>
        </html>
    `);

        printWindow.document.close();

        // Wait for image to load
        let img = printWindow.document.getElementById('qrImg');

        function doPrint() {
            printWindow.focus();
            printWindow.print();

            // Close the window after printing or canceling
            printWindow.onafterprint = function() {
                printWindow.close();
            };
        }

        if (img) {
            img.onload = doPrint;
        } else {
            setTimeout(doPrint, 500);
        }
    }


    function sendEmail(customerId) {

        let url = "{{ route('customers.share.email', ':id') }}";
        url = url.replace(':id', customerId);

        $.ajax({
            url: url,
            type: 'GET',
            success: function(response) {

                if (response.success) {
                    showToaster(response.title, 'success', response.message);
                } else {
                    showToaster(response.title || 'Error', 'error', response.message);
                }
            },
            error: function(xhr) {

                let message = 'Failed to send email';

                if (xhr.responseJSON && xhr.responseJSON.message) {
                    message = xhr.responseJSON.message;
                }

                showToaster('Error', 'error', message);
            }
        });
    }
</script>

<script>
    function sendWhatsApp(customerId) {

        let url = "{{ route('customers.share.whatsapp', ':id') }}";
        url = url.replace(':id', customerId);

        iziToast.info({
            title: 'Sending...',
            message: 'Generating PDF & sending WhatsApp...',
            position: 'topRight',
            timeout: false
        });

        fetch(url, {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                }
            })
            .then(res => res.json())
            .then(data => {

                iziToast.destroy();

                if (data.success) {
                    iziToast.success({
                        title: 'Success',
                        message: data.message,
                        position: 'topRight'
                    });
                } else {
                    iziToast.error({
                        title: 'Error',
                        message: data.message,
                        position: 'topRight'
                    });
                }
            })
            .catch(() => {

                iziToast.destroy();

                iziToast.error({
                    title: 'Error',
                    message: 'Something went wrong!',
                    position: 'topRight'
                });
            });
    }
</script>

{{-- <script>
$(document).ready(function() {

    // ==========================
    // PRINT INVOICE
    // ==========================
    $(document).on('click', '.print-invoice-btn', function(e) {
        e.preventDefault();
        var actionurl = $(this).data('href');

        $.ajax({
            url: actionurl,
            method: 'GET',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            dataType: 'json',
            success: function(response) {
                if (response.status === true && response.pdf) {
                    // Create iframe
                    var printFrame = $('<iframe>', {
                        name: 'printFrame',
                        class: 'printFrame',
                        width: '100%',
                        height: '100%',
                        style: 'display:none;'
                    });

                    $('body').append(printFrame);
                    printFrame.contents().find('body').html(response.pdf);
                    printFrame[0].contentWindow.focus();
                    printFrame[0].contentWindow.print();

                    // Remove iframe after printing
                    setTimeout(function() {
                        printFrame.remove();
                    }, 1000);
                } else {
                    console.error('Error fetching PDF:', response.error);
                    alert('Failed to fetch invoice PDF.');
                }
            },
            error: function(xhr, status, error) {
                console.error('Error fetching PDF:', error);
                alert('Failed to fetch invoice PDF.');
            }
        });
    });

    // ==========================
    // DELETE ORDER
    // ==========================
 $(document).on('submit', '.deleteBtn ', function(e) {
        e.preventDefault();
        var formAction = $(this).attr('action');

        // SweetAlert2 confirmation
        Swal.fire({
            title: "{{ trans('messages.deletetitle') }}",
            text: "{{ trans('messages.areYouSure') }}",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, delete it!',
            cancelButtonText: 'No, cancel',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                // AJAX delete
                $.ajax({
                    url: formAction,
                    type: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function(response) {
                        var alertType = response['alert-type'];
                        var message = response['message'];
                        var title = "{{ trans('quickadmin.order.invoice') }}";
                        showToaster(title, alertType, message);

                        if (typeof dataTable !== 'undefined') {
                            dataTable.ajax.reload();
                        }
                    },
                    error: function(xhr) {
                        Swal.fire("{{ trans('quickadmin.order.invoice') }}", 'Something went wrong', 'error');
                    }
                });
            } 
        });

    });

});
</script> --}}

@endsection

@section('customJS')

@endsection