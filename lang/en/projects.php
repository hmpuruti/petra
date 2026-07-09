<?php

/*
|--------------------------------------------------------------------------
| Project tracking strings (English)
|--------------------------------------------------------------------------
*/

return [

    'title' => 'Projects',
    'singular' => 'Project',
    'index_subtitle' => 'Construction and centre projects — budgets, funding and delivery milestones.',
    'create_title' => 'New Project',
    'edit_title' => 'Edit Project',
    'empty' => 'No projects yet.',

    'fields' => [
        'name' => 'Project name',
        'campaign' => 'Campaign',
        'description' => 'Description',
        'budget' => 'Budget',
        'funded' => 'Funded',
        'spent' => 'Spent',
        'committed' => 'Committed',
        'gap' => 'Funding gap',
        'milestone' => 'Milestone',
        'manager' => 'Manager',
        'start_date' => 'Starts',
        'end_date' => 'Ends',
    ],

    'sections' => [
        'recent_donations' => 'Recent donations',
        'milestone' => 'Delivery milestone',
    ],

    'actions' => [
        'update_milestone' => 'Update milestone',
    ],

    'flash' => [
        'created' => 'Project ":name" created.',
        'updated' => 'Project updated.',
        'archived' => 'Project archived.',
        'milestone_updated' => 'Milestone moved to :milestone.',
    ],
];
