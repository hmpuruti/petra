<?php

namespace Tests\Feature;

use App\Enum\DonationStatus;
use App\Enum\PledgeStatus;
use App\Enum\Role;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\Pledge;
use App\Models\User;
use App\Support\ActivityFeed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class ActivityLogTest extends TestCase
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

    public function test_pledge_show_activities_are_scoped_to_that_pledge_and_ordered_latest_first(): void
    {
        $donor = Donor::factory()->create();

        $target = Pledge::factory()->create(['donor_id' => $donor->id, 'pledge_ref' => 'PETRA-PL-TARGET']);
        $other = Pledge::factory()->create(['donor_id' => $donor->id, 'pledge_ref' => 'PETRA-PL-OTHER']);

        // Two distinct changes on the target so we can assert latest-first order.
        $target->update(['status' => PledgeStatus::PartiallyPaid->value]);
        $target->update(['amount' => 999_999]);

        // A change on the other pledge — must never appear in the target's feed.
        $other->update(['status' => PledgeStatus::Cancelled->value]);

        $this->actingAs($this->user(Role::FinanceOfficer))
            ->get(route('pledges.show', $target))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Pledges/Show')
                // The target's own trail: one `created` entry plus the two updates.
                // The other pledge's activity is absent (it would push total higher).
                ->has('activities.entries', 3)
                ->where('activities.total', 3)
                // Latest-first: the amount change was logged after the status change.
                ->where('activities.entries.0.changes.0.field', 'amount')
                ->where('activities.entries.1.changes.0.field', 'status'));
    }

    public function test_approving_a_donation_surfaces_an_update_entry_with_the_status_change(): void
    {
        $creator = $this->user(Role::DataEntryOfficer);
        $checker = $this->user(Role::ExecutiveDirector);

        $donation = Donation::factory()->create([
            'status' => DonationStatus::Pending->value,
            'created_by' => $creator->id,
        ]);

        $this->actingAs($checker)
            ->post(route('donations.approve', $donation))
            ->assertRedirect();

        $this->actingAs($checker)
            ->get(route('donations.show', $donation))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Donations/Show')
                // Among the entries there is an `updated` event carrying the
                // Pending → Posted status change.
                ->where('activities.entries', fn ($entries) => collect($entries)->contains(
                    fn ($entry) => $entry['event'] === 'updated'
                        && collect($entry['changes'])->contains(
                            fn ($change) => $change['field'] === 'status'
                                && $change['old'] === DonationStatus::Pending->value
                                && $change['new'] === DonationStatus::Posted->value,
                        ),
                )));
    }

    public function test_presenter_strips_sensitive_keys_from_the_change_diff(): void
    {
        $user = $this->user(Role::FinanceOfficer);

        // Craft a subject activity carrying sensitive + safe properties.
        activity()
            ->performedOn($user)
            ->withProperties([
                'attributes' => [
                    'name' => 'New Name',
                    'password' => 'super-secret',
                    'remember_token' => 'abc123',
                    'two_factor_secret' => 'totp',
                    'api_token' => 'tok_live_xyz',
                ],
                'old' => [
                    'name' => 'Old Name',
                    'password' => 'old-secret',
                ],
            ])
            ->event('updated')
            ->log('updated');

        $feed = ActivityFeed::for($user);

        // Locate the crafted entry (creating the user itself logged a `created`
        // entry — we only care about the one carrying the sensitive properties).
        $entry = collect($feed['entries'])
            ->first(fn ($e) => collect($e['changes'])->contains(
                fn ($c) => $c['field'] === 'name' && $c['new'] === 'New Name',
            ));

        $this->assertNotNull($entry, 'Expected the crafted activity entry to be present.');
        $changes = collect($entry['changes']);

        // The safe field survives...
        $this->assertTrue($changes->contains(fn ($c) => $c['field'] === 'name'));

        // ...and every sensitive key is stripped.
        foreach (['password', 'remember_token', 'two_factor_secret', 'api_token'] as $sensitive) {
            $this->assertFalse(
                $changes->contains(fn ($c) => $c['field'] === $sensitive),
                "Sensitive field [{$sensitive}] must not appear in the diff.",
            );
        }
    }
}
