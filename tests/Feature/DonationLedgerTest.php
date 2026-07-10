<?php

namespace Tests\Feature;

use App\Enum\DonationChannel;
use App\Enum\DonationStatus;
use App\Enum\Role;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DonationLedgerTest extends TestCase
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

    public function test_ledger_renders_with_cumulative_running_balance(): void
    {
        $donor = Donor::factory()->create();

        // Three effective gifts in a known date order + one voided (must be excluded).
        Donation::factory()->create([
            'donor_id' => $donor->id, 'amount' => 100_000,
            'status' => DonationStatus::Posted->value,
            'paid_at' => now()->subDays(3)->toDateString(),
        ]);
        Donation::factory()->create([
            'donor_id' => $donor->id, 'amount' => 250_000,
            'status' => DonationStatus::Reconciled->value,
            'paid_at' => now()->subDays(2)->toDateString(),
        ]);
        Donation::factory()->create([
            'donor_id' => $donor->id, 'amount' => 400_000,
            'status' => DonationStatus::Posted->value,
            'paid_at' => now()->subDay()->toDateString(),
        ]);
        Donation::factory()->create([
            'donor_id' => $donor->id, 'amount' => 999_999,
            'status' => DonationStatus::Voided->value,
            'paid_at' => now()->toDateString(),
        ]);

        $this->actingAs($this->user(Role::FinanceOfficer))
            ->get(route('donations.ledger'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Donations/Ledger')
                ->has('donations.data', 3)
                // Running balance accumulates in donation-date order.
                ->where('donations.data.0.running_balance', fn ($v) => (float) $v === 100_000.0)
                ->where('donations.data.1.running_balance', fn ($v) => (float) $v === 350_000.0)
                ->where('donations.data.2.running_balance', fn ($v) => (float) $v === 750_000.0));
    }

    public function test_running_balance_carries_across_pages(): void
    {
        // 30 gifts of 1,000 each → page 1 (25 rows) ends at 25,000; page 2's
        // first row opens on top of that at 26,000.
        Donation::factory()->count(30)->sequence(
            fn ($sequence) => [
                'donation_code' => 'PETRA-DN-'.str_pad((string) (900_000 + $sequence->index), 6, '0', STR_PAD_LEFT),
                'amount' => 1_000,
                'status' => DonationStatus::Posted->value,
                'paid_at' => now()->subDays(40 - $sequence->index)->toDateString(),
            ],
        )->create();

        $this->actingAs($this->user(Role::FinanceOfficer))
            ->get(route('donations.ledger', ['page' => 2]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Donations/Ledger')
                ->has('donations.data', 5)
                ->where('donations.data.0.running_balance', fn ($v) => (float) $v === 26_000.0)
                ->where('donations.data.4.running_balance', fn ($v) => (float) $v === 30_000.0));
    }

    public function test_csv_export_streams_filtered_set_with_header(): void
    {
        Donation::factory()->create([
            'donation_code' => 'PETRA-DN-654321',
            'amount' => 321_000,
            'channel' => DonationChannel::Mpesa->value,
            'status' => DonationStatus::Posted->value,
            'paid_at' => now()->toDateString(),
        ]);
        // Voided gift must not appear in the export.
        Donation::factory()->create([
            'donation_code' => 'PETRA-DN-000000',
            'amount' => 111_111,
            'status' => DonationStatus::Voided->value,
            'paid_at' => now()->toDateString(),
        ]);

        $response = $this->actingAs($this->user(Role::FinanceOfficer))
            ->get(route('donations.ledger', ['export' => 'csv']));

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $csv = $response->streamedContent();
        $lines = array_values(array_filter(explode("\n", trim($csv))));

        // Header row present.
        $this->assertStringContainsString('Running balance', $lines[0]);
        // Effective gift present, running balance equals its amount as the only row.
        $this->assertStringContainsString('PETRA-DN-654321', $csv);
        $this->assertStringContainsString('321000.00', $csv);
        // Voided gift excluded.
        $this->assertStringNotContainsString('PETRA-DN-000000', $csv);
    }

    public function test_channel_filter_narrows_the_ledger(): void
    {
        Donation::factory()->create([
            'amount' => 50_000, 'channel' => DonationChannel::Mpesa->value,
            'status' => DonationStatus::Posted->value, 'paid_at' => now()->toDateString(),
        ]);
        Donation::factory()->create([
            'amount' => 70_000, 'channel' => DonationChannel::Cash->value,
            'status' => DonationStatus::Posted->value, 'paid_at' => now()->toDateString(),
        ]);

        $this->actingAs($this->user(Role::FinanceOfficer))
            ->get(route('donations.ledger', ['channel' => DonationChannel::Mpesa->value]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('donations.data', 1)
                ->where('donations.data.0.amount', fn ($v) => (float) $v === 50_000.0));
    }
}
