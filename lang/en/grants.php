<?php

/*
|--------------------------------------------------------------------------
| Grants & institutional donor strings (English)
|--------------------------------------------------------------------------
*/

return [

    'title' => 'Grants',
    'singular' => 'Grant',
    'index_subtitle' => 'Institutional funding — pipeline, agreements, reporting deadlines and disbursements.',
    'create_title' => 'New Grant',
    'edit_title' => 'Edit Grant',
    'empty' => 'No grants in the pipeline yet.',

    'fields' => [
        'code' => 'Code',
        'title' => 'Grant title',
        'funder_name' => 'Funder',
        'funder_donor' => 'Funder in donor CRM',
        'status' => 'Stage',
        'amount_requested' => 'Requested',
        'amount_awarded' => 'Awarded',
        'total_disbursed' => 'Disbursed',
        'fund' => 'Fund',
        'campaign' => 'Campaign',
        'submission_deadline' => 'Submission deadline',
        'decision_date' => 'Decision date',
        'agreement_signed_at' => 'Agreement signed',
        'start_date' => 'Starts',
        'end_date' => 'Ends',
        'purpose' => 'Purpose',
        'compliance_notes' => 'Compliance notes',
        'manager' => 'Manager',
    ],

    'status_action' => [
        'label' => 'Move stage',
        'help' => 'Stages follow the pipeline — a grant can only move to its allowed next stages.',
    ],

    'milestones' => [
        'title' => 'Milestones & obligations',
        'add' => 'Add milestone',
        'type' => 'Type',
        'milestone_title' => 'Title',
        'due_date' => 'Due',
        'amount' => 'Amount',
        'complete' => 'Complete',
        'completed_by' => 'Completed by',
        'overdue' => 'Overdue',
        'empty' => 'No milestones yet — add reporting deadlines and the disbursement schedule.',
        'disbursement_help' => 'Completing a disbursement milestone records the money on the donation ledger.',
    ],

    'errors' => [
        'bad_transition' => 'A grant at ":from" cannot move to ":to".',
        'no_amount' => 'Set the disbursement amount before completing this milestone.',
    ],

    'flash' => [
        'created' => 'Grant :code added to the pipeline.',
        'updated' => 'Grant updated.',
        'archived' => 'Grant archived.',
        'status_updated' => 'Grant stage updated.',
        'milestone_added' => 'Milestone added.',
        'milestone_completed' => 'Milestone completed.',
        'disbursement_recorded' => 'Disbursement recorded on the donation ledger.',
    ],
];
