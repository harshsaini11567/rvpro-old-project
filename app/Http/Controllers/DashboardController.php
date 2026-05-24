<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Device;
use App\Models\Order;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class DashboardController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }


    public function index(Request $request)
    {
        $timeFrame = $request->input('time_frame', 'daily');
        $data = null;
        // Fetch the default data based on the default time frame
        $data = $this->getDataForTimeFrame($timeFrame);
        $todaySaleAmount = Order::whereDate('invoice_date', Carbon::today())->sum('grand_total');
        $last7DaysSaleAmount = Order::whereDate('invoice_date', '>=', Carbon::today()->subDays(7))->sum('grand_total');
        // $last30DaysSaleAmount = Order::whereDate('invoice_date', '>=', Carbon::today()->subDays(30))->sum('grand_total');
        $firstDayOfMonth = Carbon::now()->startOfMonth();
        $currentDate = Carbon::now();
        $currentMonthSaleAmount = Order::whereBetween('invoice_date', [$firstDayOfMonth, $currentDate])->sum('grand_total');
        $allSaleAmount =  Order::sum('grand_total');
        $todayTotalOrder =  Order::whereDate('invoice_date', Carbon::today())->count();
        $totalProductInStock =  Product::count();
        $totalCategory = Category::count();
        $totalCustomer = Customer::count();

        // //////////////////////////
        $today = Carbon::today();
        $yesterday = Carbon::yesterday();

        $yesterdaySaleAmount = Order::whereDate('invoice_date', $yesterday)->sum('grand_total');
        $last15DaysSaleAmount = Order::whereDate('invoice_date', '>=', $today->copy()->subDays(15))->sum('grand_total');
        $lastMonthSaleAmount = Order::whereMonth('invoice_date', now()->subMonth()->month)
            ->whereYear('invoice_date', now()->subMonth()->year)
            ->sum('grand_total');
        $last6MonthsSaleAmount = Order::whereDate('invoice_date', '>=', now()->subMonths(6))->sum('grand_total');
        $thisYearSaleAmount = Order::whereYear('invoice_date', now()->year)->sum('grand_total');
        $lastYearSaleAmount = Order::whereYear('invoice_date', now()->subYear()->year)->sum('grand_total');

        $yesterdayTotalOrder = Order::whereDate('invoice_date', $yesterday)->count();
        $thisYearTotalOrder = Order::whereYear('invoice_date', now()->year)->count();
        $lastYearTotalOrder = Order::whereYear('invoice_date', now()->subYear()->year)->count();



        return view('admin.dashboard', compact(
            'data',
            'todaySaleAmount',
            'last7DaysSaleAmount',
            'currentMonthSaleAmount',
            'allSaleAmount',
            'todayTotalOrder',
            'totalProductInStock',
            'totalCategory',
            'totalCustomer',
            'timeFrame',

            'yesterdaySaleAmount',
            'last15DaysSaleAmount',
            'lastMonthSaleAmount',
            'last6MonthsSaleAmount',
            'thisYearSaleAmount',
            'lastYearSaleAmount',
            'yesterdayTotalOrder',
            'thisYearTotalOrder',
            'lastYearTotalOrder',
        ));
    }

    public function fetchReportData(Request $request)
    {
        $timeFrame = $request->input('timeFrame');
        $filter = $request->input('filter'); 

        $data = $this->getDataForTimeFrame($timeFrame, $filter);

        return response()->json([
            'data' => $data,
            'timeFrame' => $timeFrame
        ]);
    }

    // private function getDataForTimeFrame($timeFrame)
    // {
    //     $data = null;
    //     switch ($timeFrame) {
    //         case 'today':
    //             $data = $this->getTodayData();
    //             break;
    //         case '7days':
    //             $data = $this->getLast7DaysData();
    //             break;
    //         case '30days':
    //             $data = $this->getLast30DaysData();
    //             break;
    //         case 'yearly':
    //             $data = $this->getYearlyData();
    //             break;
    //         case 'monthly':
    //             $data = $this->getMonthlyData();
    //             break;
    //         case 'weekly':
    //             $data = $this->getWeeklyData();
    //             break;
    //         case 'daily':
    //             $data = $this->getDailyData();
    //             break;
    //         case 'this_month':
    //             return $this->getThisMonthData();
    //         default:
    //             $data = $this->getMonthlyData();
    //             break;
    //     }

    //     return $data; // Handle other cases or validation
    // }

    private function getDataForTimeFrame($timeFrame, $filter = null)
    {
        switch ($timeFrame) {
             case 'yearly':
                return $this->getYearlyData();
            case 'monthly':
                return $this->getMonthlyData($filter);
            case 'daily':
                return $this->getDailyData($filter);
            case 'this_month':
                return $this->getThisMonthData();
            default:
                return $this->getMonthlyData();
        }
    }

    private function getYearlyData() {
        $currentYear = now()->year;
        $labels = [];
        $values = [];

        // Fetch data for each year from the current year to 2022
        for ($year = $currentYear; $year >= 2022; $year--) {
            $startDate = now()->startOfYear()->setYear($year);
            $endDate = now()->endOfYear()->setYear($year);

            // $orders = Order::with('orderProduct.product')
            //     ->whereBetween('created_at', [$startDate, $endDate])
            //     ->get();
            $totalGrandTotal = Order::whereBetween('created_at', [$startDate, $endDate])
            ->sum('grand_total');

            // Format data for the chart
            $labels[] = $year;
            $values[] = $totalGrandTotal;
        }

        return ['labels' => array_reverse($labels), 'values' => array_reverse($values)];
    }

    // private function getMonthlyData() {
    //     $currentDate = now();
    //     $labels = [];
    //     $values = [];

    //     // Fetch data for the last 12 months
    //     for ($i = 0; $i < 12; $i++) {
    //         $startDate = $currentDate->copy()->startOfMonth();
    //         $endDate = $currentDate->copy()->endOfMonth();

    //         // $orders = Order::with('orderProduct.product')
    //         //     ->whereBetween('created_at', [$startDate, $endDate])
    //         //     ->get();
    //         $totalGrandTotal = Order::whereBetween('created_at', [$startDate, $endDate])
    //         ->sum('grand_total');

    //         // Format data for the chart
    //         $labels[] = $startDate->format('M Y'); // Display month and year
    //         $values[] = $totalGrandTotal;
    //         $currentDate->subMonth(); // Move back to the previous month
    //     }

    //     return ['labels' => array_reverse($labels), 'values' => array_reverse($values)];
    // }

    private function getMonthlyData($filter = null) {
        $currentDate = now()->startOfMonth(); 
        $labels = [];
        $values = [];

        if ($filter) {
            $year = $filter;

            for ($i = 1; $i <= 12; $i++) {
                $startDate = Carbon::create($year, $i, 1)->startOfMonth();
                $endDate = Carbon::create($year, $i, 1)->endOfMonth();

                $total = Order::whereBetween('created_at', [$startDate, $endDate])
                    ->sum('grand_total');

                $labels[] = $startDate->format('M Y');
                $values[] = $total;
            }

            return ['labels' => $labels, 'values' => $values];
        }

        //  Default → last 25 months
        for ($i = 0; $i < 25; $i++) {

            $startDate = $currentDate->copy()->startOfMonth();
            $endDate   = $currentDate->copy()->endOfMonth();

            $total = Order::whereBetween('created_at', [$startDate, $endDate])
                ->sum('grand_total');

            $labels[] = $startDate->format('M Y');
            $values[] = $total;

            $currentDate->subMonth(); // move safely
        }

        return [
            'labels' => array_reverse($labels),
            'values' => array_reverse($values)
        ];
    }

    // Method to fetch Daily data  of last 30 days
    // private function getDailyData() {
    //     $currentDate = now();
    //     $labels = [];
    //     $values = [];

    //     // Fetch data for the last 30 days
    //     for ($i = 0; $i < 30; $i++) {
    //         $startDate = $currentDate->copy()->startOfDay();
    //         $endDate = $currentDate->copy()->endOfDay();

    //         // $orders = Order::with('orderProduct.product')
    //         //     ->whereBetween('created_at', [$startDate, $endDate])
    //         //     ->get();
    //         $totalGrandTotal = Order::whereBetween('created_at', [$startDate, $endDate])
    //         ->sum('grand_total');

    //         // Format data for the chart
    //         $labels[] = $startDate->format('d M Y');
    //         $values[] = $totalGrandTotal;
    //         $currentDate->subDay(); // Move back to the previous day
    //     }

    //     return ['labels' => array_reverse($labels), 'values' => array_reverse($values)];
    // }
   
    private function getDailyData($filter = null) {
        $labels = [];
        $values = [];

        //  If month clicked → show that month days
        if ($filter) {
            $date = Carbon::parse($filter);

            $start = $date->copy()->startOfMonth();
            $end = $date->copy()->endOfMonth();

            while ($start <= $end) {
                $dayStart = $start->copy()->startOfDay();
                $dayEnd = $start->copy()->endOfDay();

                $total = Order::whereBetween('created_at', [$dayStart, $dayEnd])
                    ->sum('grand_total');

                $labels[] = $start->format('d M Y');
                $values[] = $total;

                $start->addDay();
            }

            return ['labels' => $labels, 'values' => $values];
        }

        // default → last 30 days
        $currentDate = now();
        for ($i = 0; $i < 30; $i++) {
            $startDate = $currentDate->copy()->startOfDay();
            $endDate   = $currentDate->copy()->endOfDay();

            $total = Order::whereBetween('created_at', [$startDate, $endDate])
                ->sum('grand_total');

            $labels[] = $startDate->format('d M Y');
            $values[] = $total;

            $currentDate->subDay();
        }

        return ['labels' => array_reverse($labels), 'values' => array_reverse($values)];
    }

    private function getThisMonthData()
    {
        $now = now();

        $startOfMonth = $now->copy()->startOfMonth();
        $endOfMonth   = $now->copy()->endOfMonth();

        $labels = [];
        $values = [];

        $current = $startOfMonth->copy();

        while ($current <= $endOfMonth) {

            $total = Order::whereDate('created_at', $current->toDateString())->sum('grand_total');

            $labels[] = $current->format('d M Y'); // better format
            $values[] = $total;

            $current->addDay(); // move next day
        }

        return ['labels' => $labels, 'values' => $values];
    }

    // Method to fetch weekly data
    private function getWeeklyData() {

        $currentDate = now();
        $labels = [];
        $values = [];

        // Fetch data for the last 7 days
        for ($i = 0; $i < 7; $i++) {
            $startDate = $currentDate->copy()->startOfDay();
            $endDate = $currentDate->copy()->endOfDay();

            $orders = Order::with('orderProduct.product')
                ->whereBetween('created_at', [$startDate, $endDate])
                ->get();

            // Format data for the chart
            $labels[] = $startDate->format('d M Y');
            $values[] = $orders->count();
            $currentDate->subDay(); // Move back to the previous day
        }

        return ['labels' => array_reverse($labels), 'values' => array_reverse($values)];
    }

    private function getTodayData()
    {
        // Fetch the last 7 orders of today
        $today = now()->startOfDay(); // Get the start of the current day

        $data = Order::with('customer.address')
            ->where('created_at', '>=', $today)
            ->orderBy('created_at', 'desc')
            ->get(['invoice_number', 'grand_total', 'customer_id']);

        return $data;
    }

    private function getLast7DaysData()
    {
        // Fetch the last 7 records of the last 7 days
        $last7Days = now()->subDays(7)->startOfDay(); // Calculate the start of the day 7 days ago
        $data = Order::with('customer.address')
            ->where('created_at', '>=', $last7Days)
            ->orderBy('created_at', 'desc')
            ->get(['invoice_number', 'grand_total', 'customer_id']);

        return $data;
    }

    private function getLast30DaysData()
    {
        // Fetch the last 7 records of the last 30 days
        $last30Days = now()->subDays(30)->startOfDay(); // Calculate the start of the day 30 days ago
        $data = Order::with('customer.address')
            ->where('created_at', '>=', $last30Days)
            ->orderBy('created_at', 'desc')
            ->get(['invoice_number', 'grand_total', 'customer_id']);
        return $data;
    }

    public function verifyPassword(Request $request)
    {
        $request->validate([
            'password' => 'required'
        ]);

        $user = auth()->user();

        // Check logged-in user password
        if (!Hash::check($request->password, $user->password)) {
            return response()->json(['success' => false], 401);
        }

        // Only Super Admin
        if (!$user->hasRole(config('app.roleid.super_admin'))) {
            return response()->json(['success' => false], 403);
        }

        session([
            'dashboard_unlocked' => true,
            'dashboard_persist' => true
        ]);

        return response()->json(['success' => true]);
    }

    public function toggleVisibility(Request $request)
    {
        if ($request->status) {
            session(['dashboard_persist' => true]);
        } else {
            session()->forget(['dashboard_unlocked', 'dashboard_persist']);
        }

        return response()->json(['success' => true]);
    }

    public function getDashboardData()
    {
        if (!session('dashboard_unlocked') && !session('dashboard_persist')) {
            return response()->json(['success' => false], 403);
        }

        $today = Carbon::today();
        $yesterday = Carbon::yesterday();

        // SALES
        $todaySaleAmount = Order::whereDate('invoice_date', $today)->sum('grand_total');
        $last7DaysSaleAmount = Order::whereDate('invoice_date', '>=', $today->copy()->subDays(7))->sum('grand_total');
        $currentMonthSaleAmount = Order::whereBetween(
            'invoice_date',
            [Carbon::now()->startOfMonth(), Carbon::now()]
        )->sum('grand_total');
        $allSaleAmount = Order::sum('grand_total');

        // ORDERS
        $todayTotalOrder = Order::whereDate('invoice_date', $today)->count();
        $yesterdayTotalOrder = Order::whereDate('invoice_date', $yesterday)->count();
        $thisYearTotalOrder = Order::whereYear('invoice_date', now()->year)->count();
        $lastYearTotalOrder = Order::whereYear('invoice_date', now()->subYear()->year)->count();

        // PRODUCTS / USERS
        $totalProductInStock = Product::count();
        $totalCategory = Category::count();
        $totalCustomer = Customer::count();

        // EXTRA SALES
        $yesterdaySaleAmount = Order::whereDate('invoice_date', $yesterday)->sum('grand_total');
        $last15DaysSaleAmount = Order::whereDate('invoice_date', '>=', $today->copy()->subDays(15))->sum('grand_total');
        $lastMonthSaleAmount = Order::whereMonth('invoice_date', now()->subMonth()->month)
            ->whereYear('invoice_date', now()->subMonth()->year)
            ->sum('grand_total');
        $last6MonthsSaleAmount = Order::whereDate('invoice_date', '>=', now()->subMonths(6))
            ->sum('grand_total');
        $thisYearSaleAmount = Order::whereYear('invoice_date', now()->year)
            ->sum('grand_total');
        $lastYearSaleAmount = Order::whereYear('invoice_date', now()->subYear()->year)
            ->sum('grand_total');

        return response()->json([
            'success' => true,
            'data' => [
                'todaySaleAmount' => handleDataTypeTwoDigit($todaySaleAmount),
                'last7DaysSaleAmount' => handleDataTypeTwoDigit($last7DaysSaleAmount),
                'currentMonthSaleAmount' => handleDataTypeTwoDigit($currentMonthSaleAmount),
                'allSaleAmount' => handleDataTypeTwoDigit($allSaleAmount),

                'todayTotalOrder' => $todayTotalOrder,
                'yesterdayTotalOrder' => $yesterdayTotalOrder,
                'thisYearTotalOrder' => $thisYearTotalOrder,
                'lastYearTotalOrder' => $lastYearTotalOrder,

                'totalProductInStock' => $totalProductInStock,
                'totalCategory' => $totalCategory,
                'totalCustomer' => $totalCustomer,

                'yesterdaySaleAmount' => handleDataTypeTwoDigit($yesterdaySaleAmount),
                'last15DaysSaleAmount' => handleDataTypeTwoDigit($last15DaysSaleAmount),
                'lastMonthSaleAmount' => handleDataTypeTwoDigit($lastMonthSaleAmount),
                'last6MonthsSaleAmount' => handleDataTypeTwoDigit($last6MonthsSaleAmount),
                'thisYearSaleAmount' => handleDataTypeTwoDigit($thisYearSaleAmount),
                'lastYearSaleAmount' => handleDataTypeTwoDigit($lastYearSaleAmount),
            ]
        ]);
    }

}
