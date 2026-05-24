<?php

namespace App\Http\Controllers;

use App\Http\Requests\Setting\UpdateRequest;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class SettingController extends Controller
{

    public function index($tab = 'web')
    {
        abort_if(Gate::denies('setting_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        $settings = Setting::where('status', 1)->get();
        // $settings = $settings->where('group', $tab);

        //  Get ONLY current tab data
       

        if($tab == 'whatsapp') {
            $settings = Setting::with('image')
            ->where('status', 1)
            ->where('group', 'whatsapp')
            ->where('key', '!=', 'dynamic_whatsapp_message')
            ->get();
        }else{
             $settings = Setting::with('image')
            ->where('status', 1)
            ->where('group', $tab)
            ->get();

        }

        // $allSettingType = Setting::groupBy('group')->pluck('group');
        $allSettingType = Setting::where('status', 1)
            ->select('group')
            ->distinct()
            ->pluck('group')
            ->toArray();

        $whatsappSetting = Setting::where('key', 'dynamic_whatsapp_message')->first();

        $whatsappTemplate = $whatsappSetting->value ?? '';
        $whatsappDetails = json_decode($whatsappSetting->details ?? '{}', true);

        return view('admin.setting.index', compact('settings', 'allSettingType', 'tab', 
        'whatsappTemplate',
    'whatsappDetails'
    ));
    }

    public function loadTabContent($groupType)
    {
        // Fetch the settings for the specific groupType
        $settings = Setting::where('group', $groupType)->where('status', 1)->get();

        return view('admin.setting.index', compact('settings'));
    }

    public function update(UpdateRequest $request, Setting $setting)
    {
        //dd($request->all());
        $data = $request->all();
        try {
            DB::beginTransaction();

            foreach ($data as $key => $value) {


                // dd($request->file($key));

                //  SKIP remove fields
                if (str_starts_with($key, 'remove_')) {
                    continue;
                }

                $setting = Setting::where('key', $key)->first();
                $setting_value = $value;
                if ($setting) {

                  if ($setting->type === 'image') {

                        $remove = $request->get('remove_'.$key);

                        // DELETE
                        if ($remove == 1 && !$request->hasFile($key)) {
                            if ($setting->image) {
                                deleteFile($setting->image->id);
                            }
                        }

                        // UPLOAD NEW
                        if ($request->hasFile($key)) {

                            // delete old first
                            if ($setting->image) {
                                deleteFile($setting->image->id);
                            }

                            uploadImage(
                                $setting,
                                $request->file($key),
                                'settings/images/',
                                "setting",
                                'original',
                                'save',
                                null
                            );
                        }

                        //  VERY IMPORTANT LINE
                        $setting->load('image'); //  refresh relation

                        $setting_value = null;
                    } 
                    else {
                        // Handle other fields
                        $setting->value = $setting_value;
                    }
                    $setting->save();
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => trans('messages.crud.update_record'),
                'alert-type' => trans('quickadmin.alert-type.success')
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            dd($e->getMessage());
        }
    }

    public function toggleStatus(Request $request)
    {
        $request->validate([
            'key' => 'required|string',
            'visible' => 'required|in:0,1',
        ]);

        $setting = Setting::where('key', $request->key)->first();

        if (!$setting) {
            return response()->json([
                'success' => false,
                'message' => 'Setting not found'
            ], 404);
        }

        $setting->visible = $request->visible;
        $setting->save();

        return response()->json([
            'success' => true,
            'message' => 'Visibility updated successfully'
        ]);
    }

     public function updateIPAddress(Request $request)
    {

    // dd($request->all());
        $request->validate([
            'ip_address' => ['required', 'array', 'min:1'],
            'ip_address.*' => ['required', 'ip', 'distinct']
        ], [
            'ip_address.required' => 'Please enter at least one IP address.',
            'ip_address.array' => 'IP addresses must be an array.',
            'ip_address.min' => 'Please enter at least one IP address.',
            'ip_address.*.required' => 'Please enter an IP address.',
            'ip_address.*.ip' => 'Please enter a valid IP address.',
            'ip_address.*.distinct' => 'Please enter distinct IP addresses.',
        ]);

        try {
            $setting = Setting::where('key', 'allowed_ips')->first();

            $setting->update([
                'value' => json_encode($request->ip_address)
            ]);

            return response()->json([
                'success' => true,
                'message' => 'IP addresses updated successfully'
            ]);

        } catch (\Throwable $th) {
            return response()->json([
                'success' => false,
                'error' => $th->getMessage()
            ], 400);
        }
    }
    
    public function saveWhatsappTemplate(Request $request)
    {
    $request->validate(
            [
                'wa_description'   => 'required|string|max:255',
                'wa_number'        => 'required|digits:10',
                'wa_company_name' => 'required|string|max:255',
            ],
            [
                'wa_description.required' => 'Please enter the description.',
                'wa_description.string'   => 'Description must be valid text.',
                'wa_description.max'      => 'Description cannot exceed 255 characters.',

                'wa_number.required' => 'Please enter the phone number.',
                'wa_number.digits'   => 'Phone number must be exactly 10 digits.',

                'wa_company_name.required' => 'Please enter the company name.',
                'wa_company_name.string'   => 'Company name must be valid text.',
                'wa_company_name.max'      => 'Company name cannot exceed 255 characters.',
            ]
        );

        $variables = [
            'description' => $request->wa_description ?? '',
            'number' => $request->wa_number ?? '',
            'company_name' => $request->wa_company_name ?? '',
        ];

        Setting::updateOrCreate(
            ['key' => 'dynamic_whatsapp_message'],
            [
                'value' => Setting::where('key', 'dynamic_whatsapp_message')->value('value'),

                'details' => json_encode($variables),

                'type' => 'text_area',
                'group' => 'whatsapp',
                'status' => 1
            ]
        );

        return response()->json(['message' => 'Saved successfully']);
    }

        
}
