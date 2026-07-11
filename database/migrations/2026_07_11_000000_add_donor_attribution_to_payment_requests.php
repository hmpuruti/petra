<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Let a public push carry the payer's typed name and quote a donation-form
 * reference. On settlement the name creates/attributes a donor and the linked
 * form is settled (Matched) — the same attribution the bank-reconciliation path
 * performs, but at the mobile-money seam.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_requests', function (Blueprint $table) {
            // UNTRUSTED payer input — validated on the way in, rendered escaped.
            $table->string('donor_name')->nullable()->after('carrier');
            $table->foreignId('donation_form_id')->nullable()->after('event_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('payment_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('donation_form_id');
            $table->dropColumn('donor_name');
        });
    }
};
