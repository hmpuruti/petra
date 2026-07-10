<?php

/*
|--------------------------------------------------------------------------
| Reconciliation queue strings (English)
|--------------------------------------------------------------------------
*/

return [

    'title' => 'Reconciliation',
    'index_subtitle' => 'Match statement credits to donations, forms and pledges — proposed by one officer, approved by another.',
    'empty' => 'Nothing waiting for reconciliation.',

    'stats' => [
        'unmatched' => 'Unmatched',
        'suggested' => 'Suggested',
        'proposed' => 'Awaiting approval',
        'matched' => 'Matched',
    ],

    'line' => [
        'from_import' => 'From',
        'detected_reference' => 'Detected reference',
        'detected_phone' => 'Detected phone',
        'suggestion' => 'Suggestion',
        'confidence' => 'confidence',
        'why' => 'Why this match',
        'target' => 'Match to',
    ],

    'actions' => [
        'propose' => 'Propose match',
        'confirm_suggestion' => 'Confirm suggestion',
        'approve' => 'Approve & reconcile',
        'reject' => 'Reject',
        'ignore' => 'Ignore line',
        'anonymous' => 'Mark anonymous',
        'manual_target' => 'Manual match target',
        'note' => 'Note (optional)',
    ],

    'stepper' => [
        'confirm' => 'You confirm',
        'proposed' => 'Proposed',
        'second_officer' => 'Second officer approves',
        'posts' => 'Posts to ledger',
    ],

    'targets' => [
        'form' => 'Donation form',
        'pledge' => 'Pledge',
        'donation' => 'Donation',
        'none' => '—',
    ],

    'manual_reason' => 'Manually matched by :name.',

    'errors' => [
        'line_closed' => 'This line is no longer open for matching.',
        'no_target' => 'Choose a donation, donation form or pledge to match against.',
        'not_proposed' => 'Only proposed matches can be approved.',
        'self_approve' => 'You proposed this match — a different officer must approve it.',
    ],

    'flash' => [
        'proposed' => 'Match proposed — awaiting approval by a second officer.',
        'approved' => 'Match approved — the donation is reconciled.',
        'rejected' => 'Match rejected.',
        'ignored' => 'Line ignored.',
        'anonymous' => 'Line marked as an anonymous deposit.',
    ],
];
