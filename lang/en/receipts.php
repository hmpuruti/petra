<?php

/*
|--------------------------------------------------------------------------
| Receipt strings (English)
|--------------------------------------------------------------------------
*/

return [

    'title' => 'Receipts',
    'singular' => 'Receipt',
    'index_subtitle' => 'The sequential receipt register — every receipt issued, resent or voided.',
    'empty' => 'No receipts issued yet.',

    'fields' => [
        'receipt_no' => 'Receipt no.',
        'donor' => 'Donor',
        'donation' => 'Donation',
        'amount' => 'Amount',
        'channel' => 'Payment method',
        'reference' => 'Reference',
        'campaign' => 'Campaign',
        'fund' => 'Fund',
        'issued_at' => 'Issued',
        'issued_by' => 'Issued by',
        'language' => 'Language',
    ],

    'actions' => [
        'issue' => 'Issue receipt',
        'view' => 'View receipt',
        'void' => 'Void receipt',
        'void_reason' => 'Reason for voiding',
        'print' => 'Print receipt',
        'open_print' => 'Print view',
        'record_send' => 'Record send',
    ],

    'print' => [
        'tagline' => 'Caring for our elders with dignity',
        'receipt_title' => 'Official Donation Receipt',
        'received_from' => 'Received with thanks from',
        'anonymous_donor' => 'Well-wisher (anonymous)',
        'amount_words_label' => 'Amount',
        'towards' => 'Towards',
        'general_purpose' => 'General support of Petra Elderly Centre',
        'thank_you' => 'Thank you for your generous support. Your gift helps us care for our elders with dignity.',
        'issued_by' => 'Issued by',
        'voided_stamp' => 'VOIDED',
        'org_address' => 'P.O. Box 1000, Morogoro, Tanzania',
        'received_date' => 'Date received',
        'donation_code' => 'Donation reference',
        'campaign' => 'Campaign',
        'fund' => 'Fund',
        'amount_in_words' => 'Amount in words',
        'issued_at' => 'Issued at',
        'signature' => 'Authorised signature & stamp',
        'toolbar_hint' => 'This page is formatted for printing.',
        'do_print' => 'Print',
        'close' => 'Close',
        'void_watermark' => 'VOID',
    ],

    'void' => [
        'help' => 'Voiding keeps this receipt number in the register with the reason — the donation returns to Posted so a corrected receipt can be issued.',
        'voided_by' => 'Voided by',
    ],

    'send_history' => [
        'title' => 'Send history',
        'empty' => 'Not sent yet.',
        'channel' => 'Channel',
        'by' => 'By',
        'at' => 'When',
    ],

    'errors' => [
        'not_effective' => 'Only posted or reconciled donations can be receipted.',
        'already_receipted' => 'This donation already has an active receipt.',
    ],

    'flash' => [
        'issued' => 'Receipt :no issued.',
        'voided' => 'Receipt :no voided.',
        'send_recorded' => 'Send recorded in receipt history.',
    ],
];
