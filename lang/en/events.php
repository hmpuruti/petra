<?php

/*
|--------------------------------------------------------------------------
| Events & fundraising drive strings (English)
|--------------------------------------------------------------------------
*/

return [

    'title' => 'Events',
    'singular' => 'Event',
    'index_subtitle' => 'Fundraising drives and gatherings — guests, income and costs in one place.',
    'create_title' => 'New Event',
    'edit_title' => 'Edit Event',
    'empty' => 'No events yet.',

    'fields' => [
        'code' => 'Code',
        'name' => 'Event name',
        'description' => 'Description',
        'status' => 'Status',
        'event_date' => 'Date',
        'venue' => 'Venue',
        'is_ticketed' => 'Ticketed event',
        'ticket_price' => 'Ticket price',
        'target_amount' => 'Fundraising target',
        'campaign' => 'Campaign',
        'manager' => 'Organiser',
        'guests' => 'Guests',
    ],

    'money' => [
        'income' => 'Income',
        'expenses' => 'Expenses',
        'net' => 'Net result',
    ],

    'guests' => [
        'title' => 'Guest list',
        'add' => 'Add guest',
        'name' => 'Name',
        'phone' => 'Phone',
        'party_size' => 'Party',
        'check_in' => 'Check in',
        'checked_in' => 'Checked in',
        'empty' => 'No guests yet — add invitees to build the list.',
    ],

    'expenses' => [
        'title' => 'Expenses',
        'add' => 'Add expense',
        'description' => 'Description',
        'amount' => 'Amount',
        'spent_at' => 'Date',
        'empty' => 'No expenses recorded.',
    ],

    'donations' => [
        'title' => 'Event donations',
        'empty' => 'No donations linked to this event yet.',
    ],

    'volunteers' => [
        'title' => 'Volunteers on duty',
        'empty' => 'No volunteers assigned.',
    ],

    'flash' => [
        'created' => 'Event :code created.',
        'updated' => 'Event updated.',
        'archived' => 'Event archived.',
        'guest_added' => 'Guest added to the list.',
        'guest_updated' => 'Guest updated.',
        'guest_checked_in' => ':name checked in.',
        'expense_added' => 'Expense recorded.',
    ],
];
