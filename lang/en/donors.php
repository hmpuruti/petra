<?php

/*
|--------------------------------------------------------------------------
| Donor CRM strings (English)
|--------------------------------------------------------------------------
*/

return [

    'title' => 'Donors',
    'singular' => 'Donor',
    'index_subtitle' => 'The heart of Petra — every supporter, their history and their preferences.',
    'create_title' => 'New Donor',
    'edit_title' => 'Edit Donor',
    'show_subtitle' => 'Donor profile, contacts and giving history.',
    'empty' => 'No donors yet. Add your first donor to get started.',

    'sections' => [
        'identity' => 'Identity',
        'contacts' => 'Contact details',
        'preferences' => 'Consent & recognition',
        'relationship' => 'Relationship',
        'tags' => 'Tags',
        'summary' => 'Giving summary',
        'documents' => 'Documents',
    ],

    'fields' => [
        'donor_code' => 'Donor code',
        'type' => 'Donor type',
        'status' => 'Status',
        'name' => 'Full name',
        'org_name' => 'Organisation name',
        'salutation' => 'Salutation',
        'primary_phone' => 'Primary phone',
        'email' => 'Email',
        'bank_account' => 'Bank account number',
        'address' => 'Address',
        'country' => 'Country',
        'language' => 'Preferred language',
        'relationship_owner' => 'Relationship owner',
        'recognition_preference' => 'Public recognition',
        'notes' => 'Internal notes',
        'tags' => 'Tags',
        'lifetime_value' => 'Lifetime value',
        'total_pledged' => 'Total pledged',
        'total_received' => 'Total received',
        'first_donation_at' => 'First gift',
        'last_donation_at' => 'Last gift',
    ],

    'consent' => [
        'title' => 'Communication consent',
        'help' => 'Only contact this donor through the channels they have agreed to.',
        'sms' => 'SMS',
        'whatsapp' => 'WhatsApp',
        'email' => 'Email',
        'newsletter' => 'Newsletter',
        'public_recognition' => 'May be recognised publicly',
    ],

    'contacts' => [
        'add' => 'Add contact',
        'type' => 'Type',
        'label' => 'Label',
        'value' => 'Value',
        'is_primary' => 'Primary',
        'empty' => 'No additional contacts.',
    ],

    'search' => [
        'placeholder' => 'Search name, phone, email or donor code…',
    ],

    'filters' => [
        'type' => 'Type',
        'status' => 'Status',
        'tag' => 'Tag',
        'owner' => 'Owner',
    ],

    'duplicates' => [
        'title' => 'Possible duplicates',
        'subtitle' => 'Records that may be the same donor, matched by phone, email or name.',
        'none' => 'No possible duplicates detected.',
        'warning' => 'A donor with similar details already exists:',
        'match_phone' => 'Same phone number',
        'match_email' => 'Same email',
        'match_name' => 'Same name',
        'match_bank_account' => 'Same bank account',
        'confidence' => 'Match confidence',
        'review' => 'Review',
        'merge_into' => 'Merge into this donor',
        'save_anyway' => 'Not a duplicate — save anyway',
        'existing_title' => 'Possible existing donors',
        'existing_help' => 'One or more donors already match the details you entered. Open a record to check, use an existing donor, or create a new one anyway.',
        'use_existing' => 'Use existing donor',
        'create_anyway' => 'Create anyway',
        'open_in_new_tab' => 'Open donor profile in a new tab',
    ],

    'merge' => [
        'title' => 'Merge donors',
        'help' => 'The secondary donor’s contacts, pledges and donations move to the primary donor. Nothing is deleted — the merge is recorded in the audit trail.',
        'primary' => 'Primary (keep)',
        'secondary' => 'Secondary (merge & archive)',
        'confirm' => 'Merge donors',
    ],

    'flash' => [
        'created' => 'Donor :code created.',
        'updated' => 'Donor updated.',
        'archived' => 'Donor archived.',
        'merged' => 'Donors merged into :code.',
    ],
];
