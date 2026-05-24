
@extends('layouts.app')
@section('title')@lang('quickadmin.settings.manage_settings')@endsection
@section('customCss')
<meta name="csrf-token" content="{{ csrf_token() }}" >
<link rel="stylesheet" href="{{ asset('admintheme/assets/bundles/summernote/summernote-bs4.css') }}">
@endsection

@section('main-content')
<style>
.upload-box {
    border: 2px dashed #ccc;
    border-radius: 10px;
    height: 150px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    background: #f9f9f9;
    width:200px;
}
.preview-box{
    width:200px;
}

.upload-content {
    text-align: center;
}

.plus-icon {
    font-size: 40px;
    font-weight: bold;
    color: #888;
}

.preview-box img {
    width: 200px;
    height: 150px;
    object-fit: cover;
    border-radius: 10px;
    border: 1px solid #ddd;
}
.btn-danger {
    box-shadow: 0 2px 6px #ff86a7 !important;
    background-color: #ff396f !important;
    border-color: #ff396f !important;
    color: #fff !important;
}
#preview_instagram_qr_code,#preview_whatsapp_qr_code{
    padding: 5px;
}
.image-flex {
    display: flex;
    gap: 50px;
    flex-wrap: wrap; /* important for responsiveness */
}
/* .preview-box img{
    
}  */
.image_upload_group>.form-group{text-align: center;}
.image_upload_group>.form-group .custom-switch{padding-left: 0;}
</style>

<section class="section roles" style="z-index: unset">
    <div class="section-body">
          <div class="row">
            <div class="col-12 col-sm-12 col-lg-12 ">
                <div class="card">
                  <div class="card-header">
                    <h4>@lang('quickadmin.settings.manage_settings')</h4>
                  </div>
                  <div class="card-body">
                    @if($allSettingType)
                    <!-- Step form tab menu -->
                    <ul class="nav nav-pills" id="myTab3" role="tablist">
                    @foreach ($allSettingType as $key=>$groupType)
                        @php
                            $groupName = str_replace('_',' ',$groupType)
                        @endphp
                        <li class="nav-item">
                            {{-- <a class="nav-link {{ $tab == $groupType  ? 'active' : '' }}" id="{{$groupType}}" data-toggle="tab" href="{{ route('settings', $groupType) }}" role="tab"
                            aria-controls="{{$groupType}}" aria-selected="{{ $tab == $groupType  ? true : false }}"> --}}
                            <a class="nav-link {{ $tab == $groupType  ? 'active' : '' }}" href="{{ route('settings', $groupType) }}">
                            {{ ucwords($groupName) }}</a>
                        </li>
                    @endforeach
                    </ul>
                    @endif

                    <div class="tab-content" id="myTabContent2">
                        {{-- @foreach ($allSettingType as $groupType)
                        <div class="tab-pane fade {{ $tab == $groupType ? 'show active' : '' }}" id="{{ $groupType }}" role="tabpanel" aria-labelledby="{{ $groupType }}-tab">
                            @include('admin.setting.form')
                        </div>
                        @endforeach --}}
                        @foreach ($allSettingType as $groupType)

                        @php
                            $groupSettings = \App\Models\Setting::where('group', $groupType)->where('status',1)->get();
                        @endphp

                        {{-- <div class="tab-pane fade {{ $tab == $groupType ? 'show active' : '' }}" id="{{ $groupType }}"> --}}
                        <div class="tab-pane fade {{ $tab === $groupType ? 'show active' : '' }}" id="{{ $groupType }}">

                            @include('admin.setting.form', ['settings' => $groupSettings])

                        </div>

                        @endforeach
                    </div>
                  </div>
                </div>
              </div>
          </div>
    </div>
  </section>
@endsection


@section('customJS')
<script src="{{ asset('admintheme/assets/bundles/jquery-ui/jquery-ui.min.js') }}"></script>
<script src="{{ asset('admintheme/assets/bundles/summernote/summernote-bs4.min.js') }}"></script>

<script>
$(document).ready(function(){

    // $('textarea.summernote').summernote({
    //     placeholder: 'Type somthing...',
    //     tabsize: 2,
    //     height: 200,
    //     fontNames: ['Arial', 'Helvetica', 'Times New Roman', 'Courier New','sans-serif'],
    //     toolbar: [
    //         ['style', ['style']],
    //         ['font', ['bold', 'underline', 'clear']],
    //         ['fontname', ['fontname']],
    //         // ['color', ['color']],
    //         ['para', ['ul', 'ol', 'paragraph']],
    //         ['table', ['table']],
    //         ['insert', ['link', /*'picture', 'video'*/]],
    //         ['view', [/*'fullscreen',*/ 'codeview', /*'help'*/]],
    //     ],
    // });

    $(document).on('submit','#settingform',function(e){
        e.preventDefault();
        $("#settingform button[type=submit]").prop('disabled',true);
        $(".error").remove();
        $(".is-invalid").removeClass('is-invalid');

        var formData = new FormData(this);
        var formAction = $(this).attr('action');
        $('.summernote').each(function() {
            var textareaName = $(this).attr('name');
            var summernoteContent = $(this).summernote('code');
            formData.append(textareaName, summernoteContent);
        });

        $.ajax({
            type: "POST",
            url: formAction,
            data: formData, // Choose the appropriate formData here
            processData: false,
            contentType: false,
            headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function (response) {
                    var alertType = response['alert-type'];
                    var message = response['message'];
                    var title = "{{ trans('quickadmin.settings.title') }}";
                    showToaster(title,alertType,message);
                    $('#settingform')[0].reset();
                    location.reload();
                    $("#settingform button[type=submit]").prop('disabled',false);
            },
            error: function (xhr) {
                var errors= xhr.responseJSON.errors;
                console.log(xhr.responseJSON);

                for (const elementId in errors) {
                    $("#settingform #"+elementId).addClass('is-invalid');
                    var errorHtml = '<span class="error text-danger">'+errors[elementId]+'</span>';
                    $(errorHtml).insertAfter($("#settingform #"+elementId));
                }
                $("#settingform button[type=submit]").prop('disabled',false);
            }
        });
    });

    $(document).on('click','.copy-btn',function(event){
        event.preventDefault();
        var elementVal = $(this).attr('data-elementVal');
        var targetTextareaId = $(this).attr('data-targetTextareaId');
        $('#' + targetTextareaId).summernote('insertText', elementVal);
    });
});


