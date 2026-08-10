<?php

use App\Http\Controllers\BankImportController;
use App\Http\Controllers\CampaignController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DonationController;
use App\Http\Controllers\DonationFormController;
use App\Http\Controllers\DonationLedgerController;
use App\Http\Controllers\DonorController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\FundController;
use App\Http\Controllers\GiveController;
use App\Http\Controllers\GiveLinkController;
use App\Http\Controllers\GrantController;
use App\Http\Controllers\InKindDonationController;
use App\Http\Controllers\PledgeController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\PublicTransparencyController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\ReconciliationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VolunteerController;
use App\Http\Controllers\Webhooks\DigiCashWebhookController;
use Illuminate\Support\Facades\Route;

// Public transparency landing page — the only fully open route. Everything it
// renders is aggregate or anonymised; all operational screens stay behind auth.
Route::get('/', [PublicTransparencyController::class, 'index'])->name('home');

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // ── Donors (CRM) ────────────────────────────────────────────────────────
    // Duplicate review + merge must precede the resource {donor} wildcard.
    Route::get('donors/duplicates', [DonorController::class, 'duplicates'])
        ->name('donors.duplicates')
        ->middleware('capability:merge_donors');
    Route::post('donors/merge', [DonorController::class, 'merge'])
        ->name('donors.merge')
        ->middleware('capability:merge_donors');

    // Write routes first so donors/create is not captured by the donors/{donor} wildcard.
    Route::resource('donors', DonorController::class)
        ->only(['create', 'store', 'edit', 'update', 'destroy'])
        ->middleware('capability:manage_donors');
    Route::resource('donors', DonorController::class)->only(['index', 'show']);

    // ── Digital donation form ────────────────────────────────────────────────
    Route::resource('donation-forms', DonationFormController::class)
        ->only(['create', 'store'])
        ->middleware('capability:manage_donors');
    Route::resource('donation-forms', DonationFormController::class)->only(['index', 'show']);

    // ── Pledges ──────────────────────────────────────────────────────────────
    // Aging report + write routes precede the pledges/{pledge} wildcard.
    Route::get('pledges/aging', [PledgeController::class, 'aging'])->name('pledges.aging');
    Route::resource('pledges', PledgeController::class)
        ->only(['create', 'store', 'edit', 'update', 'destroy'])
        ->middleware('capability:manage_pledges');
    Route::post('pledges/{pledge}/confirm', [PledgeController::class, 'confirm'])
        ->name('pledges.confirm')
        ->middleware('capability:manage_pledges');
    Route::post('pledges/{pledge}/write-off', [PledgeController::class, 'writeOff'])
        ->name('pledges.write-off')
        ->middleware('capability:manage_pledges');
    Route::resource('pledges', PledgeController::class)->only(['index', 'show']);

    // ── Donation ledger (maker-checker) ─────────────────────────────────────
    Route::resource('donations', DonationController::class)
        ->only(['create', 'store'])
        ->middleware('capability:record_donations');
    Route::post('donations/{donation}/approve', [DonationController::class, 'approve'])
        ->name('donations.approve')
        ->middleware('capability:approve_donations');
    Route::post('donations/{donation}/void', [DonationController::class, 'void'])
        ->name('donations.void')
        ->middleware('capability:void_donations');
    Route::resource('donations', DonationController::class)->only(['index', 'show']);
    Route::get('donations-ledger', [DonationLedgerController::class, 'index'])
        ->name('donations.ledger')
        ->middleware('capability:view_reports');

    // ── Campaigns & funds ────────────────────────────────────────────────────
    Route::resource('campaigns', CampaignController::class)
        ->only(['create', 'store', 'edit', 'update', 'destroy'])
        ->middleware('capability:manage_campaigns');
    Route::resource('campaigns', CampaignController::class)->only(['index', 'show']);
    Route::get('give-qr/campaign/{campaign}', [GiveLinkController::class, 'campaign'])
        ->name('give-qr.campaign')
        ->middleware('capability:send_comms');
    Route::get('give-qr/event/{event}', [GiveLinkController::class, 'event'])
        ->name('give-qr.event')
        ->middleware('capability:send_comms');

    Route::get('funds', [FundController::class, 'index'])->name('funds.index');
    Route::resource('funds', FundController::class)
        ->only(['store', 'update', 'destroy'])
        ->middleware('capability:manage_campaigns');

    // ── Projects ─────────────────────────────────────────────────────────────
    Route::resource('projects', ProjectController::class)
        ->only(['create', 'store', 'edit', 'update', 'destroy'])
        ->middleware('capability:manage_projects');
    Route::post('projects/{project}/milestone', [ProjectController::class, 'updateMilestone'])
        ->name('projects.milestone')
        ->middleware('capability:manage_projects');
    Route::resource('projects', ProjectController::class)->only(['index', 'show']);

    // ── Receipts ─────────────────────────────────────────────────────────────
    Route::post('donations/{donation}/receipt', [ReceiptController::class, 'issue'])
        ->name('donations.receipt')
        ->middleware('capability:issue_receipts');
    Route::post('receipts/{receipt}/void', [ReceiptController::class, 'void'])
        ->name('receipts.void')
        ->middleware('capability:void_receipts');
    Route::post('receipts/{receipt}/record-send', [ReceiptController::class, 'recordSend'])
        ->name('receipts.record-send')
        ->middleware('capability:issue_receipts');
    Route::get('receipts', [ReceiptController::class, 'index'])->name('receipts.index');
    Route::get('receipts/{receipt}', [ReceiptController::class, 'show'])->name('receipts.show');
    Route::get('receipts/{receipt}/print', [ReceiptController::class, 'print'])
        ->name('receipts.print')
        ->middleware('capability:view_reports');

    // ── Bank statement imports ───────────────────────────────────────────────
    Route::resource('bank-imports', BankImportController::class)
        ->only(['create', 'store'])
        ->middleware('capability:import_bank');
    Route::resource('bank-imports', BankImportController::class)->only(['index', 'show']);
    Route::post('bank-imports/{bankImport}/post-lines', [BankImportController::class, 'postLines'])
        ->name('bank-imports.post-lines')
        ->middleware('capability:reconcile');

    // ── Reconciliation queue (maker-checker) ─────────────────────────────────
    Route::get('reconciliation', [ReconciliationController::class, 'index'])->name('reconciliation.index');
    Route::post('reconciliation/lines/{line}/propose', [ReconciliationController::class, 'propose'])
        ->name('reconciliation.propose')
        ->middleware('capability:reconcile');
    Route::post('reconciliation/lines/{line}/ignore', [ReconciliationController::class, 'ignore'])
        ->name('reconciliation.ignore')
        ->middleware('capability:reconcile');
    Route::post('reconciliation/lines/{line}/anonymous', [ReconciliationController::class, 'markAnonymous'])
        ->name('reconciliation.anonymous')
        ->middleware('capability:reconcile');
    Route::post('reconciliation/matches/{match}/approve', [ReconciliationController::class, 'approve'])
        ->name('reconciliation.approve')
        ->middleware('capability:approve_reconciliation');
    Route::post('reconciliation/matches/{match}/reject', [ReconciliationController::class, 'reject'])
        ->name('reconciliation.reject')
        ->middleware('capability:approve_reconciliation');

    // ── In-kind donations ────────────────────────────────────────────────────
    Route::resource('in-kind', InKindDonationController::class)
        ->only(['create', 'store'])
        ->parameters(['in-kind' => 'inKind'])
        ->middleware('capability:record_donations');
    Route::post('in-kind/{inKind}/receive', [InKindDonationController::class, 'receive'])
        ->name('in-kind.receive')
        ->middleware('capability:record_donations');
    Route::post('in-kind/{inKind}/approve-value', [InKindDonationController::class, 'approveValue'])
        ->name('in-kind.approve-value')
        ->middleware('capability:approve_donations');
    Route::post('in-kind/{inKind}/dispose', [InKindDonationController::class, 'dispose'])
        ->name('in-kind.dispose')
        ->middleware('capability:record_donations');
    Route::resource('in-kind', InKindDonationController::class)
        ->only(['index', 'show'])
        ->parameters(['in-kind' => 'inKind']);

    // ── Grants (writes ride on manage_campaigns for the MVP) ────────────────
    Route::resource('grants', GrantController::class)
        ->only(['create', 'store', 'edit', 'update', 'destroy'])
        ->middleware('capability:manage_campaigns');
    Route::post('grants/{grant}/status', [GrantController::class, 'updateStatus'])
        ->name('grants.status')
        ->middleware('capability:manage_campaigns');
    Route::post('grants/{grant}/milestones', [GrantController::class, 'storeMilestone'])
        ->name('grants.milestones.store')
        ->middleware('capability:manage_campaigns');
    // Completing a disbursement posts money -> requires the record capability.
    Route::post('grant-milestones/{milestone}/complete', [GrantController::class, 'completeMilestone'])
        ->name('grants.milestones.complete')
        ->middleware('capability:record_donations');
    Route::resource('grants', GrantController::class)->only(['index', 'show']);

    // ── Events (coordination writes ride on manage_tasks) ───────────────────
    Route::resource('events', EventController::class)
        ->only(['create', 'store', 'edit', 'update', 'destroy'])
        ->middleware('capability:manage_tasks');
    Route::post('events/{event}/guests', [EventController::class, 'storeGuest'])
        ->name('events.guests.store')
        ->middleware('capability:manage_tasks');
    Route::post('event-guests/{guest}/status', [EventController::class, 'updateGuestStatus'])
        ->name('events.guests.status')
        ->middleware('capability:manage_tasks');
    Route::post('event-guests/{guest}/check-in', [EventController::class, 'checkInGuest'])
        ->name('events.guests.check-in')
        ->middleware('capability:manage_tasks');
    Route::post('events/{event}/expenses', [EventController::class, 'storeExpense'])
        ->name('events.expenses.store')
        ->middleware('capability:manage_tasks');
    Route::resource('events', EventController::class)->only(['index', 'show']);

    // ── Volunteers ───────────────────────────────────────────────────────────
    Route::resource('volunteers', VolunteerController::class)
        ->only(['create', 'store', 'edit', 'update', 'destroy'])
        ->middleware('capability:manage_tasks');
    Route::post('volunteers/{volunteer}/assignments', [VolunteerController::class, 'storeAssignment'])
        ->name('volunteers.assignments.store')
        ->middleware('capability:manage_tasks');
    Route::post('volunteers/{volunteer}/convert', [VolunteerController::class, 'convertToDonor'])
        ->name('volunteers.convert')
        ->middleware('capability:manage_donors');
    Route::resource('volunteers', VolunteerController::class)->only(['index', 'show']);

    // ── Reports (CSV exports are audit-logged) ──────────────────────────────
    Route::get('reports', [ReportController::class, 'index'])
        ->name('reports.index')
        ->middleware('capability:view_reports');
    Route::get('reports/{report}/export', [ReportController::class, 'export'])
        ->name('reports.export')
        ->middleware('capability:export_reports');

    // Administration
    Route::resource('users', UserController::class)
        ->only(['index', 'store', 'update', 'destroy'])
        ->middleware('capability:manage_users');
});

// Public mobile-money giving: signed link/QR -> phone push -> polling. Sandbox-gated
// via config('services.digicash.enabled'); never initiates live payments unconfigured.
Route::middleware(['signed', 'throttle:give'])->group(function () {
    Route::get('give', [GiveController::class, 'show'])->name('give.show');
    Route::post('give', [GiveController::class, 'push'])->name('give.push');
});
Route::get('give/status/{paymentRequest:reference}', [GiveController::class, 'status'])
    ->name('give.status')
    ->middleware(['signed', 'throttle:give-status']);

// Gateway webhook: treated as a trigger only; settlement re-verifies with the gateway.
Route::post('webhooks/digicash', DigiCashWebhookController::class)->name('webhooks.digicash')->middleware('throttle:webhook');

// Public, signed big-screen view for fundraising events (no auth; link is generated in-app).
Route::get('events/{event}/live', [EventController::class, 'live'])
    ->name('events.live')
    ->middleware('signed');
