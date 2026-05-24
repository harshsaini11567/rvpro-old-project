<?php
return [
     'default_country_code' => env('DEFAULT_COUNTRY_CODE', '+91'),

     'date_format' => [
        'date' => 'd M Y',
        'time' => 'h:i A',
        'date_time' => 'd M Y, h:i A'
    ],

    'roles' => [
        'super_admin' => 1,
        // 'administrator' => 2,
        // 'staff' => 3,
        // 'accountant' => 4,
    ],
];