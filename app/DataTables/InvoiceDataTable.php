<?php

namespace App\DataTables;

use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Illuminate\Support\Facades\Gate;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Button;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Html\Editor\Editor;
use Yajra\DataTables\Html\Editor\Fields;
use Yajra\DataTables\Services\DataTable;

class InvoiceDataTable extends DataTable
{
    public $paramValue = null;
    /**
     * Build the DataTable class.
     *
     * @param QueryBuilder $query Results from query() method.
     */
    public function dataTable(QueryBuilder $query)
    {
        return datatables()
        ->eloquent($query)
            ->addIndexColumn()
            ->editColumn('invoice_number',function($order){
                $invoice_number= $order->invoice_number ?? "";
                $invnum = '<a class="" href="'.route('orders.edit', $order->id).'" title="'.trans('quickadmin.qa_edit').'">'.$invoice_number.'</a>';

                return $invnum;
            })
            ->addColumn('phone',function($order){
                $customer = $order->customer;
                return $customer ? $customer->phone . ($customer->phone2 ? ' / ' . $customer->phone2 : '') : "";
            })
            ->addColumn('customer.full_name',function($order){
                $customer = $order->customer;
                return $customer ? $customer->full_name : "";
            })
            ->editColumn('created_at', function ($order) {
                return $order->created_at->format('d-m-Y h:i A');
            })
            ->editColumn('grand_total', function ($order) {
                // return rtrim(rtrim(number_format($order->grand_total ?? 0, 2), '0'), '.');
                return handleDataTypeTwoDigit($order->grand_total ?? 0);
            })
            ->addColumn('action',function($order){
                $customer = $order->customer;
                $action =view('admin.order.partials.actions',compact('order','customer'))->render();
                return $action;
            })
            ->filterColumn('created_at', function ($query, $keyword) {
                $query->whereRaw("DATE_FORMAT(orders.created_at,'%d-%M-%Y') like ?", ["%$keyword%"]); //date_format when searching using date
            })
            ->filterColumn('customer.full_name', function ($query, $keyword) {
                $parts = explode('-', $keyword);
                $onlyname = $parts[0];
                $query->whereHas('customer', function ($q) use ($onlyname) {
                    $q->where('customers.name', 'like', "%$onlyname%");
                });
            })
            ->filterColumn('phone', function ($query, $keyword) {
                $query->whereHas('customer', function ($q) use ($keyword) {
                    $q->where('phone', 'like', "%{$keyword}%")
                      ->orWhere('phone2', 'like', "%{$keyword}%");
                });
            })
            ->rawColumns(['action','invoice_number']);
    }

    // public function query(Order $model): QueryBuilder
    // {
    //     $query = $model->newQuery();

    //     //  Set default dates if not provided in the request
    //     $fromDate = request()->from_date ?? Carbon::today()->toDateString();
    //     $toDate   = request()->to_date ?? Carbon::today()->toDateString();

    //     if (request()->customer_id) {
    //         $query->where('customer_id', request()->customer_id);
    //     }

    //     //  Always apply date filter (default = today)
    //     $query->whereBetween('invoice_date', [$fromDate, $toDate]);

    //     if (auth()->user()->hasRole([config('app.roleid.admin'), config('app.roleid.accountant')])) {
    //         $days = getSetting('invoice_allow_day_admin_accountant');
    //         $query->whereDate('invoice_date', '>=', now()->subDays($days));
    //     }

    //     return $query
    //         ->with('customer')
    //         ->orderByDesc('invoice_date');
    // }

    public function query(Order $model): QueryBuilder
    {
        $query = $model->newQuery();

        $fromDate = request()->from_date ?? Carbon::today()->toDateString();
        $toDate   = request()->to_date ?? Carbon::today()->toDateString();

        // Detect "All Time"
        // $isAllTime = $fromDate == config('app.oldest_start_date');

        if (request()->customer_id) {
            $query->where('customer_id', request()->customer_id);
        }

        // Always apply date filter
        $query->whereBetween('invoice_date', [$fromDate, $toDate]);

        if (auth()->user()->hasRole([config('app.roleid.admin'), config('app.roleid.accountant')])) {
            $days = getSetting('invoice_allow_day_admin_accountant');
            $query->whereDate('invoice_date', '>=', now()->subDays($days));
        }

        // Join customer for sorting
        $query->leftJoin('customers', 'orders.customer_id', '=', 'customers.id')
            ->select('orders.*');

        //  Conditional sorting
        // if ($isAllTime) {
        //     $query->orderBy('customers.name')
        //         ->orderBy('customers.guardian_name');
        // } else {
            $query->orderByDesc('invoice_date');
        // }

        return $query->with('customer');
    }

    /**
     * Optional method if you want to use the html builder.
     */
    public function html(): HtmlBuilder
    {
        return $this->builder()
        ->setTableId('orders-table')
        ->parameters([
            'responsive' => true,
            'pageLength' => 70,
            'lengthMenu' => [[10, 25, 50, 70, 100, -1], [10, 25, 50, 70, 100, 'All']],
        ])
        ->columns($this->getColumns())
        ->minifiedAjax()
        ->dom('lfrtip')
        ->orderBy(1);
        // ->selectStyleSingle()
    }

    /**
     * Get the dataTable columns definition.
     */
    public function getColumns()
    {
        return [
                Column::make('DT_RowIndex')->title(trans('quickadmin.qa_sn'))->orderable(false)->searchable(false),
                Column::make('invoice_number')->title(trans('quickadmin.order.fields.invoice_number')),
                Column::make('customer.full_name')->title(trans('quickadmin.order.fields.customer_name'))->width('260px'),
                // Column::make('phone')->title(trans('quickadmin.customers.fields.ph_num'))->searchable(true),
                Column::make('phone')->name('phone')->title(trans('quickadmin.customers.fields.ph_num'))->width('120px')->searchable(true),
                Column::make('created_at')->title(trans('quickadmin.order.fields.created_at')),
                Column::make('grand_total')->title(trans('quickadmin.order.fields.amount'))->width('100px'),
                Column::computed('action')
                ->exportable(false)
                ->printable(false)
                ->width(60)
                ->addClass('text-center')->title(trans('quickadmin.qa_action')),
            ];

    }

    /**
     * Get the filename for export.
     */
    protected function filename(): string
    {
        return 'Invoice_' . date('YmdHis');
    }
}
