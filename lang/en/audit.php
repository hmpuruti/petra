<?php

return [
    'title' => 'Activity',
    'empty' => 'No activity recorded yet',
    'system' => 'System',
    'changed' => 'changed',
    'show_all' => 'Show all :total',

    // Event / description labels. Spatie's built-in events plus the manual
    // domain descriptions written by the services. Anything not listed here
    // falls back to a humanised version of the raw string.
    'events' => [
        'created' => 'Created',
        'updated' => 'Updated',
        'deleted' => 'Deleted',
        'restored' => 'Restored',

        'donation_approved' => 'Donation approved',
        'donation_voided' => 'Donation voided',
        'donation_ledger_exported' => 'Ledger exported',
        'donor_merged' => 'Donor merged',
        'grant_milestone_completed' => 'Milestone completed',
        'grant_status_changed' => 'Status changed',
        'inkind_disposed' => 'Gift disposed',
        'inkind_received' => 'Gift received',
        'inkind_value_approved' => 'Value approved',
        'late_gateway_confirmation' => 'Late gateway confirmation',
        'line_ignored' => 'Line ignored',
        'line_marked_anonymous' => 'Line marked anonymous',
        'pledge_written_off' => 'Pledge written off',
        'receipt_issued' => 'Receipt issued',
        'receipt_voided' => 'Receipt voided',
        'reconciliation_approved' => 'Reconciliation approved',
        'report_exported' => 'Report exported',
        'volunteer_converted_to_donor' => 'Converted to donor',
    ],
];
