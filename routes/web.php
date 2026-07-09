<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DonationFormController;
use App\Http\Controllers\DonorController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', fn () => Inertia::render('Welcome', [
    'canLogin' => Route::has('login'),
    'canRegister' => Route::has('register'),
    'laravelVersion' => Application::VERSION,
    'phpVersion' => PHP_VERSION,
]))->name('home');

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
});
