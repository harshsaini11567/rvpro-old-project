<?php

use App\Models\Order;
use App\Models\Setting;
use App\Models\Uploads;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str as Str;
use App\Events\InvoiceUpdated;
use Illuminate\Support\Facades\Http;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Customer;
// use PDF;

if (!function_exists('printr')) {
    function printr($data)
    {
        echo "<pre>";
        print_r($data);
        echo "</pre>";
        die;
    }
}

if (!function_exists('dispatchInvoiceUpdatedEvent')) {
    function dispatchInvoiceUpdatedEvent() {
        event(new InvoiceUpdated());
    }
}

if (!function_exists('getCommonValidationRuleMsgs')) {
	function getCommonValidationRuleMsgs()
	{
		return [
            'currentpassword.required'=>'The current Password is required.',
			'password.required' => 'The new Password is required.',
			'password.min' => 'The new Password must be at least 8 characters',
			'password.different' => 'The new Password and current password must be different.',
			'password.confirmed' => 'The Password confirmation does not match.',
			'password_confirmation.required' => 'The new password confirmation is required.',
			'password_confirmation.min' => 'The new password confirmation must be at least 8 characters',
			'email.required' => 'Please enter email address.',
			'email.email' => 'Email is not valid. Enter email address for example test@gmail.com',
            'email.exists' => "Please Enter Valid Registered Email!",
            'password_confirmation.same' => 'The confirm password and new password must match.'
		];
	}
}

if (!function_exists('generateRandomString')) {
	function generateRandomString($length = 20) {

		$randomString = Str::random($length);

		return $randomString;
	}
}

if (!function_exists('getWithDateTimezone')) {
	function getWithDateTimezone($date) {
        $newdate= Carbon::parse($date)->setTimezone(config('app.timezone'))->format('d-m-Y H:i:s');
		return $newdate;
	}
}

if (!function_exists('uploadImage')) {
	/**
	 * Upload Image.
	 *
	 * @param array $input
	 *
	 * @return array $input
	 */
	function uploadImage($directory, $file, $folder, $type="profile", $fileType="jpg",$actionType="save",$uploadId=null,$orientation=null)
	{
		$oldFile = null;

        if($actionType == "save"){

			$upload               		= new Uploads;
		}else{

			$upload               		= Uploads::find($uploadId);
			$oldFile = $upload->file_path;

		}
        $upload->file_path      	= $file->store($folder, 'public');
		$upload->extension      	= $file->getClientOriginalExtension();
		$upload->original_file_name = $file->getClientOriginalName();
		$upload->type 				= $type;
		$upload->file_type 			= $fileType;
		$upload->orientation 		= $orientation;
		$response             		= $directory->uploads()->save($upload);

        // delete old file
        if ($oldFile) {
            Storage::disk('public')->delete($oldFile);
        }

		return $upload;
	}
}

if (!function_exists('deleteFile')) {
	/**
	 * Destroy Old Image.	 *
	 * @param int $id
	 */
	function deleteFile($upload_id)
	{
		$upload = Uploads::find($upload_id);
		Storage::disk('public')->delete($upload->file_path);
		$upload->delete();
		return true;
	}
}


if (!function_exists('getSetting')) {
	function getSetting($key)
	{
		$result = null;
		$setting = Setting::where('key',$key)->where('status',1)->first();
		if($setting->type == 'image'){
			$result = $setting->image_url;
		}elseif($setting->type == 'video'){
			$result = $setting->video_url;
		}else{
			$result = $setting->value;
		}
		return $result;
	}
}

// if (!function_exists('generateInvoiceNumber')) {
//     function generateInvoiceNumber($orderId) {
//         dd($orderId);
//         $timeframe = now()->format('M-y'); // Get the current month abbreviation
//         $invoiceNumber = strtoupper($timeframe) . '-' . str_pad($orderId, 4, '0', STR_PAD_LEFT);
//         return $invoiceNumber;
//     }
// }

