<?php

use App\Enum\CampaignStatus;
use App\Enum\CampaignType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campaigns', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->unsignedTinyInteger('type')->default(CampaignType::General->value);
            $table->unsignedTinyInteger('status')->default(CampaignStatus::Draft->value);

            $table->decimal('target_amount', 15, 2)->default(0);
            $table->string('currency', 3)->default('TZS');
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->boolean('is_public')->default(false);
            $table->boolean('is_restricted')->default(false);

            $table->foreignId('fund_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('manager_id')->nullable()->constrained('users')->nullOnDelete();

            // Cached rollups, refreshed whenever the ledger changes.
            $table->decimal('total_pledged', 15, 2)->default(0);
            $table->decimal('total_received', 15, 2)->default(0);

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('type');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campaigns');
    }
};
