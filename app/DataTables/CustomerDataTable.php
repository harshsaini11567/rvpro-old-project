<?php

namespace App\DataTables;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Illuminate\Support\Facades\Gate;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Button;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Html\Editor\Editor;
use Yajra\DataTables\Html\Editor\Fields;
use Yajra\DataTables\Services\DataTable;

class CustomerDataTable extends DataTable
{
    /**
     * Build the DataTable class.
     *
     * @param QueryBuilder $query Results from query() method.
     */
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
         return (new EloquentDataTable($query))
            ->addIndexColumn()
            ->editColumn('name', function ($customer) {
                $ph1 = $customer->phone ?? '';
                $ph2 = $customer->phone2 ? ' / ' . $customer->phone2 : '';
                // $phone = $ph1 . $ph2;
                $address = $customer->address ? $customer->address->address : '';

                return ($customer->name ?? '') . ' - ' .
                    ($customer->guardian_name ?? '') 
                    // . ' (' . $address . ')' 
                    // ' (' . $phone . ')'
                    ;
            })
            ->editColumn('guardian_name',function($customer){
                return $customer->guardian_name ?? "";
            })
            ->editColumn('phone',function($customer){
                $ph1= $customer->phone  ?? "";
                $ph2= $customer->phone2 ? ' / '.$customer->phone2 : "";
                $phone= $ph1.$ph2;
                return $phone;
            })
            ->addColumn('address.address',function($customer){
                return $customer->address ? $customer->address->address : '';
            })
            ->addColumn('total_invoices', function ($customer) {
                return $customer->orders_count ?? 0;
            })
            ->addColumn('total_amount', function ($customer) {
                return handleDataTypeTwoDigit($customer->orders_sum_grand_total ?? 0);
            })
            ->editColumn('created_at', function ($customer) {
                return $customer->created_at->format('d-m-Y h:i A');
            })
            ->addColumn('action',function($customer){
                $action='';
                if (Gate::check('customer_view')) {
                    $viewIcon = view('components.svg-icon', ['icon' => 'view'])->render();
                    // $action .= '<a href="'.route('customers.show', $customer->id).'" class="btn btn-icon btn-info p-1 mx-1">'.$viewIcon.'</a>';
                    // $action .= '<a href="'.route('orders.index','customer_id=' . $customer->id).'" class="btn btn-icon btn-info p-1 mx-1">'.$viewIcon.'</a>';
                    $action .= '<a href="' . route('orders.index', ['customer_id' => $customer->id,'from_date'   => request()->from_date, 'to_date'=> request()->to_date,]) . '" class="btn btn-icon btn-info p-1 mx-1">' . $viewIcon . '</a>';
                }

                if (Gate::check('invoice_share')) {
                $whatsappIcon = view('components.svg-icon', ['icon' => 'green_whatsapp'])->render();
                $action .= '
                    <button 
                        type="button"
                        class="btn btn-sm whatsapp-btn send-whatsapp-invoice mx-1"
                        data-customer="'.$customer->id.'"
                    >
                        '.$whatsappIcon.'
                    </button>';
                }

                if (Gate::check('invoice_print')) {
                $printIcon = view('components.svg-icon', ['icon' => 'invoice-print'])->render();
                $action .= '<a href="javascript:void(0)"
                    data-href="' . route('orders.allprint', [
                        'customer_id' => $customer->id, 
                        'from_date'   => request()->from_date ?? '',
                        'to_date'     => request()->to_date ?? '',
                    ]) . '"
                    class="btn h-10 print-invoice-btn mx-1"
                    title="' . trans('quickadmin.qa_print') . '">' . $printIcon . '</a>';
                }
                // if (Gate::check('customer_edit')) {
                // $editIcon = view('components.svg-icon', ['icon' => 'edit'])->render();
                // $action .= '<button class="btn btn-icon btn-info edit-customers-btn mx-1" data-href="'.route('customers.edit', $customer->id).'">'.$editIcon.'</button>';
                // }
                if (Gate::check('customer_delete')) {
                $deleteIcon = view('components.svg-icon', ['icon' => 'delete'])->render();
                $action .= '<form action="'.route('customers.destroy', $customer->id).'" method="POST" class="deleteForm m-1">
                <button title="'.trans('quickadmin.qa_delete').'" class="btn btn-icon btn-danger record_delete_btn btn-sm mx-1">'.$deleteIcon.'</button>
                </form>';
                }
                
