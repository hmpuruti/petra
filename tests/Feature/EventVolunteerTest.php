<?php

namespace Tests\Feature;

use App\Enum\DonationChannel;
use App\Enum\GuestStatus;
use App\Enum\Role;
use App\Models\Donor;
use App\Models\Event;
use App\Models\User;
use App\Models\Volunteer;
use App\Services\DonationService;
use App\Services\ReferenceGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventVolunteerTest extends TestCase
{
    use RefreshDatabase;

    protected function user(Role $role): User
    {
        return User::factory()->create([
            'role' => $role,
            'is_super_admin' => false,
            'email_verified_at' => now(),
        ]);
    }

    protected function makeEvent(User $by): Event
    {
        return Event::create([
            'code' => sprintf('PETRA-EV-%04d', app(ReferenceGenerator::class)->nextNumber('PETRA-EV', null)),
            'name' => 'Test Dinner',
            'event_date' => now()->addWeek()->toDateString(),
            'created_by' => $by->id,
        ]);
    }

    public function test_fundraiser_creates_event_and_manages_guests(): void
    {
        $fr = $this->user(Role::FundraisingOfficer);

        $this->actingAs($fr)
            ->post(route('events.store'), [
                'name' => 'Harvest Lunch',
                'event_date' => now()->addMonth()->toDateString(),
                'is_ticketed' => false,
                'target_amount' => 2_000_000,
            ])
            ->assertRedirect();

        $event = Event::first();
        $this->assertMatchesRegularExpression('/^PETRA-EV-\d{4}$/', $event->code);

        // Add + RSVP + check in a guest.
        $this->actingAs($fr)->post(route('events.guests.store', $event), [
            'name' => 'Asha Guest', 'party_size' => 2,
        ])->assertRedirect();

        $guest = $event->guests()->first();
        $this->assertSame(GuestStatus::Invited, $guest->status);

        $this->actingAs($fr)->post(route('events.guests.status', $guest), [
            'status' => GuestStatus::Confirmed->value,
        ]);
        $this->assertSame(GuestStatus::Confirmed, $guest->fresh()->status);

        $this->actingAs($fr)->post(route('events.guests.check-in', $guest));
        $this->assertNotNull($guest->fresh()->checked_in_at);
    }

    public function test_event_income_and_expenses_report(): void
    {
        $fr = $this->user(Role::FundraisingOfficer);
        $finance = $this->user(Role::FinanceOfficer);
        $event = $this->makeEvent($fr);

        // Expense via endpoint.
        $this->actingAs($fr)->post(route('events.expenses.store', $event), [
            'description' => 'Catering', 'amount' => 300_000, 'spent_at' => now()->toDateString(),
        ])->assertRedirect();

        // Income via the ledger with event allocation.
        app(DonationService::class)->record([
            'donor_id' => Donor::factory()->create()->id,
            'amount' => 750_000,
            'currency' => 'TZS',
            'channel' => DonationChannel::Event->value,
            'event_id' => $event->id,
        ], $finance);

        $event->refresh();
        $this->assertEquals(750_000, $event->totalIncome());
        $this->assertEquals(300_000, $event->totalExpenses());
    }

    public function test_volunteer_lifecycle_and_donor_conversion(): void
    {
        $fr = $this->user(Role::FundraisingOfficer);

        $this->actingAs($fr)
            ->post(route('volunteers.store'), [
                'name' => 'Neema Volunteer',
                'phone' => '255786000111',
                'skills' => 'Nursing',
            ])
            ->assertRedirect();

        $volunteer = Volunteer::first();
        $this->assertMatchesRegularExpression('/^PETRA-VL-\d{4}$/', $volunteer->code);

        // Assignment with hours.
        $event = $this->makeEvent($fr);
        $this->actingAs($fr)->post(route('volunteers.assignments.store', $volunteer), [
            'event_id' => $event->id,
            'role_label' => 'Setup',
            'assigned_date' => now()->toDateString(),
            'hours' => 5.5,
        ])->assertRedirect();
        $this->assertEquals(5.5, $volunteer->totalHours());

        // Convert to donor (needs manage_donors -> FR has it).
        $this->actingAs($fr)->post(route('volunteers.convert', $volunteer))->assertRedirect();

        $volunteer->refresh();
        $this->assertNotNull($volunteer->donor_id);
        $this->assertSame('Neema Volunteer', $volunteer->donor->name);
        $this->assertSame('255786000111', $volunteer->donor->primary_phone);

        // Second conversion is rejected.
        $this->actingAs($fr)->post(route('volunteers.convert', $volunteer));
        $this->assertSame(1, Donor::count());
    }

    public function test_capability_gates(): void
    {
        // Finance cannot create events (coordination = manage_tasks).
        $this->actingAs($this->user(Role::FinanceOfficer))
            ->get(route('events.create'))
            ->assertForbidden();

        // Volunteer Coordinator CAN manage events + volunteers.
        $this->actingAs($this->user(Role::VolunteerCoordinator))
            ->get(route('events.create'))
            ->assertOk();

        // But VC cannot convert to donor (manage_donors).
        $fr = $this->user(Role::FundraisingOfficer);
        $this->actingAs($fr)->post(route('volunteers.store'), ['name' => 'V']);
        $volunteer = Volunteer::first();

        $this->actingAs($this->user(Role::VolunteerCoordinator))
            ->post(route('volunteers.convert', $volunteer))
            ->assertForbidden();

        // Auditor reads both registers.
        $this->actingAs($this->user(Role::BoardAuditor))->get(route('events.index'))->assertOk();
        $this->actingAs($this->user(Role::BoardAuditor))->get(route('volunteers.index'))->assertOk();
    }
}
