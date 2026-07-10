<?php

/*
|--------------------------------------------------------------------------
| Reports & dashboard strings (English)
|--------------------------------------------------------------------------
*/

return [

    'title' => 'Reports',
    'index_subtitle' => 'How the money moves — by month, channel, fund, campaign and project.',

    'dashboard' => [
        'welcome' => 'Welcome, :name',
        'received_this_month' => 'This month',
        'received_this_year' => 'Received this year',
        'pledged_outstanding' => 'Pledged & unpaid',
        'overdue_pledges' => 'Overdue pledges',
        'restricted_total' => 'Restricted funds',
        'unrestricted_total' => 'Unrestricted funds',
        'donors' => 'Donors on record',
        'active_campaigns' => 'Active campaigns',
        'pending_approvals' => 'Awaiting approval',
        'unreconciled_lines' => 'Unreconciled bank lines',
        'receipts_issued' => 'Receipts issued',
        'receiptable' => 'Awaiting receipt',
        'in_kind_this_year' => 'In-kind gifts this year',
        'grants_in_progress' => 'Grants in progress',
        'trend_title' => 'Donations — last 12 months',
        'top_campaigns' => 'Top campaigns',
        'pledges_due_soon' => 'Pledges due this week',
        'none_due' => 'Nothing due in the next seven days.',
        'go_reports' => 'Open reports',

        // KPI cards
        'received_this_year_note' => 'vs last financial year',
        'gifts_this_month' => ':count gifts this month',
        'pledge_donors' => 'across :count donors',
        'open_pledges' => ':count open',
        'oldest_overdue' => 'Oldest :count days',
        'no_delta_baseline' => 'No prior period',

        // Income chart
        'income' => 'Income',
        'income_sub' => 'Monthly totals, all channels',
        'range_fy' => 'This year',
        'range_12m' => '12 months',
        'range_all' => 'All time',

        // Latest ledger entries
        'latest_entries' => 'Latest ledger entries',
        'latest_entries_sub' => 'Most recent first',
        'view_ledger' => 'View ledger',
        'none_recorded' => 'No donations recorded yet.',
        'col_reference' => 'Reference',
        'col_donor' => 'Donor',
        'col_channel' => 'Channel',
        'col_amount' => 'Amount (:currency)',
        'col_status' => 'Status',
        'anonymous_donor' => 'Well-wisher (unknown)',
        'ledger_context' => [
            'pledge' => 'Pledge :ref',
            'campaign' => 'Campaign · :title',
        ],

        // Operations panel
        'operations' => 'Operations',
        'operations_sub' => 'As of this morning',
    ],

    'sections' => [
        'trend' => 'Donations over time',
        'by_channel' => 'By channel',
        'by_fund' => 'By fund',
        'by_campaign' => 'By campaign',
        'by_project' => 'By project',
        'pledge_aging' => 'Pledge aging',
        'reconciliation' => 'Reconciliation status',
        'donations_ledger' => 'Donation ledger',
    ],

    'labels' => [
        'count' => 'Gifts',
        'total' => 'Total',
        'unallocated' => 'Unallocated',
        'imports' => 'Statements imported',
        'lines' => 'Statement lines',
        'export_csv' => 'Export CSV',
        'exports_logged' => 'Exports are recorded in the audit trail.',
    ],
];