                return $action;
                })
            ->filterColumn('phone', function ($query, $keyword) {
                $query->where(function ($q) use ($keyword) {
                    $q->where('phone', 'like', "%{$keyword}%")
                    ->orWhere('phone2', 'like', "%{$keyword}%");
                });
            })
            ->filterColumn('address.address', function ($query, $keyword) {
                $query->whereHas('address', function ($q) use ($keyword) {
                    $q->where('address.address', 'like', "%$keyword%");
                });
            })
            ->filterColumn('created_at', function ($query, $keyword) {
                $query->whereRaw("DATE_FORMAT(customers.created_at,'%d-%M-%Y') like ?", ["%$keyword%"]); //date_format when searching using date
            })
            ->rawColumns(['action']);
    }

    public function query(Customer $model): QueryBuilder
    {
        $from = request()->from_date ?: now()->format('Y-m-d');
        $to   = request()->to_date   ?: now()->format('Y-m-d');

        // Detect "All Time"
        $isAllTime = $from == config('app.oldest_start_date');

        $query = $model->newQuery()
            ->with('address')

            ->when(request()->customer_id, function ($q) {
                $q->where('id', request()->customer_id);
            })

            ->when(request()->address_id, function ($q) {
                $q->where('address_id', request()->address_id);
            })

            // COUNT
            ->withCount(['orders as orders_count' => function ($q) use ($from, $to) {
                $q->whereBetween('invoice_date', [$from, $to]);
            }])

            // SUM
            ->withSum(['orders as orders_sum_grand_total' => function ($q) use ($from, $to) {
                $q->whereBetween('invoice_date', [$from, $to]);
            }], 'grand_total')

            // MAX invoice_date
            ->withMax(['orders as latest_invoice_date' => function ($q) use ($from, $to) {
                $q->whereBetween('invoice_date', [$from, $to]);
            }], 'invoice_date')

            // MAX created_at
            ->withMax(['orders as latest_created_at' => function ($q) use ($from, $to) {
                $q->whereBetween('invoice_date', [$from, $to]);
            }], 'created_at')

            ->having('orders_count', '>', 0);

        //  Apply sorting AFTER building query
        if ($isAllTime) {
            $query->orderBy('name')
                ->orderBy('guardian_name');
        } else {
            $query->orderByDesc('latest_invoice_date')
                ->orderByDesc('latest_created_at');
        }

        return $query;
    }

    public function html(): HtmlBuilder
    {
        return $this->builder()
            ->setTableId('customers-table')
            ->parameters([
                'responsive' => true,
                'pageLength' => 70,
                'lengthMenu' => [[10, 25, 50, 70, 100, -1], [10, 25, 50, 70, 100, 'All']],
            ])
            ->columns($this->getColumns())
            ->minifiedAjax()
            ->dom('lfrtip')
            // ->orderBy(1,'asc')
            ->selectStyleSingle();
    }

    public function getColumns(): array
    {
        return [
            Column::make('DT_RowIndex')->title(trans('quickadmin.qa_sn'))->orderable(false)->searchable(false),
            Column::make('name')->title(trans('quickadmin.customers.fields.name'))->width('240px'),
            // Column::make('guardian_name')->title(trans('quickadmin.customers.fields.guardian_name')),
            Column::make('address.address')->title(trans('quickadmin.customers.fields.address')),
            Column::make('phone')->name('phone')->title(trans('quickadmin.customers.fields.ph_num'))->width('140px'),
            // Column::make('created_at')->title(trans('quickadmin.customers.fields.created_at')),
            Column::make('total_invoices')->title(trans('quickadmin.customers.fields.total_invoices')),
            Column::make('total_amount')->title(trans('quickadmin.customers.fields.total_invoices_amount'))->width('150px'),
            Column::computed('action')
            ->exportable(false)
            ->printable(false)
            ->width(60)
            ->addClass('text-center')->title(trans('quickadmin.qa_action')),
        ];
    }

    protected function filename(): string
    {
        return 'Customer_' . date('YmdHis');
    }
}
