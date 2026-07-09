<?php

use App\Enum\Language;
use App\Enum\ReceiptStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sequential, auditable receipts. A receipt is never deleted — voiding keeps
 * the number in the register with the reason and approver (spec 5G/11).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('receipts', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_no')->unique();

            $table->foreignId('donation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('donor_id')->nullable()->constrained()->nullOnDelete();

            $table->decimal('amount', 15, 2);
            $table->string('currency', 3)->default('TZS');
            $table->unsignedTinyInteger('channel')->nullable();
            $table->string('reference')->nullable();
            $table->unsignedBigInteger('campaign_id')->nullable();
            $table->unsignedBigInteger('fund_id')->nullable();

            $table->unsignedTinyInteger('language')->default(Language::English->value);
            $table->unsignedTinyInteger('status')->default(ReceiptStatus::Issued->value);
            $table->timestamp('issued_at');
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('pdf_path')->nullable();
            $table->json('sent_log')->nullable();

            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('voided_at')->nullable();
            $table->string('void_reason')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index('donation_id');
            $table->index('donor_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('receipts');
    }
};
