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

    'tabs' => [
        'all' => 'All',
        'suggested' => 'Suggested',
        'unmatched' => 'Unmatched',
        'proposed' => 'Awaiting approval',
        'matched' => 'Matched',
    ],

    'toolbar' => [
        'search_placeholder' => 'Search within this statement…',
        'sort_label' => 'Sort',
        'amount' => [
            'any' => 'Any amount',
            'under_100k' => 'Under 100k',
            '100k_1m' => '100k – 1M',
            'over_1m' => 'Over 1M',
        ],
        'sort' => [
            'confidence' => 'Confidence',
            'newest' => 'Newest',
            'amount' => 'Amount',
        ],
    ],

    'match' => [
        'heading' => 'Proposed match',
        'none_title' => 'No donor matched this line',
        'none_body' => 'No phone number, reference or donor name on record matches. It stays off the ledger until it is matched or ignored.',
    ],

    'line' => [
        'from_import' => 'From',
        'bank_narration' => 'Bank narration',
        'detected_reference' => 'Detected reference',
        'detected_phone' => 'Detected phone',
        'matching_rule' => 'Matching rule',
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
    ],

    'confidence' => [
        'high' => 'High',
        'medium' => 'Medium',
        'low' => 'Low',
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
