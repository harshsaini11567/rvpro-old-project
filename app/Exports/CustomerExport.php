<?php

namespace App\Exports;

use App\Models\Customer;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class CustomerExport implements FromCollection , WithHeadings
{
    /**
    * @return \Illuminate\Support\Collection
    */
    protected $customer_id,$address_id, $from_date, $to_date;

    public function __construct($customer_id, $address_id, $from_date, $to_date)
    {
        $this->customer_id = $customer_id;
        $this->address_id  = $address_id;
        $this->from_date   = $from_date;
        $this->to_date     = $to_date;
    }


    //  public function collection()
    // {
    //     $query = Customer::with('address')

    //         // CUSTOMER FILTER
    //         ->when($this->customer_id, function ($q) {
    //             $q->where('id', $this->customer_id);
    //         })

    //         // ADDRESS FILTER
    //         ->when($this->address_id, function ($q) {
    //             $q->where('address_id', $this->address_id);
    //         })

    //         // FILTERED COUNT (only orders in range)
    //         ->withCount(['orders as orders_count' => function ($q) {
    //             if (!empty($this->from_date)) $q->whereDate('invoice_date', '>=', $this->from_date);
    //             if (!empty($this->to_date))   $q->whereDate('invoice_date', '<=', $this->to_date);
    //         }])

    //         // FILTERED SUM
    //         ->withSum(['orders as orders_sum_grand_total' => function ($q) {
    //             if (!empty($this->from_date)) $q->whereDate('invoice_date', '>=', $this->from_date);
    //             if (!empty($this->to_date))   $q->whereDate('invoice_date', '<=', $this->to_date);
    //         }], 'grand_total')

    //         // LATEST INVOICE DATE (for sorting)
    //         ->withMax(['orders as latest_invoice_date' => function ($q) {
    //             if (!empty($this->from_date)) $q->whereDate('invoice_date', '>=', $this->from_date);
    //             if (!empty($this->to_date))   $q->whereDate('invoice_date', '<=', $this->to_date);
    //         }], 'invoice_date')

    //         // ONLY CUSTOMERS WITH ORDERS
    //         ->having('orders_count', '>', 0)

    //         // ORDER BY LATEST INVOICE FIRST
    //         ->orderByDesc('latest_invoice_date')
    //         ->get();

    //     return $query->map(function ($customer, $key) {
    //         return [
    //             '#' => $key + 1,
    //             'Name' => $customer->name ?? '',
    //             'Guardian' => $customer->guardian_name ?? '',
    //             'Phone' => $customer->phone ?? '',
    //             'Phone 2' => $customer->phone2 ?? '',
    //             'Address' => $customer->address->address ?? '',
    //             'Total Invoices' => $customer->orders_count ?? 0,
    //             'Total Amount' => $customer->orders_sum_grand_total ?? 0,
    //         ];
    //     });
    // }

    public function collection()
    {
        //  Detect All Time
        $isAllTime = $this->from_date == config('app.oldest_start_date');

        $query = Customer::with('address')

            // CUSTOMER FILTER
            ->when($this->customer_id, function ($q) {
                $q->where('id', $this->customer_id);
            })

            // ADDRESS FILTER
            ->when($this->address_id, function ($q) {
                $q->where('address_id', $this->address_id);
            })

            // COUNT
            ->withCount(['orders as orders_count' => function ($q) use ($isAllTime) {
                if (!$isAllTime) {
                    if (!empty($this->from_date)) $q->whereDate('invoice_date', '>=', $this->from_date);
                    if (!empty($this->to_date))   $q->whereDate('invoice_date', '<=', $this->to_date);
                }
            }])

            // SUM
            ->withSum(['orders as orders_sum_grand_total' => function ($q) use ($isAllTime) {
                if (!$isAllTime) {
                    if (!empty($this->from_date)) $q->whereDate('invoice_date', '>=', $this->from_date);
                    if (!empty($this->to_date))   $q->whereDate('invoice_date', '<=', $this->to_date);
                }
            }], 'grand_total')

            // MAX invoice_date
            ->withMax(['orders as latest_invoice_date' => function ($q) use ($isAllTime) {
                if (!$isAllTime) {
                    if (!empty($this->from_date)) $q->whereDate('invoice_date', '>=', $this->from_date);
                    if (!empty($this->to_date))   $q->whereDate('invoice_date', '<=', $this->to_date);
                }
            }], 'invoice_date')

            //  NEW: MAX created_at (time)
            ->withMax(['orders as latest_created_at' => function ($q) use ($isAllTime) {
                if (!$isAllTime) {
                    if (!empty($this->from_date)) $q->whereDate('invoice_date', '>=', $this->from_date);
                    if (!empty($this->to_date))   $q->whereDate('invoice_date', '<=', $this->to_date);
                }
            }], 'created_at')

            // ONLY CUSTOMERS WITH ORDERS
            ->having('orders_count', '>', 0);

        //  SORTING
        if ($isAllTime) {
            $query->orderBy('name')
                ->orderBy('guardian_name');
        } else {
            $query->orderByDesc('latest_invoice_date')
                ->orderByDesc('latest_created_at'); //  time priority
        }

        $customers = $query->get();

        return $customers->map(function ($customer, $key) {
            return [
                '#' => $key + 1,
                'Name' => $customer->name ?? '',
                'Guardian' => $customer->guardian_name ?? '',
                'Phone' => $customer->phone ?? '',
                'Phone 2' => $customer->phone2 ?? '',
                'Address' => $customer->address->address ?? '',
                'Total Invoices' => $customer->orders_count ?? 0,
                'Total Amount' => $customer->orders_sum_grand_total ?? 0,
            ];
        });
    }


    // public function headings(): array
    // {
    //     return [trans('quickadmin.qa_sn') , trans('quickadmin.customers.fields.name') , trans('quickadmin.customers.fields.guardian_name') , trans('quickadmin.customers.fields.ph_num'), trans('quickadmin.customers.fields.phone2'), trans('quickadmin.customers.fields.address')];
    // }
    public function headings(): array
    {
        return [
            trans('quickadmin.qa_sn'),
            trans('quickadmin.customers.fields.name'),
            trans('quickadmin.customers.fields.guardian_name'),
            trans('quickadmin.customers.fields.ph_num'),
            trans('quickadmin.customers.fields.phone2'),
            trans('quickadmin.customers.fields.address'),
            trans('quickadmin.customers.fields.total_invoices'),
            trans('quickadmin.customers.fields.total_invoices_amount')
        ];
    }
    
}
