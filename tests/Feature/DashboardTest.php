<?php

namespace Tests\Feature;

use App\Enum\DonationStatus;
use App\Enum\Role;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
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

    public function test_dashboard_loads_for_finance_officer(): void
    {
        $this->actingAs($this->user(Role::FinanceOfficer))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Dashboard')
                ->has('stats')
                ->has('trend.categories')
                ->has('trend.totals')
                ->where('range', 'fy')
                ->has('latestEntries')
            );
    }

    public function test_dashboard_accepts_range_variants(): void
    {
        $officer = $this->user(Role::FinanceOfficer);

        foreach (['fy', '12m', 'all'] as $range) {
            $this->actingAs($officer)
                ->get(route('dashboard', ['range' => $range]))
                ->assertOk()
                ->assertInertia(fn ($page) => $page
                    ->component('Dashboard')
                    ->where('range', $range)
                    ->has('trend.totals')
                );
        }
    }

    public function test_unknown_range_falls_back_to_financial_year(): void
    {
        $this->actingAs($this->user(Role::FinanceOfficer))
            ->get(route('dashboard', ['range' => 'bogus']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('range', 'fy'));
    }

    public function test_latest_entries_and_month_delta_are_computed(): void
    {
        $donor = Donor::factory()->create();

        // Previous month baseline.
        Donation::factory()->create([
            'donor_id' => $donor->id,
            'amount' => 100_000,
            'status' => DonationStatus::Posted->value,
            'paid_at' => now()->subMonthNoOverflow()->startOfMonth()->addDays(2)->toDateString(),
        ]);
        // This month — double the baseline => +100% delta.
        Donation::factory()->create([
            'donor_id' => $donor->id,
            'amount' => 200_000,
            'status' => DonationStatus::Posted->value,
            'paid_at' => now()->startOfMonth()->addDay()->toDateString(),
        ]);

        $this->actingAs($this->user(Role::FinanceOfficer))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('stats.received_this_month', 200_000)
                ->where('stats.received_this_month_delta', fn ($d) => (float) $d === 100.0)
                ->where('stats.gifts_this_month', 1)
                ->has('latestEntries', 2)
                ->has('latestEntries.0.donation_code')
                ->has('latestEntries.0.status.color')
            );
    }
}
