<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 14px;
            color: #333;
        }

        h2 {
            text-align: center;
            margin-bottom: 10px;
        }

        .info {
            margin-bottom: 15px;
        }

        .info p {
            margin: 2px 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        table, th, td {
            border: 1px solid #000;
        }

        th {
            /* background-color: #f2f2f2; */
        }

        th, td {
            padding: 6px;
            text-align: left;
        }

        .total {
            font-weight: bold;
            /* background-color: #f9f9f9; */
        }

        .no-data {
            text-align: center;
            padding: 10px;
        }
    </style>
</head>
<body>
<h2>Customer Invoice Report</h2>

<div class="info">
    <p><strong>@lang('quickadmin.customers.fields.name'):</strong> {{ $customer->name ?? '-' }} - {{ $customer->guardian_name ?? '-' }}</p>
    <p><strong>@lang('quickadmin.customers.fields.phone_number'):</strong> {{ $customer->phone ?? '-' }}</p>
    <p><strong>@lang('quickadmin.customers.fields.address'):</strong> {{ $customer->address->address ?? '-' }}</p>
    {{-- <p><strong>Guardian Name:</strong> {{ $customer->guardian_name ?? '-' }} <strong></p> --}}
</div>

<table>
    <thead>
        <tr>
            <th>#</th>
            <th>@lang('quickadmin.order.fields.invoice_date')</th>
            <th>@lang('quickadmin.order.fields.invoice_number')</th>
            {{-- <th>Created At</th> --}}
            <th>@lang('quickadmin.order.fields.total_amount')</th>
        </tr>
    </thead>

    <tbody>
        @forelse($customer->orders as $key => $order)
            <tr>
                <td>{{ $key + 1 }}</td>
                <td>
                    {{ $order->invoice_date 
                        ? \Carbon\Carbon::parse($order->invoice_date)->format('d-m-Y') 
                        : '-' }}
                </td>
                <td>{{ $order->invoice_number ?? '-' }}</td>
                {{-- <td>
                    {{ $order->invoice_date 
                        ? \Carbon\Carbon::parse($order->created_at)->format('d-m-Y h:i A') 
                        : '-' }}
                </td> --}}
                {{-- <td>₹{{ rtrim(rtrim(number_format($order->grand_total ?? 0, 2), '0'), '.') }}</td> --}}
                <td>₹{{ handleDataTypeTwoDigit($order->grand_total ?? 0) }}</td>

            </tr>
        @empty
            <tr>
                <td colspan="4" class="no-data">No invoices found</td>
            </tr>
        @endforelse
    </tbody>

    <tfoot>
        <tr class="total">
            <td colspan="3">@lang('quickadmin.order.fields.total_amount')</td>
            {{-- <td>₹{{ rtrim(rtrim(number_format($customer->orders->sum('grand_total') ?? 0, 2), '0'), '.') }}</td> --}}
            <td>₹{{ handleDataTypeTwoDigit($customer->orders->sum('grand_total') ?? 0) }}</td>
        </tr>
    </tfoot>
</table>


<div style="margin-top: 50px; width:100%; ">

    {{-- WhatsApp QR --}}
    @if(!empty($whatsappUrl))
        <div style="width: 50%;float: left;">
            <p><strong>WhatsApp</strong></p>
            <img src="{{ asset($whatsappUrl) }}" width="100" height="100">
        </div>
    @endif

    {{-- Instagram QR --}}
    @if(!empty($instagramUrl))
        <div style="width: 50%; float: right;text-align: right;">
            <p><strong>Instagram</strong></p>
            <img src="{{ asset($instagramUrl) }}" width="100" height="100">
        </div>
    @endif

</div>


</body>
</html>