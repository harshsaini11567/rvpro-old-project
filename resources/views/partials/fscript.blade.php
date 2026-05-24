<!-- General JS Scripts -->
<script src="{{ asset('admintheme/assets/js/app.min.js') }}"></script>
<!-- Template JS File -->
<script src="{{ asset('admintheme/assets/bundles/prism/prism.js') }}"></script>
<script src="{{ asset('admintheme/assets/js/scripts.js') }}"></script>
<script src="{{ asset('admintheme/assets/bundles/jquery-ui/jquery-ui.min.js') }}"></script>
<script src="{{ asset('admintheme/assets/bundles/izitoast/js/iziToast.min.js') }}"></script>
<script src="{{ asset('admintheme/assets/js/page/toastr.js') }}"></script>
<script src="{{ asset('admintheme/assets/bundles/sweetalert/sweetalert.min.js') }}"></script>
<script src="{{ asset('admintheme/assets/js/page/sweetalert.js') }}"></script>
<script src="{{ asset('admintheme/assets/bundles/select2/dist/js/select2.full.min.js') }}"></script>
<script src="{{ asset('admintheme/assets/js/jquery.printPage.js') }}"></script>
@include('partials.check-network-script')

<script>

    function showToaster(title,alertType, message) {
        var position = 'topRight'; // You can change the default position here
        var toastSettings = {
            title: title,
            message: message,
            position: position,
        };

        switch (alertType) {
            case 'info':
                iziToast.info(toastSettings);
                break;
            case 'success':
                iziToast.success(toastSettings);
                break;
            case 'warning':
                iziToast.warning(toastSettings);
                break;
            case 'error':
                iziToast.error(toastSettings);
                break;
        }
    }

    $(document).ready(function(){
        // $('select').select2({
        //     selectOnClose: true
        // });
        @if(Session::has('message'))
            var alertType = "{{ Session::get('alert-type') }}";
            var message = "{{ Session::get('message') }}";
            var title = "{{ Session::get('title') }}";
            showToaster(title, alertType, message);
        @endif

	});

    $(document).on('focus', '.select2-selection.select2-selection--single', function (e) {
        $(this).closest(".select2-container").siblings('select:enabled').select2('open');
    });

    $(document).on('click','.paginate_button', function (e) {
        e.preventDefault();
        $(".loader").show();
        setTimeout(function() {
            $(".loader").hide();
        }, 1000);
    });

    function showLoader(){
        $('#pagesubmitloader').css('display','flex');
    }

    function hideLoader(){
        $('#pagesubmitloader').css('display','none');
    }


    $(document).on('click', '.addRecordBtnCustomer', function (e) {
        console.log('click');
        e.preventDefault();

        var hrefUrl = $(this).attr('data-href');

        $.ajax({
            type: 'GET',
            url: hrefUrl,
            dataType: 'json',
            success: function (response) {

                if (response.success) {
                    $('.popup_render_div').html(response.htmlView);
                    $('.popup_render_div #centerModal').modal('show');

                    $(".js-example-basic-single").select2({
                        dropdownParent: $('.popup_render_div #centerModal')
                    }).on('select2:open', function () {

                        let a = $(this).data('select2');

                        if (!$('.select2-link').length) {
                            a.$results.parents('.select2-results')
                                .append('<div class="select2-link2"><button class="btns get-city close-select2"><i class="fa fa-plus-circle"></i> Add New</button></div>');
                        }
                    });
                }
            }
        });
    });

  
    $(document).on('click','.addRecordBtnItem', function(){
       // $('#preloader').css('display', 'flex');
        var hrefUrl = $(this).attr('data-href');
        $.ajax({
            type: 'get',
            url: hrefUrl,
            dataType: 'json',
            success: function (response) {
                //$('#preloader').css('display', 'none');
                if(response.success) {
                    $('.popup_render_div').html(response.htmlView);
                    $('.popup_render_div #centerModal').modal('show');
                    $(".js-example-basic-single").select2({
                        dropdownParent: $('.popup_render_div #centerModal') // Set the dropdown parent to the modal
                    }).on('select2:open', function () {
                        let a = $(this).data('select2');
                        if (!$('.select2-link').length) {
                            a.$results.parents('.select2-results')
                            .append('<div class="select2-link2"><button class="btns get-category close-select2" data-toggle="modal" data-target="#centerModal"><i class="fa fa-plus-circle"></i> Add New</button></div>');
                        }
                    });

                }
            }
        });
    });


    let currentUrl = window.location.pathname;

    if (currentUrl !== '/customers' && currentUrl !== '/orders') {

        $(document).off('submit.addForm', '#AddForm');

        $(document).on('submit.addForm', '#AddForm', function (e) {

        console.log("global Submit");

            e.preventDefault();
            e.stopImmediatePropagation();

            let form = $(this);

            if (form.data('processing')) return;
            form.data('processing', true);

            $.ajax({
                url: form.attr('action'),
                type: 'POST',
                data: form.serialize(),
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },

                success: function (response) {

                    $('#centerModal').modal('hide');

                    showToaster(
                        response.title || 'Success',
                        response['alert-type'] || 'success',
                        response.message || 'Saved successfully'
                    );

                    form.data('processing', false);

                    if (typeof DataaTable !== 'undefined') {
                        DataaTable.ajax.reload(null, false);
                    }
                },

                error: function () {
                    form.data('processing', false);
                }
            });
        });
    }

</script>
