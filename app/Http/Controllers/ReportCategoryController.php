<?php

namespace App\Http\Controllers;

use App\DataTables\ReportCategoryDataTable;
use App\Exports\CatgoryReportExport;
use App\Exports\CatgoryProductReportExport;
use App\Models\Customer;
use App\Models\Device;
use App\Models\Order;
use App\Models\OrderProduct;
use App\Models\Product;
use App\Models\Address;
use App\Models\Category;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Maatwebsite\Excel\Facades\Excel;

class ReportCategoryController extends Controller
{
    public function index(ReportCategoryDataTable $dataTable)
    {
        abort_if(Gate::denies('report_category_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        $addresses = Address::orderByRaw('CAST(address AS SIGNED), address')->get();
        return $dataTable->render('admin.report.category.index',compact('addresses'));
    }

    public function CategoryProductReport(Request $request)
    {
        abort_if(Gate::denies('report_category_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        $category_id = $request->category_id ;
        $from_date = $request->from_date ?? null;
        $to_date = $request->to_date ?? null;
        $category_percent = $request->category_percent ?? null;
        $category_name = Category::find($category_id)->name;
        $duration = $from_date && $to_date ? Carbon::parse($from_date)->format('d-m-Y') . ' to ' . Carbon::parse($to_date)->format('d-m-Y') : null;
        $query = $this->getFilteredProducts($request);
        $alldata = $query->get();

        $totalAmount = $alldata->sum('amount');
        $html = view('admin.report.category.report-category-product', compact('alldata','category_percent','totalAmount','category_name', 'duration','category_id','from_date','to_date'))->render();
        return response()->json(['success' => true, 'htmlView' => $html]);
    }

    public static function getFilteredProducts($request)
    {
        $category_id = $request->category_id ?? null;
        $address_id = $request->address_id ?? null;
        $from_date = $request->from_date ?? null;
        $to_date = $request->to_date ?? null;
        $query = Product::query();
        $query->select([
            'categories.id as category_id',
            'categories.name as category_name',
            'products.name as product_name',
            DB::raw('SUM(order_products.total_price) as amount'),
            DB::raw('SUM(order_products.quantity) as total_quantity'),
        ])->selectRaw('(SUM(order_products.total_price) / SUM(SUM(order_products.total_price)) OVER()) * 100 as percentage')
        ->from('categories')
        ->leftJoin('products', 'categories.id', '=', 'products.category_id')
        ->leftJoin('order_products', 'products.id', '=', 'order_products.product_id')
        ->leftJoin('orders', 'order_products.order_id', '=', 'orders.id')
        ->leftJoin('customers', 'orders.customer_id', '=', 'customers.id')
        ->where('categories.id', $category_id)
        ->whereNull('orders.deleted_at')
        ->whereNull('order_products.deleted_at');

        if ($address_id) {
            $query->where('customers.address_id', $address_id);
        }

        if ($from_date !== null && $from_date != 'null') {
            $fromDate = Carbon::parse($from_date)->startOfDay();
            $query->where('order_products.created_at', '>=', $fromDate);
        }

        if ($to_date !== null && $to_date != 'null') {
            $toDate = Carbon::parse($to_date)->endOfDay();
            $query->where('order_products.created_at', '<=', $toDate);
        }

        $query->groupBy('categories.id', 'products.id')
            ->havingRaw('amount > 0')
            // ->orderByDesc('order_products.id')
            ->orderBy('percentage','desc')
            ;

        //dd($query->toSql());

        return $query;
    }


    public function getCategoryChartData(Request $request)
    {
        $query = Category::getFilteredCategories($request);
        $data =  $query->get();
        $transformedData = $data->map(function ($item) {
            return [
                'category' => $item->name,
                'amount' => $item->amount,
            ];
        });
        return response()->json($transformedData);
    }

    public function CatgoryReportPrintView(Request $request)
    {
       // dd($request->all());
        abort_if(Gate::denies('report_category_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        $query = Category::getFilteredCategories($request);
        $catdata = $query->get();
        //dd($catdata);
        $totalAmount = $catdata->sum('amount');
        return view('admin.report.category.print-report-category',compact('catdata','totalAmount'))->render();
    }

    public function CatgoryReportExport(Request $request){
        abort_if(Gate::denies('report_category_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        return Excel::download(new CatgoryReportExport($request), 'Category-Report.xlsx');
    }

    // category's product print and excel

    public function CatgoryProductReportPrintView(Request $request)
    {
       //
        abort_if(Gate::denies('report_category_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        $category_id = $request->category_id ;
        $from_date = $request->from_date ?? null;
        $to_date = $request->to_date ?? null;
        $category_percent = $request->category_percent ?? null;
        $category_name = Category::find($category_id)->name;
        $duration = $from_date && $to_date ? Carbon::parse($from_date)->format('d-m-Y') . ' to ' . Carbon::parse($to_date)->format('d-m-Y') : null;
        $query = Product::getFilteredProducts($request);
        $alldata = $query->get();
        $totalAmount = $alldata->sum('amount');
        return view('admin.report.category.print-report-category-product',compact('alldata','category_percent','totalAmount','category_name', 'duration'))->render();
    }

    public function CatgoryProductReportExport(Request $request){
        //dd($request->all());
        abort_if(Gate::denies('report_category_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        return Excel::download(new CatgoryProductReportExport($request), 'Category-Product-Report.xlsx');
    }

}