if (!function_exists('generateInvoiceNumber')) {
    function generateInvoiceNumber($orderId) {
        DB::beginTransaction(); // Start a database transaction
        try {
            $currentMonthYear = now()->format('M-y'); // Get the current month and year, e.g., Mar24
            $lastInvoiceNumber = Order::where('invoice_number', 'like', $currentMonthYear . '%')->orderBy('created_at', 'desc')->lockForUpdate()->first();
            if ($lastInvoiceNumber) {
                // Extract the numeric part of the last invoice number
                $lastNumber = (int)substr($lastInvoiceNumber->invoice_number, -4);
                $nextNumber = str_pad($lastNumber + 1, 4, '0', STR_PAD_LEFT);
            } else {
                $nextNumber = '0001';
            }
            // Create the new invoice number
            $invoiceNumber = strtoupper($currentMonthYear) . '-' . $nextNumber;
            DB::commit(); // Commit the transaction
            return $invoiceNumber;
        } catch (\Exception $e) {
            DB::rollback(); // Rollback the transaction if an exception occurs
            throw $e;
        }
    }
}

if (!function_exists('generateInvoicePdf')) {
    function generateInvoicePdf($order,$type=null) {
        $order = Order::with('orderProduct.product')->findOrFail($order);
        $pdfFileName = 'invoice_' . $order->invoice_number . '.pdf';
        $pdf = Pdf::loadView('admin.order.pdf.invoice-pdf', compact('order','type'));
        $pdfContent = $pdf->output();
        // Create a temporary file to save the PDF
        $customer_name = $order->customer->full_name;
        $pdfFileName = $order->invoice_number.'_'.$customer_name . '.pdf';

        //return $pdf->download($pdfFileName);
        return ['pdfContent' => $pdfContent,'pdfFileName' => $pdfFileName];
    }
}

if (!function_exists('generateInvoicePdfSupportHindi')) {
    function generateInvoicePdfSupportHindi($order, $type = null)
    {
        $order = Order::with('orderProduct.product')->findOrFail($order);

        $customer_name = $order->customer->full_name;
        $pdfFileName = $order->invoice_number . '_' . $customer_name . '.pdf';

        // Render blade view to HTML
        $html = view('admin.order.pdf.invoice-pdf', compact('order', 'type'))->render();

        // Use mPDF (Hindi supported)
        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'default_font' => 'notosansdevanagari', //  Hindi font
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'margin_top' => 10,
            'margin_bottom' => 10,
            'margin_left' => 10,
            'margin_right' => 10,
        ]);

        $mpdf->WriteHTML($html);

        // Get PDF content
        $pdfContent = $mpdf->Output('', 'S');

        return [
            'pdfContent' => $pdfContent,
            'pdfFileName' => $pdfFileName
        ];
    }
}


if (!function_exists('str_limit_custom')) {
    /**
     * Limit the number of characters in a string.
     *
     * @param  string  $value
     * @param  int  $limit
     * @param  string  $end
     * @return string
     */
    function str_limit_custom($value, $limit = 100, $end = '...')
    {
        return \Illuminate\Support\Str::limit($value, $limit, $end);
    }
}


/// Function for handling Data Type of a number , if 50.00 then return 50 , if 50.64 then return 50.64, if 50.60 then return 50.6
/// It will return 2 digit after point

// if(!function_exists('handleDataTypeTwoDigit')){
//     function handleDataTypeTwoDigit($number){
//         $number = $number == intval($number) ? intval($number) : number_format($number, 2, '.', '');

//         return $number;
//     }
// }

/**
 * Returns number in Indian format with up to 2 decimals (no trailing zeros).
 * Example: 130400 → 1,30,400 | 50.60 → 50.6 | 50.00 → 50
 */
// if (!function_exists('handleDataTypeTwoDigit')) {
//     function handleDataTypeTwoDigit($number)
//     {
//         if ($number === null || $number === '') {
//             return 0;
//         }

//         $number = (float) $number;

//         // Remove unnecessary decimals
//         if ($number == (int) $number) {
//             $formatted = (int) $number;
//         } else {
//             $formatted = rtrim(rtrim(number_format($number, 2, '.', ''), '0'), '.');
//         }

//         // Apply Indian number format
//         $parts = explode('.', $formatted);
//         $int = $parts[0];
//         $dec = isset($parts[1]) ? '.' . $parts[1] : '';

//         $last3 = substr($int, -3);
//         $rest = substr($int, 0, -3);

//         if ($rest != '') {
//             $last3 = ',' . $last3;
//         }

//         $rest = preg_replace("/\B(?=(\d{2})+(?!\d))/", ",", $rest);

//         return $rest . $last3 . $dec;
//     }
// }

