<?php

use App\Enum\MatchState;
use App\Enum\MatchType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A (possible) link between a statement line and a Petra record. Targets one
 * of: an existing donation (reconcile it), a donation form awaiting payment
 * (approval creates the donation) or an outstanding pledge (approval creates a
 * donation against it). Maker-checker: proposer != approver.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reconciliation_matches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bank_statement_line_id')->constrained()->cascadeOnDelete();

            $table->foreignId('donation_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('donation_form_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('pledge_id')->nullable()->constrained()->nullOnDelete();

            $table->unsignedTinyInteger('match_type');
            $table->unsignedTinyInteger('confidence')->default(0);
            $table->json('reasons')->nullable();
            $table->unsignedTinyInteger('state')->default(MatchState::Suggested->value);

            $table->foreignId('proposed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('proposed_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('rejected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('rejected_at')->nullable();
            $table->string('note')->nullable();

            $table->timestamps();

            $table->index('state');
            $table->index('bank_statement_line_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reconciliation_matches');
    }
};
