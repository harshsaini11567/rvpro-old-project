@extends('layouts.print-view.print-layout')
@section('title')@lang('quickadmin.order-management.fields.list')@endsection

@section('custom_css')
<!-- <style>
    @media print {
    @page {
        size: A5;
        margin:0 auto;
    }

    html, body {
        margin: 0;
        padding: 0;
    }

    body{
        display: flex;
        align-items: center;
        justify-content: start;
        flex-direction:column;
    }

    html
    {
        zoom:75%;
    }

    table{
        width: 100%;
    }
}
</style> -->
@endsection

@section('content')
    <div class="page-header">
        <header style="padding: 1px 0; max-width: 100%; margin: 0 auto;">
            <h2 style="margin: 0;color: #2a2a33;font-size: 18px;font-weight: bold; text-align:center;"><strong><u>@lang('quickadmin.order.invoice') {{$customer_name ? ' - '.$customer_name : '' }} </u> </strong></h2>
        </header>
    </div>
    <main class="main" style="max-width: 100%;margin: 0 auto;padding: 40px 0;padding-top: 5px;">
        <table cellpadding="0" cellspacing="0" width="100%" style="color: #000;font-size: 15px;">
            <tbody>
                <tr>
                    <td colspan="4"><div class=""style="color: #2a2a33;font-size: 18px; text-align:{{ $singleCustomerView ? 'center' : 'left' }}; padding-bottom: {{ $singleCustomerView ? '20px' : '5px' }}; font-weight: bold;">@lang('quickadmin.order.fields.duration') : {{ $duration}}</div></td>
                </tr>

                {{-- @if(!$singleCustomerView) --}}
                <tr>
                    <td colspan="4" style="padding-bottom: 5px"><div class="" style="color: #2a2a33;font-size: 18px; text-align:left; font-weight: bold;">@lang('quickadmin.order.fields.customer'): {{ $customer_name }}</div></td>
                </tr>
                {{-- @endif --}}

                @if($singleCustomerView)
                    @php
                        $ph1= $customer->phone  ?? "";
                        $ph2= $customer->phone2 ? ' / '.$customer->phone2 : "";
                        $phone= $ph1.$ph2;
                    @endphp
                    <tr>
                        <td colspan="4" style="padding-bottom: 5px"><div class="" style="color: #2a2a33;font-size: 18px; text-align:left; font-weight: bold;">@lang('quickadmin.customers.fields.guardian'): {{ $customer->guardian_name }}</div></td>
                    </tr>
                    <tr>
                        <td colspan="4" style="padding-bottom: 5px"><div class="" style="color: #2a2a33;font-size: 18px; text-align:left; font-weight: bold;">@lang('quickadmin.customers.number'): {{ $phone }}</div></td>
                    </tr>
                    <tr>
                        <td colspan="4" style="padding-bottom: 20px"><div class="" style="color: #2a2a33;font-size: 18px; text-align:left; font-weight: bold;">@lang('quickadmin.customers.fields.address'): {{ $customer->address->address }}</div>
                        </td>
                    </tr>                    
                @endif

                <tr>
                    <th style="padding: 8px;border: 1px solid #000;border-right: none;" align="left">@lang('quickadmin.qa_sn')</th>
                    <th style="padding: 8px;border: 1px solid #000;border-right: none;" align="center">@lang('quickadmin.order.fields.invoice_number')</th>
                    @if(!$singleCustomerView)
                    <th style="padding: 8px;border: 1px solid #000;border-right: none;" align="center">@lang('quickadmin.order.fields.customer_name')</th>
                    @endif
                    <th style="padding: 8px;border: 1px solid #000;border-right: none;" align="center">@lang('quickadmin.customers.fields.created_date')</th>
                    <th style="padding: 8px;border: 1px solid #000;" align="center">@lang('quickadmin.order.fields.total_price')</th>
                </tr>

                @forelse ($allorders as $key => $order)
                <tr>
                    <td style="padding: 8px;border: 1px solid #000;border-right: none;" align="left">{{ $key + 1 }}</td>
                    <td style="padding: 8px;border: 1px solid #000;border-right: none;" align="center">{{  $order->invoice_number ?? '' }}</td>
                    @if(!$singleCustomerView)
                    <td style="padding: 8px;border: 1px solid #000;border-right: none;" align="center">{{ $order->customer ? $order->customer->full_name : ''}}</td>
                    @endif
                    <td style="padding: 8px;border: 1px solid #000;border-right: none;" align="center">{{ $order->created_at->format('d-m-Y h:i A') }}</td>
                    <td style="padding: 8px;border: 1px solid #000;" align="center">{{ handleDataTypeTwoDigit($order->grand_total ?? 0, false) }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="{{ !$singleCustomerView ? 4 : 3 }}" style="padding: 8px;border: 1px solid #000;border-top: none;" align="center">No Record Found!</td>
                </tr>
                @endforelse
                @if($showGrandTotal ?? true)
                 <tr>
                    <th colspan="{{ !$singleCustomerView ? 4 : 3 }}" style="padding: 8px;border: 1px solid #000;border-right: none; font-size: 20px;" align="right">@lang('quickadmin.order.fields.grand_total')</th>
                    <th style="padding: 8px 2px;border: 1px solid #000; font-size: 20px;" align="center">
                        {{ handleDataTypeTwoDigit($sumGrandTotal ?? 0, false) }}
                    </th>
                </tr> 
                @endif
            </tbody>
        </table>

        {{-- <div style="margin-top: 50px; width:100%; ">


            @if(!empty($whatsappUrl))
                <div style="width: 50%;float: left;">
                    <p><strong>WhatsApp</strong></p>
                    <img src="{{ asset($whatsappUrl) }}" width="100" height="100">
                </div>
            @endif


            @if(!empty($instagramUrl))
                <div style="width: 50%; float: right;text-align: right;">
                    <p><strong>Instagram</strong></p>
                    <img src="{{ asset($instagramUrl) }}" width="100" height="100">
                </div>
            @endif

        </div> --}}

    </main>
@endsection
