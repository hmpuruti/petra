<?php

use App\Enum\GrantStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grants', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('title');
            $table->string('funder_name');
            // Institutional funders can also exist in the donor CRM.
            $table->foreignId('donor_id')->nullable()->constrained()->nullOnDelete();

            $table->unsignedTinyInteger('status')->default(GrantStatus::Identified->value);
            $table->decimal('amount_requested', 15, 2)->default(0);
            $table->decimal('amount_awarded', 15, 2)->default(0);
            $table->string('currency', 3)->default('TZS');

            $table->unsignedBigInteger('fund_id')->nullable();
            $table->unsignedBigInteger('campaign_id')->nullable();

            $table->date('submission_deadline')->nullable();
            $table->date('decision_date')->nullable();
            $table->date('agreement_signed_at')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();

            $table->text('purpose')->nullable();
            $table->text('compliance_notes')->nullable();
            $table->foreignId('manager_id')->nullable()->constrained('users')->nullOnDelete();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('status');
        });

        Schema::create('grant_milestones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grant_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('type');
            $table->string('title');
            $table->date('due_date');
            $table->decimal('amount', 15, 2)->nullable(); // disbursement milestones
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('donation_id')->nullable()->constrained()->nullOnDelete();
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->index(['grant_id', 'due_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grant_milestones');
        Schema::dropIfExists('grants');
    }
};
