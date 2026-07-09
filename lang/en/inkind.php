<?php

/*
|--------------------------------------------------------------------------
| In-kind donation strings (English)
|--------------------------------------------------------------------------
*/

return [

    'title' => 'In-kind Gifts',
    'singular' => 'In-kind Gift',
    'index_subtitle' => 'Goods and services donated to the centre — from promise to valuation to use.',
    'create_title' => 'Record In-kind Gift',
    'empty' => 'No in-kind gifts recorded yet.',

    'fields' => [
        'code' => 'Code',
        'donor' => 'Donor',
        'category' => 'Category',
        'item_name' => 'Item',
        'description' => 'Description',
        'quantity' => 'Quantity',
        'unit' => 'Unit',
        'unit_placeholder' => 'e.g. bags, pieces, hours',
        'condition' => 'Condition',
        'estimated_value' => 'Estimated value',
        'date_promised' => 'Promised',
        'date_received' => 'Received',
        'storage_location' => 'Storage location',
        'campaign' => 'Campaign',
        'fund' => 'Fund',
        'project' => 'Project',
        'notes' => 'Notes',
        'ledger_entry' => 'Ledger entry',
    ],

    'valuation' => [
        'title' => 'Valuation',
        'pending_notice' => 'The estimated value needs approval by a second officer before this gift is posted to the ledger.',
        'own_entry_notice' => 'You recorded this gift — a different officer must approve its value.',
        'approve' => 'Approve value & post to ledger',
        'approved_by' => 'Value approved by',
    ],

    'actions' => [
        'receive' => 'Mark as received',
        'dispose' => 'Record disposal',
        'disposal_note' => 'What happened to the goods?',
        'disposal_placeholder' => 'e.g. Distributed to residents, consumed in kitchen…',
    ],

    'disposal' => [
        'title' => 'Disposal',
        'disposed_at' => 'Disposed',
    ],

    'errors' => [
        'not_pledged' => 'Only promised gifts can be marked as received.',
        'not_received' => 'The gift must be received before its value can be approved.',
        'not_valued' => 'Only valued gifts can be disposed of.',
        'self_approve' => 'You recorded this gift — a different officer must approve its value.',
        'no_value' => 'Set an estimated value before approval.',
    ],

    'flash' => [
        'created' => 'In-kind gift :code recorded.',
        'received' => 'Gift marked as received.',
        'valued' => 'Value approved — the gift is now on the donation ledger.',
        'disposed' => 'Disposal recorded.',
    ],
];
