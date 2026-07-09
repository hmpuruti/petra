<?php

use App\Enum\DonationChannel;
use App\Enum\DonationFormStatus;
use App\Enum\DonationPurpose;
use App\Enum\RecognitionPreference;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The digital (and printable) donation form. On submit it mints the donor-facing
 * PETRA-YYYY-NNNNNN reference the donor quotes when paying — the anchor for bank
 * and M-Pesa matching. campaign_id / fund_id are nullable and gain FKs in the
 * campaigns module (Sprint 3).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('donation_forms', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();

            $table->foreignId('donor_id')->nullable()->constrained()->nullOnDelete();
            $table->string('donor_name');
            $table->string('phone')->nullable();
            $table->string('email')->nullable();

            $table->decimal('amount', 15, 2);
            $table->string('currency', 3)->default('TZS');
            $table->unsignedTinyInteger('purpose')->default(DonationPurpose::General->value);
            $table->boolean('is_pledge')->default(false);
            $table->unsignedTinyInteger('payment_method')->nullable();
            $table->unsignedTinyInteger('recognition_preference')->default(RecognitionPreference::ShowName->value);
            $table->boolean('consent')->default(false);
            $table->string('dedication')->nullable();
            $table->string('proof_path')->nullable();

            $table->unsignedTinyInteger('status')->default(DonationFormStatus::Submitted->value);

            // FKs added in Sprint 3 when campaigns/funds exist.
            $table->unsignedBigInteger('campaign_id')->nullable();
            $table->unsignedBigInteger('fund_id')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('reference');
            $table->index('status');
            $table->index('donor_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('donation_forms');
    }
};
