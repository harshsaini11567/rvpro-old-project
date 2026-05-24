<?php

namespace App\Exports;

use App\Models\Order;
use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class CustomerInvoicesExport implements FromCollection, WithHeadings
{
    protected $customer_id;
    protected $from_date;
    protected $to_date;

    public function __construct($customer_id, $from_date, $to_date)
    {
        $this->customer_id = $customer_id;
        $this->from_date = $from_date;
        $this->to_date = $to_date;
    }

    public function collection()
    {
        $query = Order::query();

        if ($this->customer_id && $this->customer_id != 'null') {
            $query->where('customer_id', $this->customer_id);
        }

        if ($this->from_date && $this->from_date != 'null') {
            $query->whereDate('invoice_date', '>=', $this->from_date);
        }

        if ($this->to_date && $this->to_date != 'null') {
            $query->whereDate('invoice_date', '<=', $this->to_date);
        }

        if (!(auth()->user()->hasRole(config('app.roleid.super_admin')))) {
            $days = getSetting('invoice_allow_day_admin_accountant');
            $query->whereDate('invoice_date', '>=', now()->subDays($days));
        }

        $orders = $query->orderBy('id', 'asc')->get();

       $data = $orders->map(function ($order, $key) {

            return [
                '#' => $key + 1,
                'invoice_number' => $order->invoice_number ?? '',
                'invoice_date' => $order->invoice_date 
                    ? \Carbon\Carbon::parse($order->invoice_date)->format('d-m-Y') 
                    : '',
                'created_at' => $order->created_at 
                    ? $order->created_at->format('d-m-Y h:i A') 
                    : '',
                'total_amount' => $order->grand_total ?? 0,
            ];
        });

        //  ADD TOTAL ROW
        $total = $orders->sum('grand_total');

        $data->push([
            '#' => '',
            'invoice_number' => '',
            'invoice_date' => '',
            'created_at' => trans('quickadmin.order.fields.total_amount'),
            'total_amount' => $total,
        ]);

        return $data;
    }

    public function headings(): array
    {
        return [
            '#',
            trans('quickadmin.order.fields.invoice_number'),
            trans('quickadmin.order.fields.invoice_date'),
            trans('quickadmin.customers.fields.created_at'),
            trans('quickadmin.order.fields.total_amount'),
        ];
    }
}