<?php

/*
| Friendlier messages for the app-specific formats. Everything else falls back
| to Laravel's built-in English messages.
*/
$base = require base_path('vendor/laravel/framework/src/Illuminate/Translation/lang/en/validation.php');

return array_replace_recursive($base, [
    'custom' => [
        'phone' => ['regex' => 'Enter a valid 10-digit Indian mobile number.'],
        'pincode' => ['regex' => 'Enter a valid 6-digit PIN code.'],
    ],
    'attributes' => [
        'login' => 'email / mobile',
        'line1' => 'address line 1',
        'line2' => 'address line 2',
        'address_id' => 'delivery address',
        'pincode' => 'PIN code',
        'phone' => 'mobile number',
    ],
]);
