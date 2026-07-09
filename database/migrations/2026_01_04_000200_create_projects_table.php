<?php

use App\Enum\ProjectMilestone;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->text('description')->nullable();

            $table->decimal('budget', 15, 2)->default(0);
            $table->decimal('funded', 15, 2)->default(0);
            $table->decimal('spent', 15, 2)->default(0);
            $table->decimal('committed', 15, 2)->default(0);

            $table->unsignedTinyInteger('milestone')->default(ProjectMilestone::Planning->value);
            $table->foreignId('manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('campaign_id');
            $table->index('milestone');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
