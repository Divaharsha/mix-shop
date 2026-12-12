<?php

/*
| Tamil validation messages for the rules used in this app. Any rule not listed
| falls back to English automatically (APP_FALLBACK_LOCALE=en).
*/
return [
    'array' => ':attribute ஒரு பட்டியலாக இருக்க வேண்டும்.',
    'between' => [
        'numeric' => ':attribute :min முதல் :max வரை இருக்க வேண்டும்.',
    ],
    'boolean' => ':attribute சரி அல்லது தவறு என இருக்க வேண்டும்.',
    'confirmed' => ':attribute உறுதிப்படுத்தல் பொருந்தவில்லை.',
    'current_password' => 'தற்போதைய கடவுச்சொல் தவறானது.',
    'different' => ':attribute மற்றும் :other வேறுபட்டதாக இருக்க வேண்டும்.',
    'distinct' => ':attribute மீண்டும் வந்துள்ளது.',
    'email' => 'சரியான மின்னஞ்சல் முகவரியை உள்ளிடவும்.',
    'exists' => 'தேர்ந்தெடுக்கப்பட்ட :attribute செல்லாது.',
    'gte' => [
        'numeric' => ':attribute :value அல்லது அதற்கு மேல் இருக்க வேண்டும்.',
    ],
    'image' => ':attribute ஒரு படமாக இருக்க வேண்டும்.',
    'in' => 'தேர்ந்தெடுக்கப்பட்ட :attribute செல்லாது.',
    'integer' => ':attribute முழு எண்ணாக இருக்க வேண்டும்.',
    'max' => [
        'array' => ':attribute இல் :max க்கு மேல் இருக்கக்கூடாது.',
        'file' => ':attribute :max KB க்கு மேல் இருக்கக்கூடாது.',
        'numeric' => ':attribute :max க்கு மேல் இருக்கக்கூடாது.',
        'string' => ':attribute :max எழுத்துகளுக்கு மேல் இருக்கக்கூடாது.',
    ],
    'mimes' => ':attribute :values வகை கோப்பாக இருக்க வேண்டும்.',
    'min' => [
        'array' => ':attribute இல் குறைந்தது :min இருக்க வேண்டும்.',
        'numeric' => ':attribute குறைந்தது :min இருக்க வேண்டும்.',
        'string' => ':attribute குறைந்தது :min எழுத்துகள் இருக்க வேண்டும்.',
    ],
    'numeric' => ':attribute ஒரு எண்ணாக இருக்க வேண்டும்.',
    'password' => [
        'letters' => ':attribute இல் குறைந்தது ஒரு எழுத்து இருக்க வேண்டும்.',
        'numbers' => ':attribute இல் குறைந்தது ஒரு எண் இருக்க வேண்டும்.',
    ],
    'regex' => ':attribute வடிவம் தவறானது.',
    'required' => ':attribute அவசியம்.',
    'string' => ':attribute உரையாக இருக்க வேண்டும்.',
    'unique' => 'இந்த :attribute ஏற்கனவே பயன்படுத்தப்பட்டுள்ளது.',

    'custom' => [
        'phone' => ['regex' => 'சரியான 10 இலக்க மொபைல் எண்ணை உள்ளிடவும்.'],
        'pincode' => ['regex' => 'சரியான 6 இலக்க அஞ்சல் குறியீட்டை உள்ளிடவும்.'],
    ],

    'attributes' => [
        'name' => 'பெயர்',
        'email' => 'மின்னஞ்சல்',
        'phone' => 'மொபைல் எண்',
        'password' => 'கடவுச்சொல்',
        'current_password' => 'தற்போதைய கடவுச்சொல்',
        'login' => 'மின்னஞ்சல் / மொபைல்',
        'line1' => 'முகவரி வரி 1',
        'line2' => 'முகவரி வரி 2',
        'landmark' => 'அடையாளக் குறி',
        'city' => 'நகரம்',
        'district' => 'மாவட்டம்',
        'state' => 'மாநிலம்',
        'pincode' => 'அஞ்சல் குறியீடு',
        'address_id' => 'முகவரி',
        'payment_method' => 'கட்டண முறை',
        'notes' => 'குறிப்புகள்',
        'rating' => 'மதிப்பீடு',
        'title' => 'தலைப்பு',
        'comment' => 'கருத்து',
        'quantity' => 'அளவு',
        'reason' => 'காரணம்',
    ],
];
