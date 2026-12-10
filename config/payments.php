<?php
return [
    'deposit_percent' => env('DEPOSIT_PERCENT', 60),
    'gateways' => [
        'paystack' => ['secret' => env('PAYSTACK_SECRET_KEY'), 'base' => 'https://api.paystack.co'],
        'flutterwave' => ['secret' => env('FLUTTERWAVE_SECRET_KEY'), 'hash' => env('FLUTTERWAVE_SECRET_HASH'), 'base' => 'https://api.flutterwave.com/v3'],
        'monnify' => ['api_key' => env('MONNIFY_API_KEY'), 'secret' => env('MONNIFY_SECRET_KEY'), 'contract' => env('MONNIFY_CONTRACT_CODE'), 'base' => env('MONNIFY_BASE_URL', 'https://sandbox.monnify.com')],
    ],
];
