<?php

/*
|--------------------------------------------------------------------------
| Campaign & fund strings (English)
|--------------------------------------------------------------------------
*/

return [

    'title' => 'Campaigns',
    'singular' => 'Campaign',
    'index_subtitle' => 'Fundraising drives by project area — targets, progress and restricted funds.',
    'create_title' => 'New Campaign',
    'edit_title' => 'Edit Campaign',
    'empty' => 'No campaigns yet.',

    'fields' => [
        'code' => 'Code',
        'title' => 'Title',
        'slug' => 'Slug',
        'description' => 'Description',
        'type' => 'Campaign type',
        'status' => 'Status',
        'target_amount' => 'Target',
        'total_received' => 'Received',
        'total_pledged' => 'Pledged',
        'progress' => 'Progress',
        'start_date' => 'Starts',
        'end_date' => 'Ends',
        'is_public' => 'Visible on public pages',
        'is_restricted' => 'Restricted fund use',
        'fund' => 'Fund',
        'manager' => 'Manager',
    ],

    'sections' => [
        'projects' => 'Projects',
        'recent_donations' => 'Recent donations',
    ],

    'flash' => [
        'created' => 'Campaign ":title" created.',
        'updated' => 'Campaign updated.',
        'archived' => 'Campaign archived.',
    ],
];
