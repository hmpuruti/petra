<?php

/*
|--------------------------------------------------------------------------
| Public mobile-giving strings (English)
|--------------------------------------------------------------------------
|
| Covers the public /give page and the "Mobile giving" cards on the campaign
| and event screens. Campaign/event card strings live here too so the shared
| lang files stay untouched.
*/

return [

    'title' => 'Give by phone',
    'intro' => 'Enter your phone number and an amount, and we will send a payment request to your phone to approve.',
    'supporting' => 'Supporting: :name',

    'fields' => [
        'amount' => 'Amount (TZS)',
        'phone' => 'Phone number',
        'name' => 'Your name (optional)',
        'reference' => 'Payment reference (optional)',
    ],

    'phone_placeholder' => '07XX XXX XXX',
    'name_placeholder' => 'e.g. Amina Hassan',
    'reference_placeholder' => 'PETRA-2026-000001',
    'reference_help' => 'If you have a reference from a donation form, enter it so we can match your gift.',
    'quick_pick' => 'Quick amounts',

    'actions' => [
        'send' => 'Send request to my phone',
        'try_again' => 'Try again',
    ],

    'sandbox' => 'Mobile payments are in sandbox mode — no request will reach your phone yet.',

    // Terminal view when a push is recorded while the gateway is disabled: no
    // prompt was (or ever will be) sent, so we never show the waiting spinner.
    'sandbox_recorded' => [
        'title' => 'Request recorded — sandbox mode',
        'body' => 'Mobile payments are switched off, so no prompt was sent to your phone. The request was recorded for testing only.',
    ],

    'waiting' => [
        'title' => 'Approve the request on your phone',
        'hint' => 'A payment prompt is on its way. Enter your PIN to complete the gift.',
    ],

    'success' => [
        'title' => 'Thank you for your gift',
        'body' => 'Your gift has been received. May it bring warmth to those we care for.',
        'reference' => 'Reference: :reference',
    ],

    'failed' => [
        'title' => 'The request did not go through',
        'body' => 'No money has left your account. Please check your details and try again.',
    ],

    'timeout' => [
        'title' => 'Still waiting for approval',
        'body' => 'We have not heard back yet. If you approved the request, your gift may still be processing.',
    ],

    'errors' => [
        'phone_unsupported' => 'Enter a valid Tanzanian mobile number (Vodacom, Tigo, Airtel or Halotel).',
        'reference_not_found' => 'We could not find an open donation with that reference. Please check it and try again, or leave it blank.',
    ],

    // Public-safe status message shown when a payment request fails. Never
    // exposes the raw gateway response_message.
    'status' => [
        'failed_public' => 'The payment could not be completed.',
        'expired_public' => 'This request has expired. Please start again.',
    ],

    // Shown when a pending request is no longer being polled because its window
    // has elapsed. The visitor can start over.
    'expired' => [
        'title' => 'This request has expired',
        'body' => 'No money has left your account. Please start again to give.',
    ],

    'footer' => 'Petra Elderly Centre',

    // Strings for the "Mobile giving" cards on the campaign and event screens.
    'card' => [
        'title' => 'Mobile giving',
        'caption' => 'Scan to give by phone',
        'link_label' => 'Give link',
        'copy' => 'Copy link',
        'copied' => 'Copied',
    ],
];
