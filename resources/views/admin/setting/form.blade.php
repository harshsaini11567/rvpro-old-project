@php
    $hasImageType = collect($settings)->contains(fn($s) => $s->type === 'image');
@endphp
<form action="{{ route('settings.update') }}" method="POST" id="settingform" enctype="multipart/form-data">
    <div class="row">
        <div class="col-lg-12 {{ $hasImageType ? 'image-flex image_upload_group' : '' }}">

            @foreach ($settings as $setting)
            <div class="form-group">
                @if ($setting->key == 'invoice_allow_day_admin_accountant')
                    @can('setting_invoice_allow_days')
                    <label for="{{ $setting->key }}">{{ $setting->display_name }}</label>
                    @endcan
                    @else
                    <label for="{{ $setting->key }}">{{ $setting->display_name }}</label>
                @endif

                @if ($setting->type === 'image')

                    {{-- WHATSAPP QR --}}
                    @if ($setting->key == 'whatsapp_qr_code')
                        @can('whatsapp_qr_code_upload')

                            @php $imagePath = $setting->image_url; @endphp

                            <div class="image-upload-wrapper text-center">
                                <label for="{{ $setting->key }}" class="upload-box {{ $imagePath ? 'd-none' : '' }}" id="upload_box_{{ $setting->key }}">
                                    <div class="upload-content">
                                        <div class="plus-icon">+</div>
                                        <p>Add WhatsApp QR</p>
                                    </div>
                                </label>

                                <div class="preview-box {{ !$imagePath ? 'd-none' : '' }}" id="preview_box_{{ $setting->key }}">
                                    <img id="preview_{{ $setting->key }}" src="{{ $imagePath ? asset($imagePath) : '' }}">
                                    <button type="button" class="btn btn-danger btn-sm my-3 remove-image" data-key="{{ $setting->key }}">
                                        Remove
                                    </button>
                                </div>

                                <input type="file" class="d-none image-input" name="{{ $setting->key }}" id="{{ $setting->key }}" data-key="{{ $setting->key }}" accept="image/*">
                                <input type="hidden" name="remove_{{ $setting->key }}" id="remove_{{ $setting->key }}" value="0">
                            </div>

                            {{-- WhatsApp Toggle --}}
                            @php
                                $whatsappSetting = \App\Models\Setting::where('key', 'whatsapp_qr_code')->first();
                            @endphp

                            <div>
                                <label class="font-weight-bold">WhatsApp QR</label><br>
                                <label class="custom-switch">
                                    <input type="checkbox"
                                        class="custom-switch-input setting-toggle"
                                        data-key="whatsapp_qr_code"
                                        {{ $whatsappSetting && $whatsappSetting->visible == 1 ? 'checked' : '' }}>
                                    <span class="custom-switch-indicator"></span>
                                </label>
                            </div>

                        @endcan
                    @endif


                    {{-- INSTAGRAM QR --}}
                    @if ($setting->key == 'instagram_qr_code')
                        @can('instagram_qr_code_upload')

                            @php $imagePath = $setting->image_url; @endphp

                            <div class="image-upload-wrapper text-center">
                                <label for="{{ $setting->key }}" class="upload-box {{ $imagePath ? 'd-none' : '' }}" id="upload_box_{{ $setting->key }}">
                                    <div class="upload-content">
                                        <div class="plus-icon">+</div>
                                        <p>Add Instagram QR</p>
                                    </div>
                                </label>

                                <div class="preview-box {{ !$imagePath ? 'd-none' : '' }}" id="preview_box_{{ $setting->key }}">
                                    <img id="preview_{{ $setting->key }}" src="{{ $imagePath ? asset($imagePath) : '' }}">
                                    <button type="button" class="btn btn-danger btn-sm my-3 remove-image" data-key="{{ $setting->key }}">
                                        Remove
                                    </button>
                                </div>

                                <input type="file" class="d-none image-input" name="{{ $setting->key }}" id="{{ $setting->key }}" data-key="{{ $setting->key }}" accept="image/*">
                                <input type="hidden" name="remove_{{ $setting->key }}" id="remove_{{ $setting->key }}" value="0">
                            </div>

                            {{-- Instagram Toggle --}}
                            @php
                                $instagramSetting = \App\Models\Setting::where('key', 'instagram_qr_code')->first();
                            @endphp

                            <div>
                                <label class="font-weight-bold">Instagram QR</label><br>
                                <label class="custom-switch">
                                    <input type="checkbox"
                                        class="custom-switch-input setting-toggle"
                                        data-key="instagram_qr_code"
                                        {{ $instagramSetting && $instagramSetting->visible == 1 ? 'checked' : '' }}>
                                    <span class="custom-switch-indicator"></span>
                                </label>
                            </div>

                        @endcan
                    @endif

                @endif


                @if ($setting->type === 'number')
                @if ($setting->key == 'invoice_allow_day_admin_accountant')
                @can('setting_invoice_allow_days')
                <input type="number" class="form-control" name="{{ $setting->key }}" value="{{ isset($settings) ? $setting->value : old($setting->value) }}" id="{{ $setting->key}}" autocomplete="true">
                @endcan
                @else
                <input type="number" class="form-control" name="{{ $setting->key }}" value="{{ isset($settings) ? $setting->value : old($setting->value) }}" id="{{ $setting->key}}" autocomplete="true">
                @endif

                @elseif (($setting->type === 'text')  && ($setting->key != 'instagram_url') && ($setting->key != 'whatsapp_url'))
                <input type="text" class="form-control" name="{{ $setting->key }}" value="{{ isset($settings) ? $setting->value : old($setting->value) }}" id="{{ $setting->key}}" autocomplete="true">
                @elseif(($setting->type == 'text_area') && ($setting->key != 'dynamic_whatsapp_message'))
                @if($setting->details)
                @php
                $parameterArray = explode(', ',$setting->details);
                @endphp
                @if($parameterArray)
                @foreach($parameterArray as $parameter)
                <button type="button" class="btn btn-sm btn-info copy-btn mb-1 p-1 font-weight-bold" data-elementVal="{{$parameter}}" data-targetTextareaId="{{ $setting->key }}">{{ $parameter }}</button>
                @endforeach
                @endif
                @endif
                <textarea class="summernote" id="{{ $setting->key}}" data-elementName="{{$setting->key}}" placeholder="{{$setting->display_name}}" name="{{ $setting->key}}" rows="4">{{$setting->value}}</textarea>
                @endif

                {{-- Intagram --}}
                @if(($setting->key == 'instagram_url') && ($setting->key !== 'dynamic_whatsapp_message') && ($setting->type === 'text'))
                    @can('setting_instagram_url')
                        <input type="url" class="form-control" name="instagram_url" value="{{ isset($settings) ? $setting->value : old($setting->value) }}" id="instagram_url" autocomplete="true">
                    @endcan
                @endif

                {{-- Whatsapp --}}
                @if(($setting->key == 'whatsapp_url') && ($setting->key !== 'dynamic_whatsapp_message') && ($setting->type === 'text'))
                    @can('setting_whatsapp_url')
                        <input type="url" class="form-control" name="whatsapp_url" value="{{ isset($settings) ? $setting->value : old($setting->value) }}" id="whatsapp_url" autocomplete="true">
                    @endcan
                @endif


                {{-- Dynamic WhatsApp Template --}}
                @if ($setting->type === 'text_area')

                    <label class="font-weight-bold">(Phone Book Template)</label>

                    {{-- Skip normal textarea for dynamic WhatsApp --}}
                    @if($setting->key !== 'dynamic_whatsapp_message')

                        @if(!empty($setting->details))
                            @php
                                $parameterArray = array_filter(array_map('trim', explode(',', $setting->details)));
                            @endphp

                            <div class="mb-2">
                                @foreach($parameterArray as $parameter)
                                    <button type="button"
                                        class="btn btn-sm btn-info copy-btn mb-1 p-1 font-weight-bold"
                                        data-elementval="{{ $parameter }}"
                                        data-targettextareaid="{{ $setting->key }}">
                                        {{ $parameter }}
                                    </button>
                                @endforeach
                            </div>
                        @endif

                        <textarea
                            class="summernote"
                            id="{{ $setting->key }}"
                            name="{{ $setting->key }}"
                            rows="4"
                        >{{ old($setting->key, $setting->value) }}</textarea>

                    @else

                    <input type="hidden" name="dynamic_whatsapp_message" id="final_whatsapp_message">

                        @php
                            $autoMessage = getSetting('dynamic_whatsapp_message') ?? '';
                        @endphp

                        <div class="alert alert-light border">
                            <pre class="mb-0">{{ is_array($autoMessage) ? json_encode($autoMessage, JSON_PRETTY_PRINT) : $autoMessage }}</pre>
                        </div>

                        <div class="row mt-3">
                            <div class="col-md-4 mb-2">
                                <label class="" for="wa_description">Description <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="wa_description" name="wa_description" placeholder="Description" required>
                            </div>

                            <div class="col-md-4 mb-2">
                                <label class="" for="wa_number">Phone / Company Number <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="wa_number" name="wa_number" maxlength="10"  oninput="this.value=this.value.replace(/[^0-9]/g,'')" placeholder="Customer Number" required>
                            </div>

                            <div class="col-md-4 mb-2">
                                <label class="" for="wa_company_name">Company Name <span class="text-danger">*</span> </label>
                                <input type="text" class="form-control" id="wa_company_name" name="wa_company_name" placeholder="Company Name" required>
                            </div>
                        </div>

                        <div class="mt-3 text-center">
                            <button type="button" class="btn btn-success" id="saveWhatsappTemplate">
                                Save Template
                            </button>
                        </div>

                    @endif
                @endif

              




            </div>
            @endforeach
        </div>


         @if ($setting->key !== 'allowed_ips') 
        <div class="col-md-6">
            <button type="submit" class="btn btn-primary">@lang('quickadmin.qa_submit')</button>
        </div>
        @endif


    </div>