if (!function_exists('handleDataTypeTwoDigit')) {
    function handleDataTypeTwoDigit($number, $withComma = true)
    {
        if ($number === null || $number === '') {
            return 0;
        }

        $number = (float) $number;

        // Remove unnecessary decimals
        if ($number == (int) $number) {
            $formatted = (string) (int) $number;
        } else {
            $formatted = rtrim(rtrim(number_format($number, 2, '.', ''), '0'), '.');
        }

        //  If comma not required → return plain number
        if (!$withComma) {
            return $formatted;
        }

        //  Apply Indian number format
        $parts = explode('.', $formatted);
        $int = $parts[0];
        $dec = isset($parts[1]) ? '.' . $parts[1] : '';

        $last3 = substr($int, -3);
        $rest = substr($int, 0, -3);

        if ($rest != '') {
            $last3 = ',' . $last3;
        }

        $rest = preg_replace("/\B(?=(\d{2})+(?!\d))/", ",", $rest);

        return $rest . $last3 . $dec;
    }
}



/// It will return 3 digit after point
if (!function_exists('handleDataTypeThreeDigit')) {
    function handleDataTypeThreeDigit($number) {
        $number = $number == intval($number) ? intval($number) : number_format($number, (fmod($number, 1) !== 0) ? 3 : 0, '.', '');

        return $number;
    }
}

/// Calculate Category Amount Ratio's percentage

if (!function_exists('CategoryAmountPercent')) {
    function CategoryAmountPercent($amount , $totalAmount) {
        if ($totalAmount == 0) {
            return '0.00%';
        }
        $percentShare = ($amount / $totalAmount) * 100;
        return number_format($percentShare, 2) . '%';
    }
}

if (!function_exists('customNumberFormat')) {
    function customNumberFormat($number)
    {
        return '₹' . number_format($number, 2);
    }
}

