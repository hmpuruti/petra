<?php

/*
|--------------------------------------------------------------------------
| Volunteer management strings (English)
|--------------------------------------------------------------------------
*/

return [

    'title' => 'Volunteers',
    'singular' => 'Volunteer',
    'index_subtitle' => 'The people who give their time — skills, availability and hours served.',
    'create_title' => 'New Volunteer',
    'edit_title' => 'Edit Volunteer',
    'empty' => 'No volunteers registered yet.',

    'fields' => [
        'code' => 'Code',
        'name' => 'Full name',
        'phone' => 'Phone',
        'email' => 'Email',
        'skills' => 'Skills',
        'skills_placeholder' => 'e.g. nursing, carpentry, cooking',
        'availability' => 'Availability',
        'availability_placeholder' => 'e.g. weekends, Tuesday mornings',
        'emergency_contact' => 'Emergency contact',
        'background_checked' => 'Background check completed',
        'status' => 'Status',
        'notes' => 'Notes',
        'total_hours' => 'Hours served',
        'linked_donor' => 'Donor record',
    ],

    'assignments' => [
        'title' => 'Assignments',
        'add' => 'Add assignment',
        'event' => 'Event',
        'role' => 'Role',
        'date' => 'Date',
        'hours' => 'Hours',
        'empty' => 'No assignments yet.',
    ],

    'convert' => [
        'action' => 'Create donor record',
        'help' => 'Volunteers often become donors — this creates a linked record in the donor CRM.',
    ],

    'converted_note' => 'Created from volunteer :code.',

    'errors' => [
        'already_donor' => 'This volunteer is already linked to a donor record.',
    ],

    'flash' => [
        'created' => 'Volunteer :code registered.',
        'updated' => 'Volunteer updated.',
        'archived' => 'Volunteer archived.',
        'assignment_added' => 'Assignment recorded.',
        'converted' => 'Donor record :code created and linked.',
    ],
];
