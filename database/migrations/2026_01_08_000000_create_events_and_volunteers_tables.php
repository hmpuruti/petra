<?php

use App\Enum\EventStatus;
use App\Enum\GuestStatus;
use App\Enum\VolunteerStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fundraising events (spec 5L) and volunteers (spec 5M). Event income lives
 * on the donation ledger (donations.event_id, Event channel); expenses are
 * tracked per event for the income vs expense report.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedTinyInteger('status')->default(EventStatus::Draft->value);
            $table->boolean('is_ticketed')->default(false);
            $table->decimal('ticket_price', 15, 2)->nullable();
            $table->date('event_date');
            $table->string('venue')->nullable();
            $table->decimal('target_amount', 15, 2)->default(0);
            $table->string('currency', 3)->default('TZS');
            $table->unsignedBigInteger('campaign_id')->nullable();
            $table->foreignId('manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('status');
            $table->index('event_date');
        });

        Schema::create('event_guests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('donor_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->unsignedTinyInteger('status')->default(GuestStatus::Invited->value);
            $table->unsignedSmallInteger('party_size')->default(1);
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamps();

            $table->index(['event_id', 'status']);
        });

        Schema::create('event_expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('description');
            $table->decimal('amount', 15, 2);
            $table->date('spent_at');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('volunteers', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('skills')->nullable();
            $table->string('availability')->nullable();
            $table->string('emergency_contact')->nullable();
            $table->boolean('background_checked')->default(false);
            $table->unsignedTinyInteger('status')->default(VolunteerStatus::Active->value);
            // Volunteer -> donor conversion (spec 5M).
            $table->foreignId('donor_id')->nullable()->constrained()->nullOnDelete();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('status');
        });

        Schema::create('volunteer_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('volunteer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('event_id')->nullable()->constrained()->nullOnDelete();
            $table->string('role_label');
            $table->date('assigned_date');
            $table->decimal('hours', 6, 1)->default(0);
            $table->string('notes')->nullable();
            $table->timestamps();
        });

        // Event income rides on the ledger.
        Schema::table('donations', function (Blueprint $table) {
            $table->unsignedBigInteger('event_id')->nullable()->after('project_id');
            $table->index('event_id');
        });
    }

    public function down(): void
    {
        Schema::table('donations', function (Blueprint $table) {
            $table->dropIndex(['event_id']);
            $table->dropColumn('event_id');
        });
        Schema::dropIfExists('volunteer_assignments');
        Schema::dropIfExists('volunteers');
        Schema::dropIfExists('event_expenses');
        Schema::dropIfExists('event_guests');
        Schema::dropIfExists('events');
    }
};
