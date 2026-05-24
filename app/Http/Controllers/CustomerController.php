<?php

namespace App\Http\Controllers;

use App\DataTables\CustomerDataTable;
use App\DataTables\PhoneBookDataTable;
use App\Exports\CustomerExport;
use App\Exports\PhoneBookExport;
use App\Http\Requests\Customer\CreateRequest;
use App\Http\Requests\Customer\UpdateRequest;
use App\Models\Address;
use App\Models\Customer;
use App\Rules\UniquePhoneNumber;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;
use PDF;
use Illuminate\Support\Facades\Mail;
use PhpOffice\PhpSpreadsheet\Writer\Pdf as WriterPdf;
use Mpdf\Mpdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use App\Models\Setting;
use App\Exports\CustomerInvoicesExport;
use App\Models\Order;
use App\Models\OrderProduct;
use App\Jobs\SendWhatsappTemplateJob;

class CustomerController extends Controller
{
    public function index(CustomerDataTable $dataTable)
    {
        abort_if(Gate::denies('customer_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        $addresses = Address::orderByRaw('CAST(address AS SIGNED), address')->get();
        $customer_id = request()->get('customer_id');
        $customers = Customer::orderBy('name')->orderBy('guardian_name')->get();
        return $dataTable->render('admin.customer.index',compact('addresses','customers','customer_id'));
    }

    public function show($id)
    {
        // dd($id);
        abort_if(Gate::denies('customer_view'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        $customer = Customer::with('address','orders.orderProduct')->findOrFail($id);
        return view('admin.customer.show',compact('customer'));
    }

    public function shareWhatsApp($id)
    {
        $customer = Customer::with('orders')->findOrFail($id);
        $result = $this->sendCustomerInvoiceWhatsApp($customer); 
        return response()->json($result);
    }

    function sendCustomerInvoiceWhatsApp(Customer $customer)
    {
        try {
            $mobile = trim($customer->phone); 
            if (empty($mobile)) {
                return [
                    'success' => false,
                    'message' => trans('messages.customer_no_whatsapp'),
                    'error' => null
                ];
            }

            $mobile = preg_replace('/[^0-9]/', '', $mobile);
            $mobile = config('constant.default_country_code') . $mobile; 

            $timestamp = now()->format('Ymd_His');
            $filename = "customer-invoice_{$customer->id}_{$timestamp}.pdf";

            $whatsapp = Setting::where('key','whatsapp_qr_code')->where('visible',1)->first();
            $instagram = Setting::where('key','instagram_qr_code')->where('visible',1)->first();

            $whatsappUrl = null;
            $instagramUrl = null;

            if ($whatsapp && $whatsapp->status == 1 && $whatsapp->image && !empty($whatsapp->image->file_url)) {
                $whatsappUrl = $whatsapp->image->file_url;
            }

            if ($instagram && $instagram->status == 1 && $instagram->image && !empty($instagram->image->file_url)) {
                $instagramUrl = $instagram->image->file_url;
            }

            // dd($whatsappUrl, $instagramUrl);

            $html = view('admin.customer.pdf.customer-invoices-pdf', [
                'filename' => $filename,
                'customer' => $customer,
                'receipts' => $customer->orders,
                'totalDebit' => $customer->orders->sum('grand_total'),
                'totalCredit' => 0,
                'finalRemaining' => $customer->orders->sum('grand_total'),
                'pendingDays' => 0,
                // 'qrImageUrl' => $qrImageUrl,
                'whatsappUrl' => $whatsappUrl,
                'instagramUrl' => $instagramUrl,
                'showPendingMessage' => true,
                'actionType' => 'whatsapp_share'
            ])->render();

            $mpdf = new Mpdf([
                'mode' => 'utf-8',
                'format' => 'A4',
                'default_font' => 'notosansdevanagari',
                'autoScriptToLang' => true,
                'autoLangToFont' => true,
                'margin_top' => 10,
                'margin_bottom' => 10,
                'margin_left' => 10,
                'margin_right' => 10,
                'curlAllowUnsafeSslRequests' => true,
            ]);

            $mpdf->WriteHTML($html);
            $pdfContent = $mpdf->Output('', 'S');

            $path = "invoices/{$filename}";
            if (!Storage::disk('public')->exists('invoices')) {
                Storage::disk('public')->makeDirectory('invoices');
            }
            Storage::disk('public')->put($path, $pdfContent);

            $pdfUrl = asset("storage/{$path}");

            
            $result = sendWhatsAppLedgerPdf(
                $mobile,
                $customer->name,
                now()->format('Y-m-d'),
                number_format($customer->orders->sum('grand_total'), 2),
                $pdfUrl,
                $filename
            );

            if ($result['success'] ?? false) {
                return [
                    'success' => true,
                    'message' => trans('messages.whatsapp_sent'),
                    'error' => null
                ];
            }

            return [
                'success' => false,
                'message' => trans('messages.whatsapp_failed'),
                'error' => $result['error'] ?? $result['response'] ?? 'Unknown error'
            ];

        } catch (\Throwable $e) {
            return [
                'success' => false,
                'message' => 'Exception occurred while sending WhatsApp.',
                'error' => $e->getMessage()
            ];
        }
    }

    public function shareEmail($id)
    {
        try {
            $customer = Customer::with('orders')->findOrFail($id);

            if(!$customer->email){
                return response()->json([
                    'success' => false,
                    'message' => "Customer email not found",
                    'title' => 'Warning'
                ], 200);
            }

            $whatsapp = Setting::where('key','whatsapp_qr_code')->where('visible',1)->first();
            $instagram = Setting::where('key','instagram_qr_code')->where('visible',1)->first();

            $whatsappUrl = null;
            $instagramUrl = null;

            if ($whatsapp && $whatsapp->status == 1 && $whatsapp->image && !empty($whatsapp->image->file_url)) {
                $whatsappUrl = $whatsapp->image->file_url;
            }

            if ($instagram && $instagram->status == 1 && $instagram->image && !empty($instagram->image->file_url)) {
                $instagramUrl = $instagram->image->file_url;
            }

            // $html = view('admin.customer.pdf.customer-invoices-pdf', compact('customer', 'qrImageUrl'))->render();
            $html = view('admin.customer.pdf.customer-invoices-pdf', compact('customer', 'whatsappUrl', 'instagramUrl'))->render();

            $mpdf = new Mpdf([
                'mode' => 'utf-8',
                'format' => 'A4',
                'default_font' => 'notosansdevanagari',
                'autoScriptToLang' => true,
                'autoLangToFont' => true,
                'curlAllowUnsafeSslRequests' => true,
            ]);

            $mpdf->fontdata['notosansdevanagari'] = [
                'R' => public_path('fonts/Noto_Sans_Devanagari/NotoSansDevanagari-Regular.ttf'),
                'useOTL' => 2,
                'useKashida' => 0,
            ];

            $mpdf->WriteHTML($html);
            $pdfContent = $mpdf->Output('', 'S');

            Mail::send([], [], function ($message) use ($customer, $pdfContent) {
                $message->to($customer->email ?? 'test@example.com')
                    ->subject('Customer Invoice Report')
                    ->html(view('emails.customer.customer-invoices', compact('customer'))->render())
                    ->attachData($pdfContent, 'customer-invoices.pdf');
            });

            return response()->json([
                'success' => true,
                'message' => trans('messages.email_sent'),
                'alert-type' => trans('quickadmin.alert-type.success'),
                'title' => 'Success'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'title' => 'Error'
            ], 500);
        }
    }

    public function printCustomerInvoices($id)
    {
        try {
            $customer = Customer::with('orders')->findOrFail($id);

            $whatsapp = Setting::where('key','whatsapp_qr_code')->where('visible',1)->first();
            $instagram = Setting::where('key','instagram_qr_code')->where('visible',1)->first();

            $whatsappUrl = null;
            $instagramUrl = null;

            if ($whatsapp && $whatsapp->status == 1 && $whatsapp->image && !empty($whatsapp->image->file_url)) {
                $whatsappUrl = $whatsapp->image->file_url;
            }

            if ($instagram && $instagram->status == 1 && $instagram->image && !empty($instagram->image->file_url)) {
                $instagramUrl = $instagram->image->file_url;
            }

            $html = view('admin.customer.pdf.customer-invoices-pdf', [
                'customer' => $customer,
                // 'qrImageUrl' => $qrImageUrl,
                'whatsappUrl' => $whatsappUrl,
                'instagramUrl' => $instagramUrl
            ])->render();

            $mpdf = new \Mpdf\Mpdf([
                'mode' => 'utf-8',
                'format' => 'A4',
                'default_font' => 'notosansdevanagari',
                'autoScriptToLang' => true,
                'autoLangToFont' => true,
                'curlAllowUnsafeSslRequests' => true,
            ]);

            $mpdf->fontdata['notosansdevanagari'] = [
                'R' => public_path('fonts/Noto_Sans_Devanagari/NotoSansDevanagari-Regular.ttf'),
                'useOTL' => 2,
                'useKashida' => 0,
            ];

            // echo $html;
            // die;
            $mpdf->WriteHTML($html);

            return response($mpdf->Output('customer-invoice.pdf', 'I'), 200)->header('Content-Type', 'application/pdf');

        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function allInvoicesExportOfCustomer(Request $request){
        $customer_id = $request->input('customer_id');
        $from_date = $request->input('from_date');
        $to_date = $request->input('to_date');
        abort_if(Gate::denies('invoice_share'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        return Excel::download(new CustomerInvoicesExport($customer_id,$from_date,$to_date), 'Invoices-List.xlsx');
    }

    // public function printView($customer_id = null, $address_id = null, $from_date = null, $to_date = null)
    // {
    //     abort_if(Gate::denies('customer_print'), 403);

    //     $customer_id = ($customer_id === 'null') ? null : $customer_id;
    //     $address_id  = ($address_id === 'null') ? null : $address_id;
    //     $from_date   = ($from_date === 'null') ? now()->format('Y-m-d') : $from_date;
    //     $to_date     = ($to_date === 'null') ? now()->format('Y-m-d') : $to_date;

    //     $query = Customer::query()->with('address');

    //     if (!empty($customer_id)) {
    //         $query->where('id', $customer_id);
    //     }

    //     if (!empty($address_id)) {
    //         $query->where('address_id', $address_id);
    //     }

    //     //  COUNT
    //     $query->withCount(['orders as orders_count' => function ($q) use ($from_date, $to_date) {
    //         $q->whereBetween('invoice_date', [$from_date, $to_date]);
    //     }]);

    //     //  SUM
    //     $query->withSum(['orders as orders_sum_grand_total' => function ($q) use ($from_date, $to_date) {
    //         $q->whereBetween('invoice_date', [$from_date, $to_date]);
    //     }], 'grand_total');

    //     //  LATEST invoice_date
    //     $query->withMax(['orders as latest_invoice_date' => function ($q) use ($from_date, $to_date) {
    //         $q->whereBetween('invoice_date', [$from_date, $to_date]);
    //     }], 'invoice_date');

    //     //  SORT
    //     $customers = $query
    //         ->having('orders_count', '>', 0)
    //         ->orderByDesc('latest_invoice_date')
    //         ->get();

    //     return view('admin.customer.print-customer-list', compact('customers'))->render();
    // }
    public function printView($customer_id = null, $address_id = null, $from_date = null, $to_date = null)
    {
        abort_if(Gate::denies('customer_print'), 403);

        $customer_id = ($customer_id === 'null' || $customer_id == null) ? null : $customer_id;
        $address_id  = ($address_id === 'null' || $address_id == null) ? null : $address_id;
        $from_date   = ($from_date === 'null' || $from_date == null) ? now()->format('Y-m-d') : $from_date;
        $to_date     = ($to_date === 'null' || $to_date == null) ? now()->format('Y-m-d') : $to_date;

        //  Detect All Time
        $isAllTime = $from_date == config('app.oldest_start_date');

        $query = Customer::query()->with('address');

        if (!empty($customer_id)) {
            $query->where('id', $customer_id);
        }

        if (!empty($address_id)) {
            $query->where('address_id', $address_id);
        }

        //  COUNT
        $query->withCount(['orders as orders_count' => function ($q) use ($from_date, $to_date, $isAllTime) {
            if (!$isAllTime) {
                $q->whereBetween('invoice_date', [$from_date, $to_date]);
            }
        }]);

        //  SUM
        $query->withSum(['orders as orders_sum_grand_total' => function ($q) use ($from_date, $to_date, $isAllTime) {
            if (!$isAllTime) {
                $q->whereBetween('invoice_date', [$from_date, $to_date]);
            }
        }], 'grand_total');

        //  MAX invoice_date
        $query->withMax(['orders as latest_invoice_date' => function ($q) use ($from_date, $to_date, $isAllTime) {
            if (!$isAllTime) {
                $q->whereBetween('invoice_date', [$from_date, $to_date]);
            }
        }], 'invoice_date');

        //  NEW: MAX created_at (TIME)
        $query->withMax(['orders as latest_created_at' => function ($q) use ($from_date, $to_date, $isAllTime) {
            if (!$isAllTime) {
                $q->whereBetween('invoice_date', [$from_date, $to_date]);
            }
        }], 'created_at');

        //  FILTER customers having orders
        $query->having('orders_count', '>', 0);

        //  SORTING
        if ($isAllTime) {
            $query->orderBy('name')
                ->orderBy('guardian_name');
        } else {
            $query->orderByDesc('latest_invoice_date')
                ->orderByDesc('latest_created_at'); //  time priority
        }

        $customers = $query->get();

        return view('admin.customer.print-customer-list', compact('customers'))->render();
    }

    public function export($customer_id = null, $address_id = null, $from_date = null, $to_date = null)
    {
        abort_if(Gate::denies('customer_export'), 403);

        $customer_id = ($customer_id === 'null' || $customer_id == null) ? null : $customer_id;
        $address_id  = ($address_id === 'null' || $address_id == null) ? null : $address_id;
        $from_date   = ($from_date === 'null' || $from_date == null) ? now()->format('Y-m-d') : $from_date;
        $to_date     = ($to_date === 'null' || $to_date == null) ? now()->format('Y-m-d') : $to_date;

        $filename = 'Customers';

        return Excel::download(
            new CustomerExport($customer_id, $address_id, $from_date, $to_date),
            $filename . '.xlsx'
        );
    }


    public function create()
    {
        $addresses = Address::orderByRaw('CAST(address AS SIGNED), address')->get();
        $htmlView = view('admin.customer.create', compact('addresses'))->render();
        return response()->json(['success' => true, 'htmlView' => $htmlView]);
    }

    public function store(CreateRequest $request)
    {
        $input = $request->all();
        if ((auth()->user()->hasRole(config('app.roleid.super_admin')))) {
            $input['is_verified']=true;
        }

        $customer=Customer::create($input);
        return response()->json(['success' => true,
        'message' => trans('messages.crud.add_record'),
        'alert-type'=> trans('quickadmin.alert-type.success'),
        'title' => trans('quickadmin.customers.customer'),
        'selectdata' => [
            'id' => $customer->id,
            'name' => $customer->full_name,
            'formtype' => 'customer',
            ],
        ], 200);
    }

    public function edit($id)
    {
        $customer = Customer::with('address')->findOrFail($id);
        $addresses =   Address::orderByRaw('CAST(address AS SIGNED), address')->get();
        $htmlView = view('admin.customer.edit', compact('addresses','customer'))->render();
        return response()->json(['success' => true, 'htmlView' => $htmlView]);
    }

    public function update(UpdateRequest $request, Customer $customer)
    {
        $input = $request->all();
        $input['name']=ucwords($request->name);
        $customer->update($input);
        return response()->json(['success' => true,
        'message' => trans('messages.crud.update_record'),
        'alert-type'=> trans('quickadmin.alert-type.success')], 200);
    }

    public function destroy($id)
    {
        abort_if(Gate::denies('customer_delete'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        $customer = Customer::with('orders.orderProduct')->findOrFail($id);
        foreach ($customer->orders as $order) {
            $order->orderProduct()->forceDelete();
            $order->forceDelete();
        }
        $customer->forceDelete();
        return response()->json([
            'success' => true,
            'message' => trans('messages.crud.delete_record'),
            'alert-type' => trans('quickadmin.alert-type.success'),
            'title' => trans('quickadmin.customers.customer'),
        ], 200);
    }

    public function sendAllInvoicesWhatsapp(Request $request)
    {
        abort_if(Gate::denies('invoice_print'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        try {
            $customer_id = $request->customer_id;
            $from_date   = $request->from_date ?: now()->format('Y-m-d');
            $to_date     = $request->to_date ?: now()->format('Y-m-d');

            if (!$customer_id || $customer_id == 'null') {
                return response()->json([
                    'success' => false,
                    'message' => 'Customer required'
                ]);
            }

            $customer = Customer::find($customer_id);

            if (!$customer) {
                return response()->json([
                    'success' => false,
                    'message' => 'Customer not found'
                ]);
            }

            // Get Orders
            $orders = Order::where('customer_id', $customer_id)
                ->whereDate('invoice_date', '>=', $from_date)
                ->whereDate('invoice_date', '<=', $to_date)
                ->orderBy('id', 'desc')
                ->get();

            if ($orders->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No invoices found'
                ]);
            }

            // Whatsapp QR and Instagram QR
            // $whatsapp = Setting::where('key','whatsapp_qr_code')->where('visible',1)->first();
            // $instagram = Setting::where('key','instagram_qr_code')->where('visible',1)->first();

            // $whatsappUrl = ($whatsapp && $whatsapp->status == 1 && $whatsapp->image && !empty($whatsapp->image->file_url))
            //     ? $whatsapp->image->file_url : null;

            // $instagramUrl = ($instagram && $instagram->status == 1 && $instagram->image && !empty($instagram->image->file_url))
            //     ? $instagram->image->file_url : null;

            // Generate HTML from Blade
            $html = view('admin.order.print-orders-list', [
                'customer' => $customer,
                'allorders' => $orders,
                'sumGrandTotal' => $orders->sum('grand_total'),
                'duration' => $from_date . ' - ' . $to_date,
                'customer_name' => $customer->name ?? '',
                'singleCustomerView' => true,
                // 'whatsappUrl' => $whatsappUrl,
                // 'instagramUrl' => $instagramUrl,
            ])->render();


            $mpdf = new Mpdf([
                'mode' => 'utf-8',
                'format' => 'A4',
                'default_font' => 'notosansdevanagari',
                'autoScriptToLang' => true,
                'autoLangToFont' => true,
                'curlAllowUnsafeSslRequests' => true,
            ]);

            $mpdf->fontdata['notosansdevanagari'] = [
                'R' => public_path('fonts/Noto_Sans_Devanagari/NotoSansDevanagari-Regular.ttf'),
                'useOTL' => 2,
                'useKashida' => 0,
            ];


            $mpdf->SetMargins(10, 10, 10);

            $mpdf->WriteHTML($html);

            $filename = "all_invoices_" . time() . ".pdf";

            $folderPath = public_path('storage/invoices');
            if (!file_exists($folderPath)) {
                mkdir($folderPath, 0777, true);
            }

            $filePath = $folderPath . '/' . $filename;

            $mpdf->Output($filePath, \Mpdf\Output\Destination::FILE);

            $pdfUrl = asset("storage/invoices/" . $filename);

            // Mobile Format
            $mobile = preg_replace('/[^0-9]/', '', $customer->phone ?? '');
            $mobile = config('constant.default_country_code') . $mobile;

            if (empty($mobile)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Customer mobile not found'
                ]);
            }

            // Send WhatsApp
            $result = singleInvoiceNotification(
                $mobile,
                $customer->name ?? 'Customer',
                $pdfUrl,
                $filename
            );

            return response()->json([
                'success' => $result['success'] ?? false,
                'message' => $result['success'] ? 'WhatsApp sent successfully' : 'WhatsApp failed',
                'error'   => $result['error'] ?? null
            ]);

        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error occurred',
                'error' => $e->getMessage()
            ]);
        }
    }

    //***************************Phone-Book Methods************************************** */

    public function showPhoneBook(PhoneBookDataTable $dataTable){
        //$addresses = Address::orderBy('address','asc')->get();
        $addresses = Address::orderByRaw('CAST(address AS SIGNED), address')->get();
        $customers = Customer::orderBy('name')->orderBy('guardian_name')->get();
        return $dataTable->render('admin.customer.phone-book',compact('addresses','customers'));
    }

    public function PhoneBookprintView($customer_id = null, $address_id = null)
    {
        abort_if(Gate::denies('phone_book_print'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $query = Customer::query();

        //  handle 'null' string also
        if (!empty($customer_id) && $customer_id !== 'null') {
            $query->where('id', $customer_id);
        }

        if (!empty($address_id) && $address_id !== 'null') {
            $query->where('address_id', $address_id);
        }

        $customers = $query->orderBy('name','asc')->get();

        return view('admin.customer.print-phone-book', compact('customers'))->render();
    }

    public function PhoneBookexport($customer_id = null,$address_id = null){
        abort_if(Gate::denies('phone_book_export'), Response::HTTP_FORBIDDEN, '403 Forbidden');  
        return Excel::download(new PhoneBookExport($customer_id,$address_id), 'phone-book.xlsx');
    }

    public function PhoneBooksharewhatsapp(Customer $customer)
    {
        try {
            $sent = sendWhatsappTemplate(
                $customer->phone,
                $customer->name,
                getSetting('whatsapp_url') ?? 'N/A',
                getSetting('instagram_url') ?? 'N/A'           
            );

            return response()->json([
                'success' => $sent,
                'message' => $sent ? 'WhatsApp sent successfully' : 'Failed to send'
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'success' => false,
                'message' => $th->getMessage()
            ]);
        }
        
    }

    public function PhoneBooksharewhatsappBulk(Request $request)
    {
        try {

            $phones = $request->phones;
            $data = getDynamicSetting('dynamic_whatsapp_message');

            if (!$data) {
                return response()->json([
                    'success' => false,
                    'message' => 'Template not found'
                ]);
            }

            foreach ($phones as $phone) {
                SendWhatsappTemplateJob::dispatch(
                    $phone,
                    $data['description'] ?? '',
                    $data['number'] ?? '',
                    $data['company_name'] ?? ''
                );
            }

            return response()->json([
                'success' => true,
                'message' => 'WhatsApp messages queued successfully'
            ]);

        } catch (\Throwable $th) {
            return response()->json([
                'success' => false,
                'message' => $th->getMessage()
            ]);
        }
    }

    

    
}
