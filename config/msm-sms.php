<?php

return [
    /*
    |--------------------------------------------------------------------------
    | MSM SMS API Credentials
    |--------------------------------------------------------------------------
    */
    'username'    => env('MSM_SMS_USERNAME', ''),
    'api_key'     => env('MSM_SMS_API_KEY', ''),
    'sender_name' => env('MSM_SMS_SENDER_NAME', ''),

    /*
    |--------------------------------------------------------------------------
    | API Base URLs
    |--------------------------------------------------------------------------
    */
    'http_url'    => 'http://api.msm.az/sendsms',
    'xml_url'     => 'https://api.msm.az/sendsms',
    'status_url'  => 'https://api.msm.az/query/single',
    'task_url'    => 'https://api.msm.az/query/task',
    'balance_url' => 'https://api.msm.az/query/balance',

    /*
    |--------------------------------------------------------------------------
    | Default API Driver: 'http' or 'xml'
    |--------------------------------------------------------------------------
    */
    'driver' => env('MSM_SMS_DRIVER', 'http'),
];
