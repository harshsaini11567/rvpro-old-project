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

class PhoneBookDataTable extends DataTable
{
    /**
     * Build the DataTable class.
     *
     * @param QueryBuilder $query Results from query() method.
     */
    public function dataTable(QueryBuilder $query)
    {
        return (new EloquentDataTable($query))
        ->addColumn('checkbox', function ($customer) {
            return '<input type="checkbox" class="customer-checkbox" value="'.$customer->phone.'">';
        })
        ->addIndexColumn()
        ->editColumn('name',function($customer){
            return $customer->name ?? "";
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
            $address = $customer->address;
            return $address ? $address->address : '';
        })
        ->editColumn('created_at', function ($customer) {
            return $customer->created_at->format('d-m-Y h:i A');
        })
        ->addColumn('action',function($customer){
            $action='';
            if (Gate::check('customer_edit')) {
            $editIcon = view('components.svg-icon', ['icon' => 'edit'])->render();
            $action .= '<button class="btn btn-icon btn-info edit-customers-btn p-1 mx-1" data-href="'.route('customers.edit', $customer->id).'">'.$editIcon.'</button>';
            }
            if (Gate::check('customer_delete')) {
            $deleteIcon = view('components.svg-icon', ['icon' => 'delete'])->render();
            $action .= '<form action="'.route('customers.destroy', $customer->id).'" method="POST" class="deleteForm m-1">
            <button title="'.trans('quickadmin.qa_delete').'" class="btn btn-icon btn-danger record_delete_btn btn-sm">'.$deleteIcon.'</button>
            </form>';
            }
            // if (Gate::check('customer_whatsapp_sent')) {
            $whatsappIcon = view('components.svg-icon', ['icon' => 'green_whatsapp'])->render();
            $action .= '
            <form action="'.route('PhoneBook.share.whatsapp', $customer).'" method="POST" class="whatsappForm d-inline">
                '.csrf_field().'
               <button type="submit" class="btn btn-sm whatsapp-btn">
                    '.$whatsappIcon.'
                </button>
            </form>';
            // }
            return $action;
        })
        ->filterColumn('address.address', function ($query, $keyword) {
            $query->whereHas('address', function ($q) use ($keyword) {
                $q->where('address.address', 'like', "%$keyword%");
            });
        })
        ->filterColumn('phone', function ($query, $keyword) {
                $query->where(function ($q) use ($keyword) {
                    $q->where('phone', 'like', "%{$keyword}%")
                    ->orWhere('phone2', 'like', "%{$keyword}%");
                });
            })
        ->filterColumn('created_at.address', function ($query, $keyword) {
            $query->whereRaw("DATE_FORMAT(customers.created_at,'%d-%M-%Y') like ?", ["%$keyword%"]); //date_format when searching using date
        })
        ->rawColumns(['action','checkbox']);
    }

    public function query(Customer $model): QueryBuilder
    {
        $query = $model->newQuery()->with('address');

        if (request()->address_id) {
            $query->where('address_id', request()->address_id);
        }

        if (request()->customer_id) {
            $query->where('id', request()->customer_id);
        }

        return $query;
    }

    /**
     * Optional method if you want to use the html builder.
     */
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
        ->orderBy(1,'asc')
        ->selectStyleSingle();
    }


    /**
     * Get the dataTable columns definition.
     */
    public function getColumns(): array
    {
        return [
            Column::computed('checkbox')
            ->title('<input type="checkbox" id="select-all">')
            ->exportable(false)
            ->printable(false)
            ->width(10)
            ->addClass('text-center')
            ->orderable(false)
            ->searchable(false),
            Column::make('DT_RowIndex')->title(trans('quickadmin.qa_sn'))->orderable(false)->searchable(false),
            Column::make('name')->title(trans('quickadmin.customers.fields.name')),
            Column::make('guardian_name')->title(trans('quickadmin.customers.fields.guardian_name')),
            Column::make('address.address')->title(trans('quickadmin.customers.fields.address')),
            Column::make('phone')->title(trans('quickadmin.customers.fields.ph_num')),
            Column::make('created_at')->title(trans('quickadmin.customers.fields.created_at')),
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
        return 'PhoneBook_' . date('YmdHis');
    }
}
