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

    'pledge_type' => [
        'one_time' => 'One-time',
        'installment' => 'Installments',
        'monthly' => 'Monthly',
        'annual' => 'Annual',
        'campaign' => 'Campaign',
        'in_kind' => 'In-kind',
        'corporate' => 'Corporate',
        'event' => 'Event',
        'anonymous' => 'Anonymous',
    ],

    'pledge_status' => [
        'draft' => 'Draft',
        'confirmed' => 'Confirmed',
        'reminder_scheduled' => 'Reminder Scheduled',
        'partially_paid' => 'Partially Paid',
        'fully_paid' => 'Fully Paid',
        'overdue' => 'Overdue',
        'cancelled' => 'Cancelled',
        'written_off' => 'Written Off',
        'converted' => 'Converted',
    ],

    'pledge_schedule_status' => [
        'pending' => 'Pending',
        'due' => 'Due',
        'partially_paid' => 'Partially Paid',
        'paid' => 'Paid',
        'overdue' => 'Overdue',
        'skipped' => 'Skipped',
    ],

    'campaign_type' => [
        'general' => 'General',
        'construction' => 'Construction',
        'accommodation' => 'Accommodation',
        'health' => 'Healthcare',
        'chapel' => 'Chapel',
        'recreation' => 'Recreation',
        'farm_poultry_handcraft' => 'Farm, Poultry & Handcraft',
        'equipment' => 'Equipment',
        'food_care' => 'Food & Care',
        'staff_caretaker' => 'Staff & Caretakers',
        'event' => 'Event',
        'corporate' => 'Corporate',
        'emergency' => 'Emergency',
    ],

    'campaign_status' => [
        'draft' => 'Draft',
        'active' => 'Active',
        'paused' => 'Paused',
        'completed' => 'Completed',
        'archived' => 'Archived',
    ],

    'fund_type' => [
        'unrestricted' => 'Unrestricted',
        'restricted' => 'Restricted',
        'temporarily_restricted' => 'Temporarily Restricted',
        'in_kind' => 'In-kind',
        'grant' => 'Grant',
    ],

    'project_milestone' => [
        'planning' => 'Planning',
        'foundation' => 'Foundation',
        'structure' => 'Structure',
        'roofing' => 'Roofing',
        'finishing' => 'Finishing',
        'equipment' => 'Equipment',
        'inspection' => 'Inspection',
        'launch' => 'Launch',
        'completed' => 'Completed',
    ],

    'receipt_status' => [
        'issued' => 'Issued',
        'voided' => 'Voided',
    ],

    'bank_import_format' => [
        'pdf' => 'PDF',
        'csv' => 'CSV',
        'excel' => 'Excel',
    ],

    'bank_import_status' => [
        'uploaded' => 'Uploaded',
        'processing' => 'Processing',
        'processed' => 'Processed',
        'needs_review' => 'Needs Review',
        'failed' => 'Failed',
    ],

    'line_direction' => [
        'debit' => 'Debit',
        'credit' => 'Credit',
    ],

    'bank_line_status' => [
        'unmatched' => 'Unmatched',
        'suggested' => 'Suggested',
        'proposed' => 'Awaiting Approval',
        'matched' => 'Matched',
        'ignored' => 'Ignored',
        'anonymous' => 'Anonymous',
        'duplicate' => 'Duplicate',
    ],

    'match_type' => [
        'petra_reference' => 'PETRA Reference',
        'bank_reference' => 'Bank Reference',
        'phone_in_narration' => 'Phone Match',
        'name_amount_date' => 'Name + Amount + Date',
        'fuzzy' => 'Fuzzy Name',
        'manual' => 'Manual',
        'amount_date' => 'Amount + Date',
    ],

    'match_state' => [
        'suggested' => 'Suggested',
        'proposed' => 'Proposed',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
    ],

    'in_kind_category' => [
        'building_materials' => 'Building Materials',
        'food' => 'Food',
        'beds' => 'Beds & Bedding',
        'medical' => 'Medical Supplies',
        'furniture' => 'Furniture',
        'clothing' => 'Clothing',
        'farm_inputs' => 'Farm Inputs',
        'poultry' => 'Poultry',
        'services' => 'Professional Services',
        'volunteer_labor' => 'Volunteer Labour',
        'vehicles' => 'Vehicles',
        'office' => 'Office Supplies',
    ],

    'in_kind_status' => [
        'pledged' => 'Promised',
        'received' => 'Received',
        'valued' => 'Valued & Posted',
        'disposed' => 'Disposed',
    ],

    'item_condition' => [
        'new' => 'New',
        'good' => 'Good',
        'fair' => 'Fair',
        'poor' => 'Poor',
    ],

    'grant_status' => [
        'identified' => 'Identified',
        'in_discussion' => 'In Discussion',
        'drafting' => 'Drafting',
        'submitted' => 'Submitted',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
        'active' => 'Active',
        'reporting_due' => 'Reporting Due',
        'closed' => 'Closed',
    ],

    'grant_milestone_type' => [
        'proposal' => 'Proposal',
        'narrative_report' => 'Narrative Report',
        'financial_report' => 'Financial Report',
        'disbursement' => 'Disbursement',
        'compliance' => 'Compliance',
        'other' => 'Other',
    ],

    'donation_status' => [
        'pending' => 'Pending Approval',
        'posted' => 'Posted',
        'reconciled' => 'Reconciled',
        'partially_matched' => 'Partially Matched',
        'unmatched' => 'Unmatched',
        'duplicate_suspected' => 'Duplicate Suspected',
        'refunded' => 'Refunded',
        'voided' => 'Voided',
        'receipted' => 'Receipted',
    ],

    'payment_request_status' => [
        'pending' => 'Pending',
        'success' => 'Success',
        'failed' => 'Failed',
    ],

    'event_status' => [
        'draft' => 'Draft',
        'published' => 'Published',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ],

    'guest_status' => [
        'invited' => 'Invited',
        'confirmed' => 'Confirmed',
        'declined' => 'Declined',
    ],

    'volunteer_status' => [
        'active' => 'Active',
        'inactive' => 'Inactive',
    ],

];
