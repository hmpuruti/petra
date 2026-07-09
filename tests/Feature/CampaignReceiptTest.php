<?php

namespace Tests\Feature;

use App\Enum\CampaignStatus;
use App\Enum\CampaignType;
use App\Enum\DonationChannel;
use App\Enum\DonationStatus;
use App\Enum\ReceiptStatus;
use App\Enum\Role;
use App\Models\Campaign;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\Fund;
use App\Models\Receipt;
use App\Models\User;
use App\Services\DonationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CampaignReceiptTest extends TestCase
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

    public function test_project_manager_can_create_campaign_but_fundraiser_cannot(): void
    {
        $fund = Fund::factory()->create();

        $this->actingAs($this->user(Role::FundraisingOfficer))
            ->get(route('campaigns.create'))
            ->assertForbidden();

        $this->actingAs($this->user(Role::ProjectManager))
            ->post(route('campaigns.store'), [
                'title' => 'Chapel Completion',
                'type' => CampaignType::Chapel->value,
                'status' => CampaignStatus::Active->value,
                'target_amount' => 8_000_000,
                'fund_id' => $fund->id,
                'is_public' => true,
                'is_restricted' => true,
            ])
            ->assertRedirect();

        $campaign = Campaign::first();
        $this->assertNotNull($campaign);
        $this->assertMatchesRegularExpression('/^PETRA-CMP-\d{3}$/', $campaign->code);
        $this->assertSame('chapel-completion', $campaign->slug);
    }

    public function test_donation_allocated_to_campaign_inherits_fund_and_syncs_totals(): void
    {
        $finance = $this->user(Role::FinanceOfficer);
        $fund = Fund::factory()->restricted()->create();
        $campaign = Campaign::factory()->create(['fund_id' => $fund->id, 'is_restricted' => true]);
        $donor = Donor::factory()->create();

        $this->actingAs($finance)->post(route('donations.store'), [
            'donor_id' => $donor->id,
            'amount' => 300_000,
            'channel' => DonationChannel::Mpesa->value,
            'campaign_id' => $campaign->id,
        ])->assertRedirect();

        $donation = Donation::first();
        $this->assertSame($fund->id, $donation->fund_id);
        $this->assertTrue($donation->is_restricted);

        $campaign->refresh();
        $this->assertEquals(300_000, (float) $campaign->total_received);

        // Voiding reverses the campaign rollup.
        $director = $this->user(Role::ExecutiveDirector);
        $this->actingAs($director)
            ->post(route('donations.void', $donation), ['reason' => 'test reversal'])
            ->assertRedirect();

        $this->assertEquals(0, (float) $campaign->fresh()->total_received);
    }

    public function test_receipt_issue_flow_with_sequential_number(): void
    {
        $finance = $this->user(Role::FinanceOfficer);
        $donation = Donation::factory()->create(['status' => DonationStatus::Posted->value]);

        $this->actingAs($finance)
            ->post(route('donations.receipt', $donation))
            ->assertRedirect();

        $receipt = Receipt::first();
        $this->assertNotNull($receipt);
        $this->assertMatchesRegularExpression('/^PETRA\/RCPT\/\d{4}\/\d{6}$/', $receipt->receipt_no);

        $donation->refresh();
        $this->assertSame(DonationStatus::Receipted, $donation->status);
        $this->assertSame($receipt->id, $donation->receipt_id);

        // Second issue on the same donation is rejected.
        $this->actingAs($finance)->post(route('donations.receipt', $donation));
        $this->assertSame(1, Receipt::count());
    }

    public function test_pending_donation_cannot_be_receipted(): void
    {
        $finance = $this->user(Role::FinanceOfficer);
        $donation = Donation::factory()->pending()->create();

        $this->actingAs($finance)->post(route('donations.receipt', $donation));

        $this->assertSame(0, Receipt::count());
        $this->assertNull($donation->fresh()->receipt_id);
    }

    public function test_receipt_void_requires_capability_and_reverts_donation(): void
    {
        $finance = $this->user(Role::FinanceOfficer);
        $director = $this->user(Role::ExecutiveDirector);
        $donation = Donation::factory()->create(['status' => DonationStatus::Posted->value]);

        $this->actingAs($finance)->post(route('donations.receipt', $donation));
        $receipt = Receipt::first();

        // Finance holds issue_receipts but NOT void_receipts.
        $this->actingAs($finance)
            ->post(route('receipts.void', $receipt), ['reason' => 'typo'])
            ->assertForbidden();

        // Executive Director voids: number stays, donation back to Posted.
        $this->actingAs($director)
            ->post(route('receipts.void', $receipt), ['reason' => 'Wrong donor on receipt'])
            ->assertRedirect();

        $receipt->refresh();
        $this->assertSame(ReceiptStatus::Voided, $receipt->status);
        $this->assertSame('Wrong donor on receipt', $receipt->void_reason);
        $this->assertDatabaseHas('receipts', ['receipt_no' => $receipt->receipt_no]);

        $donation->refresh();
        $this->assertSame(DonationStatus::Posted, $donation->status);
        $this->assertNull($donation->receipt_id);

        // A corrected receipt can now be issued and gets the NEXT number.
        $this->actingAs($finance)->post(route('donations.receipt', $donation));
        $this->assertSame(2, Receipt::count());
        $this->assertNotSame($receipt->receipt_no, Receipt::latest('id')->first()->receipt_no);
    }

    public function test_project_funding_rollup_syncs_from_ledger(): void
    {
        $finance = $this->user(Role::FinanceOfficer);
        $campaign = Campaign::factory()->create();
        $project = \App\Models\Project::create([
            'campaign_id' => $campaign->id,
            'name' => 'Caretaker House A',
            'budget' => 5_000_000,
        ]);

        app(DonationService::class)->record([
            'donor_id' => Donor::factory()->create()->id,
            'amount' => 750_000,
            'currency' => 'TZS',
            'channel' => DonationChannel::CrdbBank->value,
            'campaign_id' => $campaign->id,
            'project_id' => $project->id,
        ], $finance);

        $project->refresh();
        $this->assertEquals(750_000, (float) $project->funded);
        $this->assertEquals(4_250_000, $project->fundingGap());
    }

    public function test_fund_management_gated_to_manage_campaigns(): void
    {
        $this->actingAs($this->user(Role::FinanceOfficer))
            ->post(route('funds.store'), ['code' => 'GEN', 'name' => 'General', 'type' => 1])
            ->assertForbidden();

        $this->actingAs($this->user(Role::ProjectManager))
            ->post(route('funds.store'), ['code' => 'GEN', 'name' => 'General', 'type' => 1])
            ->assertRedirect();

        $this->assertSame(1, Fund::count());

        // Everyone can read the funds register.
        $this->actingAs($this->user(Role::BoardAuditor))
            ->get(route('funds.index'))
            ->assertOk();
    }
}
