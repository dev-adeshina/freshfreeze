<?php

return [
    /*
     * Active gateway for new payment attempts. Changing this never rewrites
     * the provider identity of existing payment transactions.
     */
    'active_gateway' => env('PAYMENT_ACTIVE_GATEWAY', 'bank_transfer'),

    /*
     * Bank account instructions for manual bank transfer. Automatic transfer
     * verification is deferred until a provider is selected.
     */
    'bank_transfer' => [
        'account_name' => env('BANK_TRANSFER_ACCOUNT_NAME', env('FRESH_FREEZE_BANK_ACCOUNT_NAME', 'FRESH FREEZE')),
        'account_number' => env('BANK_TRANSFER_ACCOUNT_NUMBER', env('FRESH_FREEZE_BANK_ACCOUNT_NUMBER', '0000000000')),
        'bank_name' => env('BANK_TRANSFER_BANK_NAME', env('FRESH_FREEZE_BANK_NAME', 'Access Bank')),
        'reference_prefix' => env('BANK_TRANSFER_REFERENCE_PREFIX', env('FRESH_FREEZE_BANK_REFERENCE_PREFIX', 'FF-BT')),
    ],

    'paystack' => [
        'secret_key' => env('PAYSTACK_SECRET_KEY'),
        'public_key' => env('PAYSTACK_PUBLIC_KEY'),
        'webhook_secret' => env('PAYSTACK_WEBHOOK_SECRET'),
        'base_url' => env('PAYSTACK_BASE_URL', 'https://api.paystack.co'),
        'callback_url' => env('PAYSTACK_CALLBACK_URL'),
        'fallback_email' => env('PAYSTACK_FALLBACK_EMAIL'),
    ],

    'flutterwave' => [
        'public_key' => env('FLUTTERWAVE_PUBLIC_KEY'),
        'secret_key' => env('FLUTTERWAVE_SECRET_KEY'),
        'encryption_key' => env('FLUTTERWAVE_ENCRYPTION_KEY'),
        'webhook_secret' => env('FLUTTERWAVE_WEBHOOK_SECRET'),
        'base_url' => env('FLUTTERWAVE_BASE_URL', 'https://api.flutterwave.com/v3'),
        'callback_url' => env('FLUTTERWAVE_CALLBACK_URL'),
        'fallback_email' => env('FLUTTERWAVE_FALLBACK_EMAIL'),
    ],
];
