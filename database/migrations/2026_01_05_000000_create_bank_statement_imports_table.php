<?php

use App\Enum\BankImportFormat;
use App\Enum\BankImportStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per uploaded bank statement. Header figures come from the statement;
 * computed_* figures come from re-summing the parsed lines — any disagreement
 * flags the import NeedsReview (spec 5F: imports are preserved, never silently
 * accepted or altered).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bank_statement_imports', function (Blueprint $table) {
            $table->id();
            $table->string('bank')->default('CRDB');
            $table->unsignedTinyInteger('format')->default(BankImportFormat::Pdf->value);
            $table->string('original_filename');
            $table->string('path');

            $table->string('account_no')->nullable();
            $table->string('old_account_no')->nullable();
            $table->string('currency', 3)->default('TZS');
            $table->date('statement_date')->nullable();
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();

            $table->decimal('opening_balance', 18, 2)->nullable();
            $table->decimal('closing_balance', 18, 2)->nullable();
            $table->decimal('total_debit', 18, 2)->nullable();
            $table->decimal('total_credit', 18, 2)->nullable();
            $table->decimal('computed_total_debit', 18, 2)->nullable();
            $table->decimal('computed_total_credit', 18, 2)->nullable();

            $table->unsignedInteger('lines_count')->default(0);
            $table->unsignedInteger('duplicates_count')->default(0);
            $table->unsignedTinyInteger('status')->default(BankImportStatus::Uploaded->value);
            $table->json('validation_issues')->nullable();

            $table->foreignId('imported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_statement_imports');
    }
};
