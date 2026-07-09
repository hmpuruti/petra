<?php

/*
|--------------------------------------------------------------------------
| Enum labels (English)
|--------------------------------------------------------------------------
|
| Keyed as enums.<enum_snake>.<case_snake> to match App\Enum\BaseEnum::labelKey().
| Every integer-backed status/type enum resolves its label() from here, so a
| Swahili (sw) copy of this file is all that's needed to localise them.
|
*/

return [

    'donor_type' => [
        'individual' => 'Individual',
        'company' => 'Company',
        'family' => 'Family',
        'church' => 'Church',
        'diaspora' => 'Diaspora',
        'foundation' => 'Foundation',
        'group' => 'Group',
        'anonymous' => 'Anonymous',
    ],

    'donor_status' => [
        'new_lead' => 'New Lead',
        'contacted' => 'Contacted',
        'pledged' => 'Pledged',
        'active' => 'Active Donor',
        'recurring' => 'Recurring Donor',
        'major' => 'Major Donor',
        'dormant' => 'Dormant',
        'anonymous' => 'Anonymous',
        'do_not_contact' => 'Do Not Contact',
    ],

    'recognition_preference' => [
        'show_name' => 'Show my name',
        'anonymous' => 'Give anonymously',
        'do_not_publish' => 'Do not publish',
    ],

    'contact_type' => [
        'phone' => 'Phone',
        'email' => 'Email',
        'address' => 'Address',
        'whatsapp' => 'WhatsApp',
    ],

    'language' => [
        'english' => 'English',
        'swahili' => 'Swahili',
    ],

    'donation_purpose' => [
        'general' => 'General / Greatest Need',
        'construction' => 'Construction',
        'accommodation' => 'Accommodation',
        'health' => 'Healthcare',
        'chapel' => 'Chapel',
        'recreation' => 'Recreation',
        'farm_poultry_handcraft' => 'Farm, Poultry & Handcraft',
        'equipment' => 'Equipment',
        'food_care' => 'Food & Care',
        'staff_caretaker' => 'Staff & Caretakers',
        'other' => 'Other',
    ],

    'donation_channel' => [
        'mpesa' => 'M-Pesa',
        'crdb_bank' => 'CRDB Bank',
        'cash' => 'Cash',
        'cheque' => 'Cheque',
        'in_kind' => 'In-kind',
        'other_mobile_money' => 'Other Mobile Money',
        'diaspora' => 'Diaspora Transfer',
        'corporate' => 'Corporate',
        'grant' => 'Grant',
        'event' => 'Event',
        'church_group' => 'Church / Group',
        'card' => 'Card',
    ],

    'donation_form_status' => [
        'submitted' => 'Submitted',
        'awaiting_payment' => 'Awaiting Payment',
        'matched' => 'Matched',
        'expired' => 'Expired',
        'cancelled' => 'Cancelled',
    ],

];
