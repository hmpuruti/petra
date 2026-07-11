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
        'pay_instructions' => 'Pay to Petra Elderly Centre via M-Pesa or CRDB and use the reference above.',
    ],

    'flash' => [
        'submitted' => 'Donation form submitted. Reference :reference generated.',
    ],

    'ledger' => [
        'title' => 'Donations',
        'subtitle' => 'The donation ledger — every gift received, its channel and its approval trail.',
        'create_title' => 'Record Donation',
        'empty' => 'No donations recorded yet.',

        'fields' => [
            'donation_code' => 'Donation code',
            'donor' => 'Donor',
            'donor_search_placeholder' => 'Search by name, phone or donor code…',
            'pledge' => 'Pledge',
            'amount' => 'Amount',
            'channel' => 'Channel',
            'reference' => 'Donor-quoted reference (optional)',
            'reference_help' => 'Leave blank to auto-generate a payment reference.',
            'reference_placeholder' => 'PETRA-2026-000123',
            'external_txn_id' => 'M-Pesa / bank transaction ID',
            'paid_at' => 'Date paid',
            'recorded_at' => 'Recorded',
            'recorded_by' => 'Recorded by',
            'is_restricted' => 'Restricted gift',
        ],

        'approval' => [
            'title' => 'Approval',
            'threshold_notice' => 'Donations of :amount or more require approval by a second officer before posting.',
            'pending_notice' => 'This donation is awaiting approval before it is posted to the ledger.',
            'own_entry_notice' => 'You recorded this donation — a different officer must approve it.',
            'approve' => 'Approve & post',
            'approved_by' => 'Approved by',
        ],

        'void' => [
            'title' => 'Void donation',
            'help' => 'Voiding reverses this donation\'s effect on totals and any linked pledge. The record is kept with the reason — nothing is deleted.',
            'reason' => 'Reason for voiding',
            'action' => 'Void donation',
            'voided_by' => 'Voided by',
        ],

        'flash' => [
            'recorded_posted' => 'Donation :code recorded and posted.',
            'recorded_pending' => 'Donation :code recorded — awaiting second approval.',
            'approved' => 'Donation :code approved and posted.',
            'voided' => 'Donation :code voided.',
            'cannot_self_approve' => 'You cannot approve a donation you recorded yourself.',
        ],
    ],
];
