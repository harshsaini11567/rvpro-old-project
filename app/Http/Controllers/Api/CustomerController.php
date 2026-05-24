<?php

namespace App\Http\Controllers\Api;

use DB;
use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\CreateRequest;
use App\Models\Address;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Rules\UniquePhoneNumber;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB as FacadesDB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Mpdf\Mpdf;
use App\Models\Setting;

class CustomerController extends Controller
{
    public function todayInvoiceGroupList()
    {
        //$user= auth()->user();
        //$guardName = auth()->user()->guard_name;
        //$user = auth()->guard('sanctum')->user();
        //dd($user);
        // if (!$user->hasPermissionTo('customer_access')) {
        //     abort(403, 'Forbidden');
        // }
        // $permissions = $user->getAllPermissions();
        // dd($permissions);
        //abort_if(Gate::denies('customer_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        try{
            // $today = Carbon::today();
            $date = request()->input('date');

            if ($date === 'today' || !$date) {
                $date = Carbon::today()->toDateString();
            } else {
                $date = Carbon::parse($date)->toDateString();
            }

            $customerOrders = Customer::select(
                'customers.id as customer_id',
                'customers.name as customer_name',
                'customers.address_id as address_id',
                'customers.guardian_name as guardian_name',
                'customers.phone as phone',
                'customers.phone2 as phone2',
                DB::raw('COUNT(orders.id) as total_orders'),
                DB::raw('SUM(orders.grand_total) as total_order_amount'),
                'orders.invoice_date as invoice_date','latest_order.updated_at as updated_at',
                'address.address as city_name'
            )
            ->leftJoin('orders', function ($join) use ($date) {
                $join->on('customers.id', '=', 'orders.customer_id')
                    ->whereDate('orders.invoice_date', $date)
                    ->whereNull('orders.deleted_at');
            })
            ->leftJoin('address', 'customers.address_id', '=', 'address.id')
            ->leftJoin('orders as latest_order', function ($join) use ($date) {
                $join->on('customers.id', '=', 'latest_order.customer_id')
                    ->whereNull('latest_order.deleted_at')
                    ->whereDate('latest_order.invoice_date', $date)
                    // ->where('latest_order.updated_at', '=', function ($query) {
                    //     $query->select(DB::raw('MAX(updated_at)'))
                    //         ->from('orders')
                    //         ->whereRaw('customer_id = customers.id');
                    // });
                    ->where('latest_order.updated_at', '=', function ($query) use ($date) {
                        $query->select(DB::raw('MAX(updated_at)'))
                            ->from('orders')
                            ->whereRaw('customer_id = customers.id')
                            ->whereDate('invoice_date', $date)   
                            ->whereNull('deleted_at');         
                    });

            })
            ->groupBy('customers.id', 'customers.name')
            ->havingRaw('total_orders > 0') // Exclude customers with no orders
            ->orderBy('latest_order.updated_at', 'desc')
            ->get()->toArray();

            foreach ($customerOrders as &$order) {
                //dd($order);
                $order['updated_at'] = getWithDateTimezone($order['updated_at']);
                //$order['created_at'] = Carbon::parse($order['created_at'])->format('d-m-Y H:i:s');
            }
            return response()->json([
                'status' => true,
                'data' => $customerOrders
            ])->setStatusCode(Response::HTTP_OK);
            // return response()->json($customerOrders, 200);
        }catch (\Exception $e) {
            // dd($e->getMessage().'->'.$e->getLine());
            //Return Error Response
            $responseData = [
                'status'        => false,
                'error'         => trans('messages.error_message'),
            ];
            return response()->json($responseData, 401);
        }

    }

    public function PartyOrderDetail(Request $request){
        //dd($request->all());
        //abort_if(Gate::denies('customer_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        $customer = Customer::find($request->customer_id);
        if (!$customer) {
            $responseData = [
                'status'        => false,
                'error'         => trans('messages.invalid_customer'),
            ];
            return response()->json($responseData, 401);
        }
        try{

            $date = Carbon::today();

            if($request->date == 'yesterday'){
                $date = Carbon::yesterday();
            }else if($request->date =='today'){
                $date = Carbon::parse($request->date);
            }

            $orders = Order::with(['customer.address', 'orderProduct.product'])
            ->whereDate('created_at', $date)
            ->where('customer_id', $request->customer_id)
            //->orderBy('updated_at','desc')
            ->get();

            //dd($orders);
            if ($orders->isNotEmpty()) {
                $responseData = [
                    'status' => true,
                    'message' => trans('messages.success'),
                    'customerData' => [
                        'customer_id'        => $customer->id ?? '',
                        'customer_name'   => $customer->name ?? '',
                        'customer_email'   => $customer->email ?? '',
                        'customer_phone1'   => $customer->phone ?? '',
                        'customer_phone2'   => $customer->phone2 ?? '',
                        'customer_address'   => $customer->address->address ?? '',
                        'customer_guardian_name'   => $customer->guardian_name ?? '',
                        'allOrders' => [],
                    ],
                ];

                // Iterate through orders and build the response
                foreach ($orders as $order) {
                    $orderData = [
                        'order_id' => $order->id ?? '',
                        'invoice_number' => $order->invoice_number ?? '',
                        'invoice_date' => $order->invoice_date ?? '',
                        'thaila_price' => $order->thaila_price ?? '',
                        'is_round_off' => $order->is_round_off ?? '',
                        'round_off_amount' => $order->round_off_amount ?? '',
                        'sub_total' => $order->sub_total ?? '',
                        'grand_total' => $order->grand_total ?? '',
                        'updated_at' => $order->updated_at->format('d-m-Y H:i:s') ?? '',
                        'orderProducts' => [],
                    ];

                    // Iterate through order products and build the response
                    foreach ($order->orderProduct as $orderProduct) {
                        $orderData['orderProducts'][] = [
                            'order_product_id' => $orderProduct->id ?? '',
                            'product_id' => $orderProduct->product->id ?? '',
                            'product_name' => $orderProduct->product->name ?? '',
                            'quantity' => $orderProduct->quantity ?? '',
                            'price' => $orderProduct->price ?? '',
                            'total_price' => $orderProduct->total_price ?? '',
                        ];
                    }

                    $responseData['customerData']['allOrders'][] = ['orderData' => $orderData];
                }

                return response()->json($responseData, 200);
            } else {
                $responseData = [
                    'status'            => true,
                    'message'           => 'No Record for Today!',
                ];
                return response()->json($responseData, 200);
            }


        }catch (\Exception $e) {
            // dd($e->getMessage().'->'.$e->getLine());
            //Return Error Response
            $responseData = [
                'status'        => false,
                'error'         => trans('messages.error_message'),
            ];
            return response()->json($responseData, 401);
        }

    }

    public function store(Request $request){

        $validator = Validator::make($request->all(),[
        'name' => ['required','string','max:150'/*,'regex:/^[^0-9\p{P}]+$/u'*/],
        'guardian_name' => ['nullable','string','max:150'/*,'regex:/^[^0-9\p{P}]+$/u'*/],
        // 'email' => ['required','email','unique:customers,email'],
        'phone' => ['nullable','digits:10','numeric',/*'unique:customers,phone'*/new UniquePhoneNumber($request->phone),],
        'phone2' => ['nullable','digits:10','numeric',/*'unique:customers,phone2'*/new UniquePhoneNumber($request->phone),],
        'city_id'=>['required','numeric'],
        ]);

        if($validator->fails()){
            $responseData = [
                'status'        => false,
                'validation_errors' => $validator->errors(),
            ];
            return response()->json($responseData, 401);
        }

        try{
            $input = $request->all();
            $input['name']=ucwords($request->name);
            $input['address_id']=ucwords($request->city_id);
            $input['guardian_name']=ucwords($request->guardian_name);
            $customer=Customer::create($input);
            $responseData = [
                'status'            => true,
                'message'           => trans('messages.success'),
                'userData'          => [
                    'customer_id'        => $customer->id ?? '',
                    'customer_name'   => $customer->name ?? '',
                    'customer_email'   => $customer->email ?? '',
                    'customer_phone1'   => $customer->phone ?? '',
                    'customer_phone2'   => $customer->phone2 ?? '',
                    'customer_address'   => $customer->address->address ?? '',
                ],
            ];
            return response()->json($responseData, 200);
        }catch (\Exception $e) {
            //dd($e->getMessage().'->'.$e->getLine());
            //Return Error Response
            $responseData = [
                'status'        => false,
                'error'         => trans('messages.error_message'),
            ];
            return response()->json($responseData, 401);
        }
    }

    public function PhoneValidation(Request $request){
        //dd($request->all());
        $validator = Validator::make($request->all(),[
           // 'phone' => ['numeric','digits:10','unique:customers,phone,phone2'],
           'phone' => ['numeric','digits:10',new UniquePhoneNumber($request->phone)],
        ]);

        if($validator->fails()){
            $responseData = [
                'status'        => false,
                'validation_errors' => $validator->errors(),
            ];
            return response()->json($responseData, 401);
        }

        $responseData = [
            'status'            => true,
            'message'           => trans('messages.success'),
        ];
        return response()->json($responseData, 200);
    }

    public function AllCustomerList(){
        $allcustomers = Customer::orderBy('id','desc')->get();

        $responseData = [
            'status'    => true,
            'message'   => trans('messages.success'),
            'customerData'  => [],
        ];
        foreach ($allcustomers as $customer) {
            $responseData['customerData'][] = [
                'customer_id'           => $customer->id ?? '',
                'customer_name'     => $customer->name ?? '',
                'city_name' => $customer->address? $customer->address->address : '',
                'guardian_name' => $customer->guardian_name ?? '',
                'phone' => $customer->phone ?? '',
                'phone2' => $customer->phone2 ?? '',
            ];
        }

        return response()->json($responseData, 200);
    }


    public function allinvoicePrintView(Request $request)
    {
        try {
            //  Get params from query
            $customer_id = $request->query('customer_id');
            $from_date   = $request->query('from_date') ?? now()->format('Y-m-d');
            $to_date     = $request->query('to_date') ?? now()->format('Y-m-d');

            //  QR Codes
            $whatsapp = Setting::where('key','whatsapp_qr_code')->where('visible',1)->first();
            $instagram = Setting::where('key','instagram_qr_code')->where('visible',1)->first();

            $whatsappUrl = ($whatsapp && $whatsapp->status == 1 && $whatsapp->image?->file_url)
                ? $whatsapp->image->file_url : null;

            $instagramUrl = ($instagram && $instagram->status == 1 && $instagram->image?->file_url)
                ? $instagram->image->file_url : null;

            //  Query
            $query = Order::query();
            $customer = null;

            if ($customer_id !== null && $customer_id != 'null') {
                $customer = Customer::find($customer_id);
                $customer_name = $customer?->name ?? 'Unknown Party';
                $query->where('customer_id', $customer_id);
                $singleCustomerView = true;
            } else {
                $customer_name = 'All Parties';
                $singleCustomerView = false;
            }

            if ($from_date && $from_date != 'null') {
                $query->whereDate('invoice_date','>=', $from_date);
            }

            if ($to_date && $to_date != 'null') {
                $query->whereDate('invoice_date','<=', $to_date);
            }

            //  Role restriction
            if (!(auth()->user()->hasRole(config('app.roleid.super_admin')))) {
                $days = getSetting('invoice_allow_day_admin_accountant');
                $query->whereDate('invoice_date', '>=', now()->subDays($days));
            }

            //  Format dates
            $from_date_format = $from_date ? \Carbon\Carbon::parse($from_date)->format('d-m-Y') : null;
            $to_date_format   = $to_date ? \Carbon\Carbon::parse($to_date)->format('d-m-Y') : null;

            $duration = ($from_date_format && $to_date_format)
                ? $from_date_format . ' - ' . $to_date_format
                : 'All Time';

            $allorders = $query->orderBy('id','desc')->get();
            $sumGrandTotal = $allorders->sum('grand_total');

            //  Generate HTML
            $html = view('admin.order.print-orders-list', compact(
                'customer',
                'allorders',
                'sumGrandTotal',
                'duration',
                'customer_name',
                'singleCustomerView',
                'whatsappUrl',
                'instagramUrl'
            ))->render();

            //  mPDF (Hindi support)
            $mpdf = new \Mpdf\Mpdf([
                'mode' => 'utf-8',
                'format' => 'A4',
                'default_font' => 'notosansdevanagari',
                'autoScriptToLang' => true,
                'autoLangToFont' => true,
            ]);

            $mpdf->fontdata['notosansdevanagari'] = [
                'R' => public_path('fonts/NotoSansDevanagari-Regular.ttf'),
                'useOTL' => 2,
                'useKashida' => 75,
            ];

            $mpdf->WriteHTML($html);

            //  Save PDF
            $fileName = 'invoice_list_' . time() . '.pdf';
            $path = 'pdfs/' . $fileName;

            $content = $mpdf->Output('', \Mpdf\Output\Destination::STRING_RETURN);
            \Storage::disk('public')->put($path, $content);

            //  URL
            $pdfUrl = asset('storage/' . $path);

            //  Response
            return response()->json([
                'status'  => true,
                'message' => 'Invoice PDF generated successfully',
                'pdf_url' => $pdfUrl
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'error'  => $e->getMessage(),
                'line'   => $e->getLine()
            ], 500);
        }
    }

    // public function sendAllInvoicesWhatsappApi(Request $request)
    // {
    //     // dd($request->all());
    //     try {

    //         //  VALIDATION
    //         $request->validate([
    //             'customer_id' => 'required|exists:customers,id',
    //             'from_date'   => 'nullable|date',
    //             'to_date'     => 'nullable|date',
    //         ]);

    //         $customer_id = $request->customer_id;
    //         $from_date   = $request->from_date ?? now()->format('Y-m-d');
    //         $to_date     = $request->to_date ?? now()->format('Y-m-d');

    //         //  CUSTOMER
    //         $customer = Customer::find($customer_id);

    //         //  ORDERS
    //         $orders = Order::where('customer_id', $customer_id)
    //             ->whereDate('invoice_date', '>=', $from_date)
    //             ->whereDate('invoice_date', '<=', $to_date)
    //             ->orderBy('id', 'desc')
    //             ->get();

    //         if ($orders->isEmpty()) {
    //             return response()->json([
    //                 'status'  => false,
    //                 'message' => 'No invoices found'
    //             ]);
    //         }

    //         //  HTML GENERATE
    //         $html = view('admin.order.print-orders-list', [
    //             'customer'           => $customer,
    //             'allorders'          => $orders,
    //             'sumGrandTotal'      => $orders->sum('grand_total'),
    //             'duration'           => $from_date . ' - ' . $to_date,
    //             'customer_name'      => $customer->name ?? '',
    //             'singleCustomerView' => true,
    //         ])->render();

    //         //  MPDF (HINDI SUPPORT)
    //         $mpdf = new \Mpdf\Mpdf([
    //             'mode' => 'utf-8',
    //             'format' => 'A4',
    //             'default_font' => 'notosansdevanagari',
    //             'autoScriptToLang' => true,
    //             'autoLangToFont' => true,
    //         ]);

    //         $mpdf->fontdata['notosansdevanagari'] = [
    //             'R' => public_path('fonts/Noto_Sans_Devanagari/NotoSansDevanagari-Regular.ttf'),
    //             'useOTL' => 2,
    //             'useKashida' => 0,
    //         ];

    //         $mpdf->SetMargins(10, 10, 10);
    //         $mpdf->WriteHTML($html);

    //         //  STORE PDF
    //         $fileName = 'all_invoices_' . time() . '.pdf';
    //         $path = 'invoices/' . $fileName;

    //         $content = $mpdf->Output('', \Mpdf\Output\Destination::STRING_RETURN);
    //         \Storage::disk('public')->put($path, $content);

    //         //  BASE URL (IMPORTANT FIX)
    //         $pdfUrl = url('storage/' . $path);

    //         //  MOBILE FORMAT
    //         $mobile = preg_replace('/[^0-9]/', '', $customer->phone ?? '');
    //         $mobile = config('constant.default_country_code') . $mobile;

    //         if (empty($mobile)) {
    //             return response()->json([
    //                 'status'  => false,
    //                 'message' => 'Customer mobile not found',
    //                 'pdf_url' => $pdfUrl
    //             ]);
    //         }

    //         // SEND WHATSAPP
    //         $result = singleInvoiceNotification(
    //             $mobile,
    //             $customer->name ?? 'Customer',
    //             $pdfUrl,
    //             $fileName
    //         );

    //         // $result = [
    //         //     'success' => true,
    //         //     'error' => null
    //         // ];

    //         //  FINAL RESPONSE
    //         return response()->json([
    //             'status'   => $result['success'] ?? false,
    //             'message'  => $result['success']
    //                 ? 'WhatsApp sent successfully'
    //                 : 'WhatsApp failed',
    //             'pdf_url'  => $pdfUrl,
    //             'error'    => $result['error'] ?? null
    //         ]);

    //     } catch (\Throwable $e) {

    //         return response()->json([
    //             'status'  => false,
    //             'message' => 'Something went wrong',
    //             'error'   => $e->getMessage(),
    //         ], 500);
    //     }
    // }
    public function sendAllInvoicesWhatsappApi(Request $request)
    {
        try {

            // VALIDATION
            $request->validate([
                'customer_id' => 'required|exists:customers,id',
                'from_date'   => 'nullable|date',
                'to_date'     => 'nullable|date',
            ]);

            $customer_id = $request->customer_id;
            $from_date   = $request->from_date ?? now()->format('Y-m-d');
            $to_date     = $request->to_date ?? now()->format('Y-m-d');

            // CUSTOMER
            $customer = Customer::find($customer_id);

            if (!$customer) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Customer not found'
                ]);
            }

            // ORDERS
            $orders = Order::where('customer_id', $customer_id)
                ->whereDate('invoice_date', '>=', $from_date)
                ->whereDate('invoice_date', '<=', $to_date)
                ->orderBy('id', 'desc')
                ->get();

            if ($orders->isEmpty()) {
                return response()->json([
                    'status'  => false,
                    'message' => 'No invoices found'
                ]);
            }

            // HTML GENERATE
            $html = view('admin.order.print-orders-list', [
                'customer'           => $customer,
                'allorders'          => $orders,
                'sumGrandTotal'      => $orders->sum('grand_total'),
                'duration'           => $from_date . ' - ' . $to_date,
                'customer_name'      => $customer->name ?? '',
                'singleCustomerView' => true,
            ])->render();

            // MPDF SETUP
            $mpdf = new \Mpdf\Mpdf([
                'mode' => 'utf-8',
                'format' => 'A4',
                'default_font' => 'notosansdevanagari',
                'autoScriptToLang' => true,
                'autoLangToFont' => true,
            ]);

            $mpdf->fontdata['notosansdevanagari'] = [
                'R' => public_path('fonts/Noto_Sans_Devanagari/NotoSansDevanagari-Regular.ttf'),
                'useOTL' => 2,
                'useKashida' => 0,
            ];

            $mpdf->SetMargins(10, 10, 10);
            $mpdf->WriteHTML($html);

            // STORE PDF
            $fileName = 'all_invoices_' . time() . '.pdf';
            $path = 'invoices/' . $fileName;

            $content = $mpdf->Output('', \Mpdf\Output\Destination::STRING_RETURN);
            \Storage::disk('public')->put($path, $content);

            $pdfUrl = url('storage/' . $path);

            // PHONE FALLBACK LOGIC
            $phone1 = preg_replace('/[^0-9]/', '', $customer->phone ?? '');
            $phone2 = preg_replace('/[^0-9]/', '', $customer->phone2 ?? '');

            $mobile = null;

            // use phone first
            if (!empty($phone1) && $phone1 !== '0000000000') {
                $mobile = config('constant.default_country_code') . $phone1;

            // fallback to phone2
            } elseif (!empty($phone2) && $phone2 !== '0000000000') {
                $mobile = config('constant.default_country_code') . $phone2;
            }

            // if both empty
            if (!$mobile) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Phone number not found',
                    'pdf_url' => $pdfUrl
                ]);
            }

            // SEND WHATSAPP
            $result = singleInvoiceNotification(
                $mobile,
                $customer->name ?? 'Customer',
                $pdfUrl,
                $fileName
            );

            return response()->json([
                'status'  => $result['success'] ?? false,
                'message' => $result['success']
                    ? 'WhatsApp sent successfully'
                    : 'WhatsApp failed',
                'pdf_url' => $pdfUrl,
                'error'   => $result['error'] ?? null
            ]);

        } catch (\Throwable $e) {

            return response()->json([
                'status'  => false,
                'message' => 'Something went wrong',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }


}
