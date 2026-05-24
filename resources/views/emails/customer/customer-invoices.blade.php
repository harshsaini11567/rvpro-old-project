@extends('emails.layouts.mail')

@section('styles')
<style>
    body {
        font-family: Arial, sans-serif;
        font-size: 14px;
        color: #333;
    }

    .container {
        padding: 20px;
    }

    .title {
        font-size: 18px;
        font-weight: bold;
        margin-bottom: 10px;
    }

    .content {
        margin-top: 10px;
        line-height: 1.6;
    }
</style>
@endsection

@section('email-content')

<div class="container">

    <div class="title">Customer Invoice Report</div>

    <div class="content">
        <p>Dear {{ $customer->name ?? 'Customer' }},</p>

        <p>
            Your invoice report has been generated successfully.
        </p>

        <p>
            📎 Please check the attached PDF file for complete details of your invoices.
        </p>

        <p>
            If you have any questions, feel free to contact us.
        </p>

        <br>

        <p>Thank you,<br>
        {{ config('app.name') }}</p>
    </div>

</div>

@endsection