</form>

@if ($setting->type === 'json') 

          @can('restrict_ip_address')
                
                    <form id="ipAddressForm">
                        @csrf

                        <div class="card shadow-sm">
                            {{-- <div class="card-header">
                                <h5 class="mb-0">IP Address</h5>
                            </div> --}}

                            <div class="card-body">

                                <label class="mb-2 font-weight-bold">Set IP Address</label>

                                <div id="ip-wrapper">
                                    @php
                                        $ips = json_decode(getSetting('allowed_ips'), true) ?? [''];
                                    @endphp

                                    @foreach($ips as $ip)
                                    <div class="form-group position-relative cloned-group mb-2">
                                        <input type="text"
                                            name="ip_address[]"
                                            class="form-control"
                                            value="{{ $ip }}"
                                            placeholder="192.168.0.1"
                                            style="padding-right: 40px;">

                                        <button type="button" class="remove-btn"
                                            style="position:absolute; top:0; right:8px; border:none; background:none; padding:10px;">
                                            ❌
                                        </button>
                                    </div>
                                    @endforeach
                                </div>

                                <!-- Add More -->
                                <button type="button" class="btn btn-sm btn-success ip_add_btn mt-2">
                                    + Add More
                                </button>

                            </div>

                            <div class="card-footer text-end">
                                <button type="submit" class="btn btn-primary submitBtn">
                                    Update
                                </button>
                            </div>
                        </div>
                    </form> 

           @endcan         

@endif 
