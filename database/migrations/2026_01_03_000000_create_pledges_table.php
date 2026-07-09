<?php

use App\Enum\PledgeStatus;
use App\Enum\PledgeType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pledges', function (Blueprint $table) {
            $table->id();
            $table->string('pledge_ref')->unique();

            $table->foreignId('donor_id')->constrained()->cascadeOnDelete();
            // FKs added in Sprint 3 when campaigns/funds exist.
            $table->unsignedBigInteger('campaign_id')->nullable();
            $table->unsignedBigInteger('fund_id')->nullable();
            $table->foreignId('donation_form_id')->nullable()->constrained()->nullOnDelete();

            $table->unsignedTinyInteger('type')->default(PledgeType::OneTime->value);
            $table->unsignedTinyInteger('status')->default(PledgeStatus::Draft->value);

            $table->decimal('amount', 15, 2);
            $table->string('currency', 3)->default('TZS');
            $table->date('pledged_date');
            $table->date('expected_date')->nullable();
            $table->unsignedTinyInteger('payment_method')->nullable();

            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reminder_pref')->nullable();
            $table->text('notes')->nullable();

            $table->decimal('amount_paid', 15, 2)->default(0);
            $table->decimal('balance', 15, 2)->default(0);

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('donor_id');
            $table->index('status');
            $table->index('expected_date');
            $table->index('assigned_to');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pledges');
    }
};
