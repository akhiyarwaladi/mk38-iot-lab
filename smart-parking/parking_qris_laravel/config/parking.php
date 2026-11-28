<?php

return [
    'price' => 1000,
    'device_id' => env('PARKING_DEVICE_ID', 'parkir-kelompok-01'),
    'midtrans' => [
        // URL tetap Sandbox agar praktikum tidak mengarah ke Production.
        'base_url' => 'https://api.sandbox.midtrans.com/v2',
        'server_key' => env('MIDTRANS_SERVER_KEY', ''),
        'signature_secret' => env('MIDTRANS_SIGNATURE_SECRET', ''),
        'merchant_id' => env('MIDTRANS_MERCHANT_ID', ''),
    ],
];
