<?php

/*
|--------------------------------------------------------------------------
| Pledge tracker strings (English)
|--------------------------------------------------------------------------
*/

return [

    'title' => 'Pledges',
    'singular' => 'Pledge',
    'index_subtitle' => 'Every promise, its schedule and its balance — from commitment to payment.',
    'create_title' => 'New Pledge',
    'edit_title' => 'Edit Pledge',
    'empty' => 'No pledges yet.',

    'fields' => [
        'pledge_ref' => 'Pledge reference',
        'donor' => 'Donor',
        'donor_search_placeholder' => 'Search by name, phone or donor code…',
        'type' => 'Pledge type',
        'status' => 'Status',
        'amount' => 'Pledged amount',
        'amount_paid' => 'Paid',
        'balance' => 'Balance',
        'pledged_date' => 'Date pledged',
        'expected_date' => 'Expected by',
        'payment_method' => 'Intended method',
        'assigned_to' => 'Assigned fundraiser',
        'reminder_pref' => 'Reminder preference',
        'notes' => 'Notes',
    ],

    'schedule' => [
        'title' => 'Installment schedule',
        'generate_help' => 'Split the pledge into equal installments. The last installment absorbs any rounding difference.',
        'installments' => 'Number of installments',
        'frequency' => 'Frequency',
        'first_due_date' => 'First due date',
        'installment_no' => '#',
        'due_date' => 'Due date',
        'amount' => 'Amount',
        'amount_paid' => 'Paid',
        'empty' => 'No installment schedule for this pledge.',
        'frequencies' => [
            'weekly' => 'Weekly',
            'monthly' => 'Monthly',
            'quarterly' => 'Quarterly',
            'annually' => 'Annually',
        ],
    ],

    'actions' => [
        'confirm' => 'Confirm pledge',
        'record_payment' => 'Record payment',
        'write_off' => 'Write off',
        'write_off_reason' => 'Reason for writing off',
    ],

    'aging' => [
        'title' => 'Pledge Aging',
        'subtitle' => 'Outstanding pledge balances grouped by how long they are overdue.',
        'bucket_0_30' => '0–30 days',
        'bucket_31_60' => '31–60 days',
        'bucket_61_90' => '61–90 days',
        'bucket_90_plus' => 'Over 90 days',
        'total_outstanding' => 'Total outstanding',
        'days_overdue' => 'Days overdue',
        'current' => 'Current',
    ],

    'flash' => [
        'created' => 'Pledge :ref recorded.',
        'updated' => 'Pledge updated.',
        'archived' => 'Pledge archived.',
        'confirmed' => 'Pledge confirmed.',
        'written_off' => 'Pledge written off.',
    ],
];
