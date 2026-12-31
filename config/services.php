<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'razorpay' => [
        'key_id'     => env('RAZORPAY_KEY_ID'),
        'key_secret' => env('RAZORPAY_KEY_SECRET'),
    ],

    // SmartPing (VISPL) SMS gateway for OTPs. SMS_PROVIDER=log only writes the OTP to the log (local dev).
    'sms' => [
        'provider' => env('SMS_PROVIDER', 'log'),
    ],
    'smartping' => [
        'base_url'         => env('SMARTPING_BASE_URL'),
        'username'         => env('SMARTPING_USERNAME'),
        'password'         => env('SMARTPING_PASSWORD'),
        'sender'           => env('SMARTPING_SENDER', 'RBATES'),
        'otp_template_id'  => env('SMARTPING_OTP_TEMPLATE_ID'),
        // Must match the DLT-approved template exactly; {otp} is replaced by the code.
        'otp_text'         => env('SMARTPING_OTP_TEXT', 'Dear Customer, Your Login/Sign Up OTP is {otp} Please do not share it with anyone http://rebatesoft.co.in/ Rebatesoft Services'),
    ],

    'payment' => [
        'upi_id'       => env('PAYMENT_UPI_ID', 'your-upi@bank'),
        'account_name' => env('PAYMENT_ACCOUNT_NAME', 'Stable Solar Energy'),
        'account_no'   => env('PAYMENT_ACCOUNT_NO', ''),
        'ifsc'         => env('PAYMENT_IFSC', ''),
        'bank_name'    => env('PAYMENT_BANK_NAME', ''),
    ],

    'google' => [
        'client_id'     => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect'      => env('GOOGLE_REDIRECT_URI', '/auth/google/callback'),
    ],

];
