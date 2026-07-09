<?php

use App\Enum\DonorStatus;
use App\Enum\DonorType;
use App\Enum\Language;
use App\Enum\RecognitionPreference;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('donors', function (Blueprint $table) {
            $table->id();
            $table->string('donor_code')->unique();

            // Integer columns cast to App\Enum — no DB enum() types.
            $table->unsignedTinyInteger('type')->default(DonorType::Individual->value);
            $table->unsignedTinyInteger('status')->default(DonorStatus::NewLead->value);

            $table->string('name');
            $table->string('org_name')->nullable();
            $table->string('salutation')->nullable();
            $table->string('primary_phone')->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->string('country')->default('Tanzania');
            $table->unsignedTinyInteger('language')->default(Language::English->value);
            $table->unsignedTinyInteger('recognition_preference')->default(RecognitionPreference::ShowName->value);

            $table->foreignId('relationship_owner_id')->nullable()->constrained('users')->nullOnDelete();

            $table->boolean('consent_sms')->default(false);
            $table->boolean('consent_whatsapp')->default(false);
            $table->boolean('consent_email')->default(false);
            $table->boolean('consent_newsletter')->default(false);
            $table->boolean('consent_public_recognition')->default(false);

            $table->text('notes')->nullable();

            $table->decimal('lifetime_value', 15, 2)->default(0);
            $table->decimal('total_pledged', 15, 2)->default(0);
            $table->decimal('total_received', 15, 2)->default(0);
            $table->timestamp('first_donation_at')->nullable();
            $table->timestamp('last_donation_at')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('type');
            $table->index('status');
            $table->index('primary_phone');
            $table->index('email');
            $table->index('name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('donors');
    }
};
