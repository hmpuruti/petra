<?php

/*
|--------------------------------------------------------------------------
| Donation ledger strings (English)
|--------------------------------------------------------------------------
|
| The ledger is a chronological register of effective (posted) donations with
| a running balance, filterable by date, channel and campaign and exportable
| to CSV.
*/

return [

    'title' => 'Donation Ledger',
    'subtitle' => 'Every posted gift in date order, with a running balance.',

    'filters' => [
        'from' => 'From',
        'to' => 'To',
        'channel' => 'Channel',
        'campaign' => 'Campaign',
        'all_channels' => 'All channels',
        'all_campaigns' => 'All campaigns',
        'export_csv' => 'Export CSV',
    ],

    'columns' => [
        'date' => 'Date',
        'donation_code' => 'Donation',
        'reference' => 'Reference',
        'donor' => 'Donor',
        'channel' => 'Channel',
        'allocation' => 'Campaign / Fund',
        'amount' => 'Amount',
        'running_balance' => 'Running balance',
    ],

    'anonymous_donor' => 'Anonymous',
    'unallocated' => 'Unallocated',
    'empty' => 'No posted donations match these filters.',
];
