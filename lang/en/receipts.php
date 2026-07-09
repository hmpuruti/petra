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
        'record_send' => 'Record send',
    ],

    'print' => [
        'tagline' => 'Caring for our elders with dignity',
        'receipt_title' => 'Official Donation Receipt',
        'received_from' => 'Received with thanks from',
        'anonymous_donor' => 'Anonymous Well-wisher',
        'amount_words_label' => 'Amount',
        'towards' => 'Towards',
        'general_purpose' => 'General support of Petra Elderly Centre',
        'thank_you' => 'Thank you for your generous support. Your gift helps us care for our elders with dignity.',
        'issued_by' => 'Issued by',
        'voided_stamp' => 'VOIDED',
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