if (!function_exists('sendWhatsAppLedgerPdf')) {
    function sendWhatsAppLedgerPdf($mobile, $customerName, $date, $amount, $pdfUrl, $filename)
    {
        try {
            $response = Http::withToken(config('services.whatsapp.waba_token'))
                ->post('https://graph.facebook.com/v24.0/' . config('services.whatsapp.phone_number_id') . '/messages', [
                    'messaging_product' => 'whatsapp',
                    'to' => $mobile,
                    'type' => 'template',
                    'template' => [
                        'name' => 'invoice_pdf_notification',
                        'language' => ['code' => 'hi'],
                        'components' => [
                            [
                                'type' => 'header',
                                'parameters' => [
                                    [
                                        'type' => 'document',
                                        'document' => [
                                            'link' => $pdfUrl,
                                            'filename' => $filename
                                        ]
                                    ]
                                ]
                            ],
                            [
                                'type' => 'body',
                                'parameters' => [
                                    [
                                        'type' => 'text',
                                        'text' => $customerName
                                    ],
                                    [
                                        'type' => 'text',
                                        'text' => $date
                                    ],
                                    [
                                        'type' => 'text',
                                        'text' => $amount
                                    ]
                                ]
                            ]
                        ]
                    ]
                ]);

            return [
                'success' => $response->successful(),
                'response' => $response->json()
            ];

        } catch (\Throwable $e) {
            // Log::error('WhatsApp helper exception', [
            //     'message' => $e->getMessage()
            // ]);

            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
}

if (!function_exists('sendApprovalWhatsApp')) {
    function sendApprovalWhatsApp(Customer $customer, $companyName)
    {
        try {
            $mobile = trim($customer->phone);

            if (empty($mobile)) {
                return false;
            }

            $mobile = preg_replace('/[^0-9]/', '', $mobile);
            $mobile = config('constant.default_country_code') . $mobile;

            $whatsAppUrl  = Setting::where('key','whatsapp_url')->value('value') ?? 'N/A';
            $instagramUrl = Setting::where('key','instagram_url')->value('value') ?? 'N/A';

            $supportNumber = config('services.customer_support.phone_number', 'N/A');

            $response = Http::withToken(config('services.whatsapp.waba_token'))
                ->post('https://graph.facebook.com/v24.0/' . config('services.whatsapp.phone_number_id') . '/messages', [
                    'messaging_product' => 'whatsapp',
                    'to' => $mobile,
                    'type' => 'template',
                    'template' => [
                        'name' => 'customer_approve_notification', 
                        'language' => [
                            'code' => 'hi' 
                        ],
                        'components' => [
                            [
                                'type' => 'body',
                                'parameters' => [
                                    [
                                        'type' => 'text',
                                        'text' => $customer->name
                                    ],
                                    [
                                        'type' => 'text',
                                        'text' => $companyName
                                    ],
                                    [
                                        'type' => 'text',
                                        'text' => $whatsAppUrl
                                    ],
                                    [
                                        'type' => 'text',
                                        'text' => $instagramUrl
                                    ],
                                    [
                                        'type' => 'text',
                                        'text' => $supportNumber
                                    ]
                                ]
                            ]
                        ]
                    ]
                ]);

            return $response->successful();

        } catch (\Throwable $e) {
            // Log::error('Approval WhatsApp Error', [
            //     'customer_id' => $customer->id,
            //     'message' => $e->getMessage()
            // ]);

            return false;
        }
    }
}


if (!function_exists('sendWhatsappTemplate')) {
    function sendWhatsappTemplate($customerMobile, $customerName, $whatsAppUrl, $instagramUrl)
    {
        try {
            $mobile = preg_replace('/[^0-9]/', '', $customerMobile);

            if (!$mobile) {
                return false;
            }

            $mobile = config('constant.default_country_code') . $mobile;

            $response = Http::withToken(config('services.whatsapp.waba_token'))
                ->post('https://graph.facebook.com/v24.0/' . config('services.whatsapp.phone_number_id') . '/messages', [
                    'messaging_product' => 'whatsapp',
                    'to' => $mobile,
                    'type' => 'template',
                    'template' => [
                        'name' => 'group_invite_notification',
                        'language' => [
                            'code' => 'hi'
                        ],
                        'components' => [
                            [
                                'type' => 'body',
                                    'parameters' => [
                                    [
                                        'type' => 'text',
                                        'text' => $customerName
                                    ],
                                    [
                                        'type' => 'text',
                                        'text' => $whatsAppUrl
                                    ],
                                    [
                                        'type' => 'text',
                                        'text' => $instagramUrl
                                    ]

                                ]
                            ]
                        ]
                    ]
                ]);

            return $response->successful();

        } catch (\Throwable $e) {
            // Log::error('WhatsApp Helper Error', [
            //     'message' => $e->getMessage()
            // ]);
            return false;
        }
    }
}

if (!function_exists('singleInvoiceNotification')) {
    function singleInvoiceNotification($mobile, $customerName, $pdfUrl, $filename)
    {
        try {
            $response = Http::withToken(config('services.whatsapp.waba_token'))
                ->post('https://graph.facebook.com/v24.0/' . config('services.whatsapp.phone_number_id') . '/messages', [
                    'messaging_product' => 'whatsapp',
                    'to' => $mobile,
                    'type' => 'template',
                    'template' => [
                        'name' => 'rvpro_single_invoice_notification',
                        'language' => ['code' => 'hi'],
                        'components' => [
                            [
                                'type' => 'header',
                                'parameters' => [
                                    [
                                        'type' => 'document',
                                        'document' => [
                                            'link' => $pdfUrl,
                                            'filename' => $filename
                                        ]
                                    ]
                                ]
                            ],
                            [
                                'type' => 'body',
                                'parameters' => [
                                    [
                                        'type' => 'text',
                                        'text' => $customerName
                                    ],                          
                                ]
                            ]
                        ]
                    ]
                ]);

            return [
                'success' => $response->successful(),
                'response' => $response->json()
            ];

        } catch (\Throwable $e) {
            // Log::error('WhatsApp helper exception', [
            //     'message' => $e->getMessage()
            // ]);

            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
}


if (!function_exists('getDynamicSetting')) {
	function getDynamicSetting($key)
	{
		$result = null;
		$setting = Setting::where('key',$key)->where('status',1)->first();

        if (!$setting) return null;

        //  JSON handling for WhatsApp dynamic data
        if ($key === 'dynamic_whatsapp_message') {
            return json_decode($setting->details ?? '{}', true);
        }

		if($setting->type == 'image'){
			$result = $setting->image_url;
		}elseif($setting->type == 'video'){
			$result = $setting->video_url;
		}else{
			$result = $setting->value;
		}
		return $result;
	}
}

?>