$(document).on('change', '.image-input', function(e){
    let key = $(this).data('key');

    if (this.files && this.files[0]) {

        let reader = new FileReader();

        reader.onload = function(e) {
            $('#preview_' + key).attr('src', e.target.result);

            // Show preview
            $('#upload_box_' + key).addClass('d-none');
            $('#preview_box_' + key).removeClass('d-none');
        }

        reader.readAsDataURL(this.files[0]);

        $('#remove_' + key).val(0);
    }
});


// Remove Image
$(document).on('click', '.remove-image', function(){
    let key = $(this).data('key');

    // Hide preview
    $('#preview_box_' + key).addClass('d-none');

    // Show upload box again
    $('#upload_box_' + key).removeClass('d-none');

    // Reset input
    $('#' + key).val('');

    // Mark for delete
    $('#remove_' + key).val(1);
});


$(document).on('change', '.setting-toggle', function () {

    let key = $(this).data('key');
    let visible = $(this).is(':checked') ? 1 : 0;

    $.ajax({
        url: "{{ route('settings.toggle.status') }}",
        type: "POST",
        data: {
            _token: "{{ csrf_token() }}",
            key: key,
            visible: visible 
        },
        success: function (res) {
            iziToast.success({
                title: 'Success',
                message: res.message,
                position: 'topRight'
            });
        },
        error: function () {
            iziToast.error({
                title: 'Error',
                message: 'Something went wrong',
                position: 'topRight'
            });
        }
    });
});



</script>

<script>
let defaultTemplate = @json($whatsappTemplate ?? '');
let whatsappDetails = @json($whatsappDetails ?? []);
</script>

<script>
$(document).ready(function () {

    $('#wa_description').val(whatsappDetails.description || '');
    $('#wa_number').val(whatsappDetails.number || '');
    $('#wa_company_name').val(whatsappDetails.company_name || '');

});
</script>

<script>
$(document).on('click', '#saveWhatsappTemplate', function () {

    // Remove old errors
    $('.error-text').remove();

    $.ajax({
        url: "{{ route('save.whatsapp.template') }}",
        type: "POST",
        data: {
            _token: "{{ csrf_token() }}",
            wa_description: $('#wa_description').val(),
            wa_number: $('#wa_number').val(),
            wa_company_name: $('#wa_company_name').val()
        },
        success: function (res) {
            iziToast.success({
                title: 'Success',
                message: res.message,
                position: 'topRight'
            });
        },
        error: function (xhr) {

            if (xhr.status === 422) {
                let errors = xhr.responseJSON.errors;

                $.each(errors, function (key, value) {
                    $('#' + key).after(
                        '<span class="text-danger error-text">' + value[0] + '</span>'
                    );
                });
            } else {
                iziToast.error({
                    title: 'Error',
                    message: 'Something went wrong',
                    position: 'topRight'
                });
            }
        }
    });

});
</script>

<script>
    // Submit Form
    $(document).on('submit', '#ipAddressForm', function(e) {
        e.preventDefault();

        $('.validation-error-block').remove();
        $(".submitBtn").attr('disabled', true);

        let formData = new FormData(this);

        $.ajax({
            type: 'POST',
            url: "{{ route('ip_address.update') }}",
            data: formData,
            processData: false,
            contentType: false,

            success: function(response) {
                if (response.success) {
                    // alert(response.message); // or iziToast
                    // location.reload();
                    iziToast.success({
                        title: 'Success',
                        message: response.message,
                        position: 'topRight'
                    });
                    setTimeout(() => {
                        location.reload();
                    }, 1000);
                    
                }
            },

            error: function(response) {

                if (response.status === 422) {
                    $.each(response.responseJSON.errors, function(key, item) {

                        if (key.startsWith("ip_address.")) {
                            let index = key.split(".")[1];

                            $("input[name='ip_address[]']").eq(index)
                                .after('<span class="text-danger validation-error-block">' + item[0] + '</span>');
                        }
                    });
                } else {
                    alert('Something went wrong');
                }
            },

            complete: function() {
                $(".submitBtn").attr('disabled', false);
            }
        });
    });


    // Add New Input
    $(document).on('click', '.ip_add_btn', function() {

        let html = `
            <div class="form-group position-relative cloned-group mb-2">
                <input type="text"
                    name="ip_address[]"
                    class="form-control"
                    placeholder="192.168.0.1"
                    style="padding-right: 40px;">

                <button type="button" class="remove-btn"
                    style="position:absolute; top:0; right:8px; border:none; background:none; padding:10px;">
                    ❌
                </button>
            </div>
        `;

        $('#ip-wrapper').append(html);
    });


    // Remove Input
    $(document).on('click', '.remove-btn', function() {
        $(this).closest('.cloned-group').remove();
    });
</script>
@endsection
