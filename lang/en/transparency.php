<?php

/*
|--------------------------------------------------------------------------
| Public transparency page strings (English)
|--------------------------------------------------------------------------
|
| Everything on the open landing page routes through here so a Swahili set
| can drop in with no code change. Keep every string public-safe.
*/

return [

    'anonymous' => 'Anonymous',

    'meta_title' => 'Donation transparency',

    'nav' => [
        'ledger' => 'Ledger',
        'campaigns' => 'Campaigns',
        'give' => 'Give',
        'sign_in' => 'Staff sign in',
        'dashboard' => 'Dashboard',
        'theme_dark' => 'Switch to dark mode',
        'theme_light' => 'Switch to light mode',
    ],

    'hero' => [
        'badge' => 'Open donation ledger',
        'title_pre' => 'Petra',
        'title_highlight' => 'Elderly Center',
        'body' => 'See what Petra Elderly Centre has received, how funds are allocated, and the work each donation supports. The figures come directly from our donation records.',
        'give' => 'Donate now',
        'read_ledger' => 'View recent donations',
        'ticker_title' => 'Latest donations',
        'updated' => 'Figures update automatically as donations are posted and reconciled.',
        'updated_at' => 'Ledger updated :date. Figures refresh automatically.',
    ],

    'stats' => [
        'eyebrow' => 'The ledger in numbers',
        'title' => 'Together, we are changing lives',
        'year_total' => 'Received this year',
        'all_time_total' => 'Total received',
        'gift_count' => 'Donations recorded',
        'supporter_count' => 'Known supporters',
    ],

    'life' => [
        'eyebrow' => 'Boma la Upendo',
        'title' => 'What your donations are building',
        'body' => 'A campus in Kerege designed for dignified ageing, with homes, a healthcare facility, a chapel and gardens. This is the long-term vision your support helps make possible.',
        'tagline' => 'Age with dignity',
        'tagline_sub' => '#BomaLaUpendo, the home of love. Kerege, Bagamoyo.',
        'captions' => [
            'launch' => 'Launching Boma la Upendo with former President Jakaya Kikwete',
            'gardens' => 'Verandas and flowering gardens across the campus plan',
            'recreation' => 'The recreation centre and pool in the masterplan',
            'campus' => 'Shaded walkways designed for life at the centre',
        ],
    ],

    'monthly' => [
        'eyebrow' => 'Twelve months',
        'title' => 'A year of giving',
        'body' => 'These are the effective donations recorded over the last twelve months. Bank and M-Pesa donations are reconciled to their source statements.',
    ],

    'funds' => [
        'eyebrow' => 'Allocation',
        'title' => 'Where donations go',
        'body' => 'Donations are allocated to named funds. Restricted donations stay in the fund the donor chose.',
        'general' => 'General support',
    ],

    'channels' => [
        'title' => 'How donations arrive',
    ],

    'campaigns' => [
        'eyebrow' => 'Current priorities',
        'title' => 'What we are funding now',
        'body' => 'Follow the public campaigns currently receiving support, with targets and progress shown from the ledger. Completed campaigns remain part of the record.',
        'raised' => ':amount raised',
        'target' => 'of :amount',
        'no_target' => 'Open-ended',
        'funded' => ':percent% funded',
        'empty' => 'No public campaigns right now. The ledger above still shows every donation.',
        'aside_caption' => 'The Kerege campus masterplan these campaigns are funding',
    ],

    'register' => [
        'eyebrow' => 'Public register',
        'title' => 'Recent donations',
        'body' => 'Public donations from the past twelve months, listed newest first from the donation ledger.',
        'period' => 'Past 12 months',
        'count' => ':count public donations',
        'columns' => [
            'date' => 'Date',
            'donor' => 'From',
            'channel' => 'Via',
            'allocation' => 'Allocated to',
            'amount' => 'Amount (TZS)',
        ],
        'privacy' => 'A donor is named only when they have asked for public recognition. Other listed donations appear as Anonymous. Donations marked private are included in totals but never shown individually.',
        'empty' => 'No donations posted yet. The register fills as donations are recorded and reconciled.',
    ],

    'trust' => [
        'eyebrow' => 'Built for trust',
        'title' => 'How the ledger stays reliable',
        'body' => 'Clear controls connect the public figures on this page to Petra’s underlying records.',
        'items' => [
            'maker_checker' => [
                'title' => 'Two-person approval',
                'body' => 'Large manual donations are entered by one officer and approved by another before they are posted.',
            ],
            'reconciled' => [
                'title' => 'Matched to statements',
                'body' => 'M-Pesa and CRDB transactions are reconciled against the corresponding ledger entries.',
            ],
            'receipted' => [
                'title' => 'Traceable receipts',
                'body' => 'Receipts use sequential references so a posted donation can be traced through the records.',
            ],
            'recognition' => [
                'title' => 'Privacy by choice',
                'body' => 'Donors choose whether to be named, shown as Anonymous, or excluded from public listings.',
            ],
        ],
    ],

    'give' => [
        'eyebrow' => 'Take part',
        'title' => 'Support the work with confidence',
        'body' => 'Choose a direct giving method below. Your donation appears in the totals after it is received and posted to the ledger.',
        'mpesa_title' => 'M-Pesa',
        'mpesa_hint' => 'Send to this number. The donation is posted after it appears on our M-Pesa statement.',
        'bank_title' => 'Bank transfer',
        'bank_hint' => 'Use the account name shown above and keep your transfer confirmation for reference.',
        'account_name' => 'Account name',
        'phone_title' => 'Secure phone payment',
        'phone_hint' => 'Enter your details and we will send a payment request to your phone for approval with your PIN.',
        'phone_cta' => 'Start phone payment',
        'copy' => 'Copy',
        'copied' => 'Copied',
    ],

    'footer' => [
        'tagline' => 'Boma la Upendo, the home of love.',
        'hours' => 'Opening hours',
        'transparency' => 'This page is generated directly from Petra\'s donation ledger.',
    ],
];
