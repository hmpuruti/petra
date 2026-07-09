<?php

/*
|--------------------------------------------------------------------------
| Donation form / intake strings (English)
|--------------------------------------------------------------------------
*/

return [

    'form' => [
        'title' => 'Donation Form',
        'subtitle' => 'Capture a gift or pledge and generate a unique payment reference.',
        'create_title' => 'New Donation Form',
        'intro' => 'Complete this form to record a donation or pledge to Petra Elderly Centre.',
    ],

    'fields' => [
        'donor' => 'Donor',
        'donor_name' => 'Donor name',
        'phone' => 'Phone',
        'email' => 'Email',
        'amount' => 'Amount',
        'currency' => 'Currency',
        'purpose' => 'Purpose',
        'gift_type' => 'Gift type',
        'payment_method' => 'Payment method',
        'campaign' => 'Campaign',
        'recognition' => 'Public recognition',
        'dedication' => 'Dedication (optional)',
        'dedication_placeholder' => 'e.g. In memory of…',
        'proof' => 'Proof of payment (optional)',
        'consent' => 'I consent to Petra contacting me about this donation.',
    ],

    'gift_type' => [
        'one_time' => 'One-time gift',
        'pledge' => 'Pledge (to be paid later)',
    ],

    'reference' => [
        'heading' => 'Your payment reference',
        'help' => 'Please quote this reference when you pay by M-Pesa or CRDB bank transfer. It lets us match your gift to your name.',
        'copied' => 'Reference copied',
        'pay_instructions' => 'Pay to Petra Elderly Home via M-Pesa or CRDB and use the reference above.',
    ],

    'flash' => [
        'submitted' => 'Donation form submitted. Reference :reference generated.',
    ],
];
