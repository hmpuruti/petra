<?php

use App\Enum\BankLineStatus;
use App\Enum\LineDirection;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Individual statement lines. Narration is UNTRUSTED payer-typed text — it is
 * only ever pattern-matched and displayed escaped. dedupe_hash =
 * sha1(bank_ref|txn_date|amount|direction) guards against re-imports.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bank_statement_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bank_statement_import_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('row_no');

            $table->date('txn_date');
            $table->date('value_date')->nullable();
            $table->string('bank_ref')->nullable();
            $table->text('narration')->nullable();
            $table->unsignedTinyInteger('direction')->default(LineDirection::Credit->value);
            $table->decimal('amount', 18, 2);
            $table->decimal('balance', 18, 2)->nullable();

            // Extracted matching keys (from untrusted narration, regex only).
            $table->string('extracted_reference')->nullable();
            $table->string('extracted_phone', 20)->nullable();

            $table->string('dedupe_hash', 40);
            $table->unsignedTinyInteger('status')->default(BankLineStatus::Unmatched->value);
            $table->foreignId('duplicate_of_line_id')->nullable()->constrained('bank_statement_lines')->nullOnDelete();
            $table->foreignId('matched_donation_id')->nullable()->constrained('donations')->nullOnDelete();

            $table->timestamps();

            $table->index('status');
            $table->index('dedupe_hash');
            $table->index('extracted_reference');
            $table->index('txn_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_statement_lines');
    }
};
