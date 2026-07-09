<?php

namespace Tests\Feature;

use App\Enum\DonationChannel;
use App\Enum\DonationStatus;
use App\Enum\Role;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\Fund;
use App\Models\User;
use App\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class ReportTest extends TestCase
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

    public function test_effective_only_totals_and_grouping(): void
    {
        $donor = Donor::factory()->create();
        $fund = Fund::factory()->create();

        Donation::factory()->create([
            'donor_id' => $donor->id, 'amount' => 200_000,
            'channel' => DonationChannel::Mpesa->value,
            'status' => DonationStatus::Posted->value,
            'fund_id' => $fund->id,
            'paid_at' => now()->toDateString(),
        ]);
        Donation::factory()->create([
            'donor_id' => $donor->id, 'amount' => 300_000,
            'channel' => DonationChannel::Cash->value,
            'status' => DonationStatus::Reconciled->value,
            'paid_at' => now()->toDateString(),
        ]);
        // Voided + pending must NOT count.
        Donation::factory()->create([
            'amount' => 999_999, 'status' => DonationStatus::Voided->value,
            'paid_at' => now()->toDateString(),
        ]);
        Donation::factory()->pending()->create([
            'amount' => 555_555, 'paid_at' => now()->toDateString(),
        ]);

        $service = app(ReportService::class);

        $stats = $service->dashboardStats();
        $this->assertEquals(500_000, $stats['received_this_month']);
        $this->assertSame(1, $stats['pending_approvals']);

        $trend = $service->monthlyTrend(3);
        $this->assertCount(3, $trend['totals']);
        $this->assertEquals(500_000, end($trend['totals']));

        $byFund = collect($service->byFund());
        $this->assertEquals(200_000, $byFund->firstWhere('label', $fund->name)['total']);

        $byChannel = collect($service->byChannel());
        $this->assertEquals(300_000, $byChannel->firstWhere('label', 'Cash')['total']);
    }

    public function test_reports_page_gated_to_view_reports(): void
    {
        // Data entry lacks view_reports.
        $this->actingAs($this->user(Role::DataEntryOfficer))
            ->get(route('reports.index'))
            ->assertForbidden();

        $this->actingAs($this->user(Role::ExecutiveDirector))
            ->get(route('reports.index'))
            ->assertOk();
    }

    public function test_csv_export_streams_and_is_audit_logged(): void
    {
        Donation::factory()->create([
            'donation_code' => 'PETRA-DN-777777',
            'amount' => 123_456,
            'status' => DonationStatus::Posted->value,
        ]);

        $director = $this->user(Role::ExecutiveDirector);

        $response = $this->actingAs($director)->get(route('reports.export', 'donations'));

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $csv = $response->streamedContent();
        $this->assertStringContainsString('PETRA-DN-777777', $csv);
        $this->assertStringContainsString('123456', $csv);

        // Export recorded in the audit trail (spec 11).
        $log = Activity::where('description', 'report_exported')->first();
        $this->assertNotNull($log);
        $this->assertSame($director->id, $log->causer_id);
        $this->assertSame('donations', $log->properties['report']);
    }

    public function test_export_gated_to_export_reports_and_unknown_report_404s(): void
    {
        // Fundraising can view reports but NOT export.
        $this->actingAs($this->user(Role::FundraisingOfficer))
            ->get(route('reports.export', 'donations'))
            ->assertForbidden();

        $this->actingAs($this->user(Role::BoardAuditor))
            ->get(route('reports.export', 'nope'))
            ->assertNotFound();
    }
}
