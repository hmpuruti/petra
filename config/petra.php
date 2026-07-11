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

    // Organisation identity printed on receipts. Kept here (not hardcoded in the
    // controller) so the name/contact/address are configured in one place.
    'org' => [
        'name' => env('PETRA_ORG_NAME', 'Petra Elderly Centre'),
        'contact' => env('PETRA_ORG_CONTACT', 'petraelderlycentre.or.tz'),
        'address' => env('PETRA_ORG_ADDRESS', 'P.O. Box 1000, Morogoro, Tanzania'),
    ],

];
