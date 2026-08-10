<?php

return [

    'title' => 'Users',
    'index_subtitle' => 'Staff accounts, roles and access to the platform.',
    'create_title' => 'Add user',
    'edit_title' => 'Edit user',

    'fields' => [
        'name' => 'Name',
        'email' => 'Email',
        'phone' => 'Phone',
        'role' => 'Role',
        'status' => 'Status',
        'is_active' => 'Account is active',
        'password' => 'Password',
        'password_hint' => 'Leave blank to keep the current password.',
        'last_login' => 'Last login',
    ],

    'status' => [
        'active' => 'Active',
        'inactive' => 'Inactive',
    ],

    'you' => 'You',
    'super_admin' => 'Super admin',
    'never' => 'Never signed in',

    'empty' => [
        'title' => 'No users yet',
        'body' => 'Add the first staff account to give your team access.',
    ],

    'actions' => [
        'archive' => 'Archive',
        'confirm_archive' => 'Archive this user? They will no longer be able to sign in.',
    ],

    'flash' => [
        'created' => 'User created.',
        'updated' => 'User updated.',
        'archived' => 'User archived.',
    ],
];
