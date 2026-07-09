<?php

use App\Enum\InKindCategory;
use App\Enum\InKindStatus;
use App\Enum\ItemCondition;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * In-kind gifts (spec 5J). The estimated value requires a second officer's
 * approval (spec 11 finance controls); approval posts an InKind-channel
 * donation to the ledger so campaign/fund/project rollups include it.
 * Photos attach through the polymorphic documents table.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('in_kind_donations', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->foreignId('donor_id')->nullable()->constrained()->nullOnDelete();

            $table->unsignedTinyInteger('category')->default(InKindCategory::Food->value);
            $table->string('item_name');
            $table->text('description')->nullable();
            $table->decimal('quantity', 12, 2)->default(1);
            $table->string('unit', 30)->nullable();
            $table->unsignedTinyInteger('condition')->nullable()->default(ItemCondition::Good->value);

            $table->decimal('estimated_value', 15, 2)->default(0);
            $table->string('currency', 3)->default('TZS');
            $table->foreignId('value_approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('value_approved_at')->nullable();

            $table->date('date_promised')->nullable();
            $table->date('date_received')->nullable();
            $table->string('storage_location')->nullable();

            $table->unsignedBigInteger('campaign_id')->nullable();
            $table->unsignedBigInteger('fund_id')->nullable();
            $table->unsignedBigInteger('project_id')->nullable();
            $table->foreignId('donation_id')->nullable()->constrained()->nullOnDelete();

            $table->unsignedTinyInteger('status')->default(InKindStatus::Pledged->value);
            $table->timestamp('disposed_at')->nullable();
            $table->string('disposal_note')->nullable();
            $table->foreignId('disposed_by')->nullable()->constrained('users')->nullOnDelete();

            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('status');
            $table->index('category');
            $table->index('donor_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('in_kind_donations');
    }
};
