<?php

/*
|--------------------------------------------------------------------------
| Bank statement import strings (English)
|--------------------------------------------------------------------------
*/

return [

    'title' => 'Bank Imports',
    'singular' => 'Bank Import',
    'index_subtitle' => 'Uploaded CRDB statements — parsed, validated and preserved exactly as received.',
    'create_title' => 'Upload Statement',
    'create_help' => 'Upload a CRDB bank statement PDF. The statement is parsed, every line is validated against the running balance, and duplicates from earlier imports are flagged automatically.',
    'empty' => 'No statements imported yet.',

    'banks' => [
        'crdb' => 'CRDB',
        'mpesa' => 'M-Pesa',
    ],

    // Source channel a statement line arrived through (M-Pesa exports).
    'channels' => [
        'mpesa' => 'M-Pesa',
        'tips' => 'TIPS',
        'paybill' => 'Pay Bill',
        'internal' => 'Internal',
    ],

    'fields' => [
        'bank' => 'Bank',
        'file' => 'Statement file (PDF)',
        'bank_help' => 'Which bank issued this statement.',
        'filename' => 'File',
        'account_no' => 'Account',
        'period' => 'Period',
        'statement_date' => 'Statement date',
        'opening_balance' => 'Opening balance',
        'closing_balance' => 'Closing balance',
        'total_debit' => 'Total debit',
        'total_credit' => 'Total credit',
        'computed' => 'computed',
        'lines' => 'Lines',
        'duplicates' => 'Duplicates',
        'imported_by' => 'Imported by',
    ],

    'validation' => [
        'title' => 'Validation',
        'passed' => 'All checks passed — header totals, running balance and closing balance all reconcile.',
        'issues_title' => 'This import needs review',
    ],

    'lines' => [
        'title' => 'Statement lines',
        'row' => '#',
        'date' => 'Date',
        'reference' => 'Bank ref',
        'narration' => 'Narration',
        'amount' => 'Amount',
        'balance' => 'Balance',
        'extracted' => 'Detected keys',
        'duplicate_of' => 'Duplicate of an earlier import',
    ],

    'flash' => [
        'processed' => 'Statement imported — :count lines parsed and validated.',
        'needs_review' => 'Statement imported with validation issues — please review before reconciling.',
        'failed' => 'The statement could not be parsed.',
        'posted' => ':posted credit lines posted to reconciliation · :skipped ignored.',
    ],

    'post' => [
        'column' => 'Post',
        'summary' => ':posting of :total credit lines will post · :skipped skipped',
        'action' => 'Post lines',
    ],
];
