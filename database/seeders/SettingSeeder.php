<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class SettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('settings')->truncate();
        //
        $settings = [
            // [
            //     'key'    => 'site_logo',
            //     'value'  => null,
            //     'type'   => 'image',
            //     'details' => null,
            //     'display_name'=>'Site Logo',
            //     'group'  => 'web',
            //     'status' => 1,
            //     'created_at' => Carbon::now()->format('Y-m-d H:i:s'),
            //     'created_by' => 1,
            // ],
            // [
            //     'key'    => 'favicon',
            //     'value'  => null,
            //     'type'   => 'image',
            //     'details' => null,
            //     'display_name'=>'Favicon',
            //     'group'  => 'web',
            //     'status' => 1,
            //     'created_at' => Carbon::now()->format('Y-m-d H:i:s'),
            //     'created_by' => 1,
            // ],
            [

                'key'    => 'company_name',
                'value'  => 'Invoice',
                'type'   => 'text',
                'display_name'  => 'Company Name [Login Page,Sidebar Top Title]',
                'group'  => 'web',
                'details' => null,
                'status' => 1,
                'created_at' => Carbon::now()->format('Y-m-d H:i:s'),
                'created_by' => 1,
            ],
            [

                'key'    => 'company_email',
                'value'  => 'khushisoni.hipl@gmail.com',
                'type'   => 'text',
                'display_name'  => 'Company Email [Receive DB Backup]',
                'group'  => 'web',
                'details' => null,
                'status' => 1,
                'created_at' => Carbon::now()->format('Y-m-d H:i:s'),
                'created_by' => 1,
            ],
            [
                'key'    => 'share_invoice_mail_message',
                'value'  => 'Dear [PARTY_NAME] , Please Find your Invoice Detail below.',
                'type'   => 'text_area',
                'details' => '[PARTY_NAME], [SUPPORT_EMAIL], [SUPPORT_PHONE], [APP_NAME]',
                'display_name'=>'Share-Invoice Mail Message',
                'group'  => 'web',
                'status' => 1,
                'created_at' => Carbon::now()->format('Y-m-d H:i:s'),
                'created_by' => 1,
            ],
            [
                'key'    => 'share_invoice_whatsapp_message',
                'value'  =>  'Dear Customer , Please Find your Invoice Detail below.',
                'type'   => 'text',
                'details' => null,
                'display_name'=>'Share-Invoice Whatsapp Message',
                'group'  => 'web',
                'status' => 1,
                'created_at' => Carbon::now()->format('Y-m-d H:i:s'),
                'created_by' => 1,
            ],
            [
                'key'    => 'custom_invoice_print_message',
                'value'  =>  'Hello Dear, Please check your invoice Details. If there is any query , kindly contact with us.',
                'type'   => 'text',
                'details' => null,
                'display_name'=>'Custom Print-Invoice Bottom Message',
                'group'  => 'web',
                'status' => 1,
                'created_at' => Carbon::now()->format('Y-m-d H:i:s'),
                'created_by' => 1,
            ],
            [
                'key'    => 'invoice_pdf_top_title',
                'value'  =>  'Kanak Bangles',
                'type'   => 'text',
                'details' => '20',
                'display_name'=>'Invoice Pdf Top Title',
                'group'  => 'web',
                'status' => 1,
                'created_at' => Carbon::now()->format('Y-m-d H:i:s'),
                'created_by' => 1,
            ],
            [
                'key'    => 'invoice_allow_day_admin_accountant',
                'value'  =>  7,
                'type'   => 'number',
                'details' => null,
                'display_name'=>'Invoice access allow Days for admin & accountent role',
                'group'  => 'web',
                'status' => 1,
                'created_at' => Carbon::now()->format('Y-m-d H:i:s'),
                'created_by' => 1,
            ],
            [
                'key' => 'whatsapp_qr_code',
                'value' => null,
                'type' => 'image',
                'display_name' => 'Whatsapp QR Code',
                'group' => 'upload', 
                'details' => null,
                'status' => 1,
                'created_at' => Carbon::now()->format('Y-m-d H:i:s'),
                'created_by' => 1,
            ],
            [
                'key' => 'instagram_qr_code',
                'value' => null,
                'type' => 'image',
                'display_name' => 'Instagram QR Code',
                'group' => 'upload', 
                'details' => null,
                'status' => 1,
                'created_at' => Carbon::now()->format('Y-m-d H:i:s'),
                'created_by' => 1,
            ],
            [
                'key' => 'whatsapp_url',
                'value' => null,
                'type' => 'text',
                'display_name' => 'Whatsapp URL',
                'group' => 'web', 
                'details' => null,
                'status' => 1,
                'created_at' => Carbon::now()->format('Y-m-d H:i:s'),
                'created_by' => 1,
            ],
            [
                'key' => 'instagram_url',
                'value' => null,
                'type' => 'text',
                'display_name' => 'Instagram URL',
                'group' => 'web', 
                'details' => null,
                'status' => 1,
                'created_at' => Carbon::now()->format('Y-m-d H:i:s'),
                'created_by' => 1,
            ],
            [
                'key'           => 'allowed_ips',
                'value'         => json_encode([
                                        '192.168.0.1',
                                        '192.168.0.2',
                                        '192.168.0.3',
                                    ]),
                'type'          => 'json',
                'details'       => null,
                'display_name'  => 'IP address',
                'group'         => 'ip_restriction',
                'status'        => 1,
                'created_at'    => now(),
                'created_by'    => 1,
            ],  
            [
                'key'    => 'dynamic_whatsapp_message',
                'value'  => "नमस्ते,\n\nजरूरी सूचना:\n\n{description}\n\nअधिक जानकारी के लिए संपर्क करें - {phone}\n\n{company_name}\nधन्यवाद",
                'details'=> null,  
                'type'   => 'text_area',
                'display_name' => 'Dynamic WhatsApp Message',
                'group'  => 'whatsapp',
                'status' => 1,
                'created_at' => Carbon::now(),
                'created_by' => 1,
            ]
        ];

        Setting::insert($settings);
    }
}
