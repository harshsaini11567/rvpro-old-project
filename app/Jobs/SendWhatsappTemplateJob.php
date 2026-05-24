<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;

class SendWhatsappTemplateJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $phone;
    public $description;
    public $number;
    public $company_name;

    public function __construct($phone, $description, $number, $company_name)
    {
        $this->phone = $phone;
        $this->description = $description;
        $this->number = $number;
        $this->company_name = $company_name;
    }

    public function handle()
    {
        $mobile = preg_replace('/[^0-9]/', '', $this->phone);

        if (!$mobile) return;

        $mobile = config('constant.default_country_code') . $mobile;

        Http::withToken(config('services.whatsapp.waba_token'))
            ->post(
                'https://graph.facebook.com/v24.0/' . config('services.whatsapp.phone_number_id') . '/messages',
                [
                    'messaging_product' => 'whatsapp',
                    'to' => $mobile,
                    'type' => 'template',
                    'template' => [
                        'name' => 'dynamic_alert_message',
                        'language' => [
                            'code' => 'hi'
                        ],
                        'components' => [
                            [
                                'type' => 'body',
                                'parameters' => [
                                    ['type' => 'text', 'text' => $this->description],
                                    ['type' => 'text', 'text' => $this->number],
                                    ['type' => 'text', 'text' => $this->company_name],
                                ]
                            ]
                        ]
                    ]
                ]
            );
    }
}