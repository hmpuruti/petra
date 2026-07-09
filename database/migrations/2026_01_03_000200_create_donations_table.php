<?php

use App\Enum\DonationStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The donation ledger. Donations are never hard-deleted; corrections happen via
 * void / reversal with a reason and approval, all captured in the audit trail.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('donations', function (Blueprint $table) {
            $table->id();
            $table->string('donation_code')->unique();

            $table->foreignId('donor_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('pledge_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('pledge_schedule_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('donation_form_id')->nullable()->constrained()->nullOnDelete();

            $table->decimal('amount', 15, 2);
            $table->string('currency', 3)->default('TZS');
            $table->unsignedTinyInteger('channel');
            $table->string('reference')->nullable();          // PETRA ref quoted by donor
            $table->string('external_txn_id')->nullable();    // M-Pesa / bank reference
            $table->date('paid_at')->nullable();
            $table->timestamp('recorded_at')->nullable();

            $table->unsignedBigInteger('campaign_id')->nullable();
            $table->unsignedBigInteger('fund_id')->nullable();
            $table->boolean('is_restricted')->default(false);
            $table->unsignedBigInteger('receipt_id')->nullable();

            $table->unsignedTinyInteger('status')->default(DonationStatus::Pending->value);
            $table->string('evidence_path')->nullable();

            // Maker-checker
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('voided_at')->nullable();
            $table->string('void_reason')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('donor_id');
            $table->index('pledge_id');
            $table->index('status');
            $table->index('channel');
            $table->index('reference');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('donations');
    }
};
