<?php

/*
|--------------------------------------------------------------------------
| Petra domain configuration
|--------------------------------------------------------------------------
|
| Financial controls and defaults. These are read from the environment where
| sensible and will later be surfaced through the admin Settings module so they
| are configurable without code.
|
*/

return [

    'default_currency' => env('PETRA_DEFAULT_CURRENCY', 'TZS'),

    'reference_prefix' => env('PETRA_REFERENCE_PREFIX', 'PETRA'),

    // Manual donations at or above this amount require a second (maker-checker)
    // approval before they are posted to the ledger. Below it, the recorder's
    // entry is posted directly.
    'approval_threshold' => (float) env('PETRA_APPROVAL_THRESHOLD', 1_000_000),

    // Organisation identity printed on receipts and the public page. Kept here
    // (not hardcoded in controllers) so the details are configured in one place.
    'org' => [
        'name' => env('PETRA_ORG_NAME', 'Petra Elderly Centre'),
        'contact' => env('PETRA_ORG_CONTACT', 'petraelderlycenter.or.tz'),
        'address' => env('PETRA_ORG_ADDRESS', 'Kerege, Matumbi, Tanzania (P.O. Box 13987, Dar es Salaam)'),
        'phone' => env('PETRA_ORG_PHONE', '+255 749 999 111 / +255 749 999 222'),
        'hours' => env('PETRA_ORG_HOURS', 'Mon-Fri 8:00-17:00, Sat 8:30-12:30'),
    ],

    // Lifetimes for the signed public links Petra mints. Give links are printed
    // on posters and QR codes, so they stay valid for a long window; the
    // big-screen live link is shorter-lived (it is refreshed per event).
    'give_link_ttl_days' => (int) env('GIVE_LINK_TTL_DAYS', 365),
    'live_link_ttl_days' => (int) env('LIVE_LINK_TTL_DAYS', 30),

    // A mobile-money push is only worth polling for a short window — after
    // payment_request_ttl_minutes the request is treated as Expired for the
    // supporter's UI. Settlement stays tolerant: a genuine late gateway
    // confirmation always books, but one arriving after the grace window is
    // additionally logged so finance can review it.
    'payment_request_ttl_minutes' => (int) env('PAYMENT_REQUEST_TTL_MINUTES', 30),
    'payment_request_grace_minutes' => (int) env('PAYMENT_REQUEST_GRACE_MINUTES', 1440),

    // Petra's own M-Pesa numbers. These identify the organisation on its own
    // statement, so a counterparty equal to one of them is Petra itself — never
    // a donor. Kept here (not hardcoded in the parser/matchers) so they are
    // configured in one place. They are account identifiers, not secrets.
    //   account_number    — the till/collection MSISDN transactions settle into
    //   collection_number — a secondary collection line, if used
    // Read them through App\Support\MpesaNumbers (de-duplicated, normalised).
    'mpesa' => [
        'account_number' => env('MPESA_ACCOUNT_NUMBER', '255747282029'),
        'collection_number' => env('MPESA_COLLECTION_NUMBER', '255749999111'),
    ],

    // Giving details shown on the public transparency page. These mirror what
    // Petra already publishes on its own donate page (collection identifiers,
    // not secrets) and stay env-configurable so the public page never needs a
    // code change when an account moves.
    'public_giving' => [
        'mpesa_number' => env('PUBLIC_MPESA_NUMBER', '+255 749 999 111'),
        'mpesa_name' => env('PUBLIC_MPESA_NAME', 'PETRA ELDERLY HOME'),
        'bank_name' => env('PUBLIC_BANK_NAME', 'CRDB Bank'),
        'bank_account' => env('PUBLIC_BANK_ACCOUNT', '015C921251200'),
        'bank_account_name' => env('PUBLIC_BANK_ACCOUNT_NAME', 'PETRA ELDERLY HOME'),
    ],

];
