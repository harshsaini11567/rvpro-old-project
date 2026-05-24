@inject('request', 'Illuminate\Http\Request')
@extends('layouts.app')
@section('title')@lang('quickadmin.qa_dashboard')@endsection
@section('customCss')
<meta name="csrf-token" content="{{ csrf_token() }}">
@endsection

@section('main-content')
<style>
    .secure-data.blur {
        filter: blur(6px);    
        cursor: not-allowed;
        -webkit-user-select: none; /* Safari */
        -ms-user-select: none; /* IE 10 and IE 11 */
        user-select: none; /* Standard syntax */
    }
    .switch-box{
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .secret-pssd-box{
        cursor: pointer;
    }
    .hidden{
        display: none;
    }

    .switch {
        position: relative;
        display: inline-block;
        width: 50px;
        height: 24px;
    }
    .switch input {
        display: none;
    }
    .slider {
        position: absolute;
        cursor: pointer;
        background-color: #ccc;
        border-radius: 24px;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        transition: .4s;
    }
    .slider:before {
        position: absolute;
        content: "";
        height: 18px;
        width: 18px;
        left: 3px;
        bottom: 3px;
        background-color: white;
        border-radius: 50%;
        transition: .4s;
    }
    input:checked+.slider {
        background-color: #28a745;
    }
    input:checked+.slider:before {
        transform: translateX(26px);
    }
    .diffrent-cards .secret-pssd-box .card{
        min-height: calc(100% - 15px);
        background-color: #fff !important;
    }
</style>

<section class="section roles" style="z-index: unset">

    <div class="section-body dashboard-card">
        @can('dashboard_widget_access')
        <div class="row">

            <div class="col-lg-12 col-md-12 col-sm-12">

                <div class="row diffrent-cards">

                    <!-- ROW 1 -->
                    <div class="col-lg-3 col-md-6">
                        <div class="card card-info">
                            <div class="card-header">
                                <h4 class="secure-data">Today Sale</h4>
                            </div>
                            <div class="card-body">
                                <h4 class="secure-data" id="todaySaleAmount">N/A</h4>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <div class="card card-info">
                            <div class="card-header">
                                <h4 class="secure-data">Yesterday Sale</h4>
                            </div>
                            <div class="card-body">
                                <h4 class="secure-data" id="yesterdaySaleAmount">N/A</h4>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <div class="card card-info">
                            <div class="card-header">
                                <h4 class="secure-data">15 Days</h4>
                            </div>
                            <div class="card-body">
                                <h4 class="secure-data" id="last15DaysSaleAmount">N/A</h4>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <div class="card card-info">
                            <div class="card-header">
                                <h4 class="secure-data">This Month</h4>
                            </div>
                            <div class="card-body">
                                <h4 class="secure-data" id="currentMonthSaleAmount">N/A</h4>
                            </div>
                        </div>
                    </div>

                    <!-- ROW 2 -->
                    <div class="col-lg-3 col-md-6">
                        <div class="card card-info">
                            <div class="card-header">
                                <h4 class="secure-data">Last Month</h4>
                            </div>
                            <div class="card-body">
                                <h4 class="secure-data" id="lastMonthSaleAmount">N/A</h4>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <div class="card card-info">
                            <div class="card-header">
                                <h4 class="secure-data">Last 6 Month</h4>
                            </div>
                            <div class="card-body">
                                <h4 class="secure-data" id="last6MonthsSaleAmount">N/A</h4>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <div class="card card-info">
                            <div class="card-header">
                                <h4 class="secure-data">This Year</h4>
                            </div>
                            <div class="card-body">
                                <h4 class="secure-data" id="thisYearSaleAmount">N/A</h4>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <div class="card card-info">
                            <div class="card-header">
                                <h4 class="secure-data">Last Year</h4>
                            </div>
                            <div class="card-body">
                                <h4 class="secure-data" id="lastYearSaleAmount">N/A</h4>
                            </div>
                        </div>
                    </div>

                    <!-- ROW 3 -->
                    <div class="col-lg-3 col-md-6">
                        <div class="card card-info">
                            <div class="card-header">
                                <h4 class="secure-data">Today Order</h4>
                            </div>
                            <div class="card-body">
                                <h4 class="secure-data" id="todayTotalOrder">N/A</h4>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <div class="card card-info">
                            <div class="card-header">
                                <h4 class="secure-data">Yesterday Order</h4>
                            </div>
                            <div class="card-body">
                                <h4 class="secure-data" id="yesterdayTotalOrder">N/A</h4>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <div class="card card-info">
                            <div class="card-header">
                                <h4 class="secure-data">This Year Order</h4>
                            </div>
                            <div class="card-body">
                                <h4 class="secure-data" id="thisYearTotalOrder">N/A</h4>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <div class="card card-info">
                            <div class="card-header">
                                <h4 class="secure-data">Last Year Order</h4>
                            </div>
                            <div class="card-body">
                                <h4 class="secure-data" id="lastYearTotalOrder">N/A</h4>
                            </div>
                        </div>
                    </div>

                    <!-- ROW 4 -->
                    <div class="col-lg-3 col-md-6">
                        <div class="card card-info">
                            <div class="card-header">
                                <h4 class="secure-data">All Item</h4>
                            </div>
                            <div class="card-body">
                                <h4 class="secure-data" id="totalProductInStock">N/A</h4>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <div class="card card-info">
                            <div class="card-header">
                                <h4 class="secure-data">All Category</h4>
                            </div>
                            <div class="card-body">
                                <h4 class="secure-data" id="totalCategory">N/A</h4>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <div class="card card-info">
                            <div class="card-header">
                                <h4 class="secure-data">All Party</h4>
                            </div>
                            <div class="card-body">
                                <h4 class="secure-data" id="totalCustomer">N/A</h4>
                            </div>
                        </div>
                    </div>

                    
                        <div class="switch-box col-lg-3 col-md-6">
                            <label class="switch">
                                <input type="checkbox" id="toggleVisibility"
                                    {{ session('dashboard_persist') ? 'checked' : '' }}>
                                <span class="slider round"></span>
                            </label>
                            <span class="ml-2">Keep Data Visible</span>
                        </div>
                    
                        <div class="secret-pssd-box col-lg-3 col-md-6 ">
                            <div class="card card-info">
                                <div class="card-header" style="border:0;">
                                    <h4 class=""></h4>
                                </div>
                                <div class="card-body">
                                    <h4 class="" id=""></h4>
                                </div>
                            </div>
                        </div>
                    

                </div>
            </div>

            {{-- <div class="col-lg-6 col-12 col-md-12">
                <div class="card overflow-hidden h-100 border-0 ordertble-block">
                  <div class="card-header">
                    <div class="row">
                        <div class="col-12">
                            <h5 class="mt-1 mb-1">@lang('quickadmin.dashboard.order')</h5>
                        </div>
                        <!-- <div class="col-6">
                            <div class="form-group mb-1">
                                <select id="timeFrameOrderSelectTable" class="form-select">
                                    <option value="today">@lang('quickadmin.dashboard.today')</option>
                                    <option value="7days">@lang('quickadmin.dashboard.7days')</option>
                                    <option value="30days">@lang('quickadmin.dashboard.30days')</option>
                                </select>
                            </div>
                        </div> -->
                    </div>
                  </div>
                  <div class="card-body" style="max-height: 430px;  overflow-y: auto;">
                    <div class="table-responsive">
                      <table class="table" id="order-table-body">
                        <thead>
                        <tr>
                          <th class="py-0">@lang('quickadmin.dashboard.customer')</th>
                          <th class="py-0">@lang('quickadmin.dashboard.amount')</th>
                        </tr>
                        </thead>
                        <tbody>

                        </tbody>
                      </table>
                    </div>
                  </div>
                </div>
            </div> --}}

            <div class="col-lg-12 col-sm-12">
                <div class="card mt-5">
                    <div class="card-body card-type-3">
                        <div class="row">
                            <div class="col-12 col-lg-6">
                                <h5 class="mt-1 mb-1">@lang('quickadmin.reports.total_order_amount')</h5>
                            </div>
                            <div class="col-12 col-lg-6">
                                <div class="form-group mb-1 text-right">
                                    <select id="timeFrameOrderChartSelect" class="form-select">
                                        <option value="yearly" {{ $timeFrame === 'yearly' ? 'selected' : '' }}>@lang('quickadmin.reports.yearly')</option>
                                        <option value="monthly" {{ $timeFrame === 'monthly' ? 'selected' : '' }}>@lang('quickadmin.reports.monthly')</option>
                                        <option value="daily" {{ $timeFrame === 'daily' ? 'selected' : '' }}>@lang('quickadmin.reports.daily')</option>
                                        <option value="this_month">This Month</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="card-chart mb-2 ml-4 mr-4">
                        <canvas id="orderChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
        @endcan

    </div>
    <div class="popup_render_div"></div>
</section>
@endsection


@section('customJS')
<script src="{{ asset('admintheme/assets/bundles/jquery-ui/jquery-ui.min.js') }}"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>

$(document).ready(function() {
    
        let selectedBars = [];

        let dashboardUnlockedState = {{ session('dashboard_unlocked') ? 'true' : 'false' }};
        handleDashboardUI();

        var orderData = @json($data);
        let clickTimer = null;
        let activeIndex = null;

        var ctx = document.getElementById('orderChart').getContext('2d');
        var orderChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: orderData.labels,
                datasets: [{
                    label: "@lang('quickadmin.reports.total_order_amount')",
                    data: orderData.values,
                    backgroundColor: orderData.values.map(() => 'rgba(255, 99, 132, 0.2)'),
                    borderColor: orderData.values.map(() => 'rgba(255, 99, 132, 1)'),
                    borderWidth: 1
                }]
            },
            options: {
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value, index, values) {
                                return '₹' + value; // Add the rupee symbol
                            },
                            //stepSize: 2000, // Adjust the step size as needed
                        },
                    }
                },
                plugins: {
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return "@lang('quickadmin.reports.total_order_amount') : ₹" + context.parsed.y; // Display rupee symbol in tooltip
                            }
                        }
                    }
                },
                onClick: function(evt, elements) {

                    if (elements.length === 0) return;

                    let index = elements[0].index;

                    // DOUBLE CLICK
                    if (clickTimer) {
                        clearTimeout(clickTimer);
                        clickTimer = null;

                        // Reset all colors
                        selectedBars = []; 

                        let dataset = orderChart.data.datasets[0];

                        dataset.backgroundColor = dataset.data.map(() => 'rgba(255, 99, 132, 0.2)');
                        dataset.borderColor = dataset.data.map(() => 'rgba(255, 99, 132, 1)');

                        orderChart.update();

                        let label = orderChart.data.labels[index];
                        let type = $('#timeFrameOrderChartSelect').val();

                        if (type === 'yearly') {
                            updateChart('monthly', label);
                        } else if (type === 'monthly') {
                            updateChart('daily', label);
                        }

                        return;
                    }

                    // SINGLE CLICK
                    clickTimer = setTimeout(() => {

                        let defaultBg = 'rgba(255, 99, 132, 0.2)';
                        let activeBg = '#90EE90'; //green

                        let defaultBorder = 'rgba(255, 99, 132, 1)';
                        let activeBorder = 'green'; //green

                        let dataset = orderChart.data.datasets[0];

                        //  TOGGLE logic
                        if (selectedBars.includes(index)) {
                            // remove if already selected
                            selectedBars = selectedBars.filter(i => i !== index);
                        } else {
                            // add if not selected
                            selectedBars.push(index);
                        }

                        //  rebuild colors based on selectedBars
                        dataset.backgroundColor = dataset.data.map((_, i) =>
                            selectedBars.includes(i) ? activeBg : defaultBg
                        );

                        dataset.borderColor = dataset.data.map((_, i) =>
                            selectedBars.includes(i) ? activeBorder : defaultBorder
                        );

                        orderChart.update();

                        clickTimer = null;

                    }, 250);



                }
                

            }
        });

        function updateChart(timeFrame, filter = null) {
            $.ajax({
                type: 'GET',
                url: "{{ route('fetchReportData') }}",
                data: {
                    timeFrame: timeFrame,
                    filter: filter
                },
                success: function(response) {
                    selectedBars = [];
                    let newData = response.data;

                    activeIndex = null; //  reset selection

                    orderChart.data.labels = newData.labels;
                    orderChart.data.datasets[0].data = newData.values;

                    // Reset colors completely
                    activeIndex = null;

                    orderChart.data.datasets[0].backgroundColor =
                        newData.values.map(() => 'rgba(255, 99, 132, 0.2)');

                    orderChart.data.datasets[0].borderColor =
                        newData.values.map(() => 'rgba(255, 99, 132, 1)');

                    orderChart.update();

                    $('#timeFrameOrderChartSelect').val(response.timeFrame);
                }
            });
        }

        // Initialize the chart with the default data (monthly)
        updateChart('daily');

        // Handle the time frame select change for the chart
        $('#timeFrameOrderChartSelect').on('change', function(e) {
            e.preventDefault();
            var selectedTimeFrame = this.value;
            updateChart(selectedTimeFrame);
        });

        // Function to update the table data
        function updateTableData(timeFrame) {
            var data = {
                timeFrame: timeFrame
            };
            $.ajax({
                type: 'GET',
                url: "{{ route('fetchReportData') }}",
                data: data,
                // success: function(response) {
                //     var newData = response.data;
                //     // Update the table content
                //     var tableBody = $('#order-table-body tbody');
                //     tableBody.empty();
                //     newData.forEach(function(order) {
                //         var row = '<tr><td><div class="media-body"><div class="media-tab-title">' + order.customer.full_name + '</div>' +
                //             '<div class="text-job text-muted">#' + order.invoice_number + '</div></div></td><td class="">' + order.grand_total + '</td></tr>';
                //         tableBody.append(row);
                //     });
                // },
                success: function(response) {
                        var newData = response.data;

                        var tableBody = $('#order-table-body tbody');
                        tableBody.empty();

                        //  CHECK if array before using forEach
                        if (Array.isArray(newData)) {
                            newData.forEach(function(order) {
                                var row = '<tr><td><div class="media-body"><div class="media-tab-title">' 
                                    + order.customer.full_name + '</div>' +
                                    '<div class="text-job text-muted">#' + order.invoice_number + '</div></div></td>' +
                                    '<td>' + order.grand_total + '</td></tr>';

                                tableBody.append(row);
                            });
                        } else {
                            //  Optional: handle chart-type data
                            tableBody.append('<tr><td colspan="2">No table data available</td></tr>');
                        }
                    },
                    error: function(error) {
                                console.error(error);
                            }
                        });
                    }

        // Handle the time frame select change for the table
        // $('#timeFrameOrderSelectTable').on('change', function(e) {
        //     e.preventDefault();
        //     var selectedTimeFrame = this.value;
        //     updateTableData(selectedTimeFrame);
        // });

        $('#timeFrameOrderSelectTable').on('change', function(e) {
            e.preventDefault();
            var selectedTimeFrame = this.value;

            // Only call table API for valid types
            if (['today','7days','30days'].includes(selectedTimeFrame)) {
                updateTableData(selectedTimeFrame);
            } else {
                $('#order-table-body tbody').html('<tr><td colspan="2">No table data</td></tr>');
            }
        });

        // Load the default data when the page loads
        updateTableData('today');


    ///////////////////////////////////////////////////////////////
    
    $('#toggleVisibility').on('change', function() {

        let status = this.checked ? 1 : 0;

        if (status === 1) {

            let isUnlocked = $('.secure-data').first().hasClass('blur') ? false : true;

            if (!isUnlocked) {

                Swal.fire({
                    title: 'Enter Password',
                    input: 'password',
                    autocomplete: 'new-password',
                    inputPlaceholder: 'Enter password',
                    showCancelButton: true,
                    confirmButtonText: 'Unlock',
                }).then((result) => {

                    if (result.isConfirmed) {

                        $.post("{{ route('dashboard.verify.password') }}", {
                            _token: "{{ csrf_token() }}",
                            password: result.value
                        }, function() {

                            dashboardUnlockedState = true;  
                            handleDashboardUI();           

                            $.post("{{ route('dashboard.toggle.visibility') }}", {
                                _token: "{{ csrf_token() }}",
                                status: 1
                            });

                            iziToast.success({
                                title: 'Success',
                                message: 'Data Unlocked!',
                                position: 'topRight'
                            });

                        }).fail(function() {
                            iziToast.error({
                                title: 'Error',
                                message: 'Wrong Password',
                                position: 'topRight'
                            });
                            
                            $('#toggleVisibility').prop('checked', false);
                        });

                    } else {
                        $('#toggleVisibility').prop('checked', false);
                    }
                });

            } else {

                $.post("{{ route('dashboard.toggle.visibility') }}", {
                    _token: "{{ csrf_token() }}",
                    status: 1
                });

            }

        } else {
            $.post("{{ route('dashboard.toggle.visibility') }}", {
                _token: "{{ csrf_token() }}",
                status: 0
            }, function() {

                dashboardUnlockedState = false;  
                handleDashboardUI();                

                iziToast.info({
                    title: 'info',
                    message: 'Data Hidden',
                    position: 'topRight'
                });

            });
        }

    });

    $(document).on('click', '.secret-pssd-box', function() {
        Swal.fire({
            title: 'Enter Password',
            input: 'password',
            inputPlaceholder: 'Enter password',
            showCancelButton: true,
            confirmButtonText: 'Unlock',
        }).then((result) => {

            if (result.isConfirmed) {

                $.post("{{ route('dashboard.verify.password') }}", {
                    _token: "{{ csrf_token() }}",
                    password: result.value
                }, function() {

                    dashboardUnlockedState = true;
                    handleDashboardUI();

                    iziToast.success({
                        title: 'Success',
                        message: 'Data Unlocked!',
                        position: 'topRight'
                    });

                }).fail(function() {
                    iziToast.error({
                        title: 'Error',
                        message: 'Wrong Password',
                        position: 'topRight'
                    });
                });

            }
        });
    });

    function handleDashboardUI() {

        if (dashboardUnlockedState) {
            $(".secret-pssd-box").hide();
            $(".switch-box").show();

            $('#toggleVisibility').prop('checked', true);

            loadDashboardData();

        } else {
            $(".switch-box").hide();
            $(".secret-pssd-box").show();

            $('#toggleVisibility').prop('checked', false);

            $('.card-body .secure-data').addClass('blur').text('••••');
            $('.card-header .secure-data').addClass('blur');
        }
    }

    function loadDashboardData() {
        $('.card-body .secure-data').text('N/A');

        $.get("{{ route('dashboard.data') }}", function(res) {
            if (res.success) {
                let d = res.data;

                $('#todaySaleAmount').text(d.todaySaleAmount);
                $('#last7DaysSaleAmount').text(d.last7DaysSaleAmount);
                $('#currentMonthSaleAmount').text(d.currentMonthSaleAmount);
                $('#allSaleAmount').text(d.allSaleAmount);

                $('#todayTotalOrder').text(d.todayTotalOrder);
                $('#totalProductInStock').text(d.totalProductInStock);
                $('#totalCategory').text(d.totalCategory);
                $('#totalCustomer').text(d.totalCustomer);

                $('#yesterdaySaleAmount').text(d.yesterdaySaleAmount);
                $('#last15DaysSaleAmount').text(d.last15DaysSaleAmount);
                $('#lastMonthSaleAmount').text(d.lastMonthSaleAmount);
                $('#last6MonthsSaleAmount').text(d.last6MonthsSaleAmount);
                $('#thisYearSaleAmount').text(d.thisYearSaleAmount);
                $('#lastYearSaleAmount').text(d.lastYearSaleAmount);

                $('#yesterdayTotalOrder').text(d.yesterdayTotalOrder);
                $('#thisYearTotalOrder').text(d.thisYearTotalOrder);
                $('#lastYearTotalOrder').text(d.lastYearTotalOrder);

                $('.secure-data').removeClass('blur');
            }
        });
    }
        
});
</script>

@endsection