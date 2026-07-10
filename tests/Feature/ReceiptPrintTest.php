<?php

namespace Tests\Feature;

use App\Enum\DonationStatus;
use App\Enum\RecognitionPreference;
use App\Enum\Role;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\Receipt;
use App\Models\User;
use App\Services\ReceiptService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReceiptPrintTest extends TestCase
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

    protected function issuedReceipt(): Receipt
    {
        $finance = $this->user(Role::FinanceOfficer);
        $donation = Donation::factory()->create(['status' => DonationStatus::Posted->value]);

        return app(ReceiptService::class)->issue($donation, $finance);
    }

    public function test_print_view_renders_receipt_number_and_org_name(): void
    {
        $receipt = $this->issuedReceipt();

        $response = $this->actingAs($this->user(Role::FinanceOfficer))
            ->get(route('receipts.print', $receipt));

        $response->assertOk();
        $response->assertSee($receipt->receipt_no);
        $response->assertSee('Petra Elderly Centre');
        $response->assertSee(__('receipts.print.receipt_title'));
    }

    public function test_voided_receipt_prints_with_void_watermark(): void
    {
        $receipt = $this->issuedReceipt();
        app(ReceiptService::class)->void($receipt, $this->user(Role::ExecutiveDirector), 'Wrong donor');

        $response = $this->actingAs($this->user(Role::FinanceOfficer))
            ->get(route('receipts.print', $receipt->fresh()));

        $response->assertOk();
        $response->assertSee('VOID');
    }

    public function test_anonymous_donor_prints_as_well_wisher(): void
    {
        $finance = $this->user(Role::FinanceOfficer);
        $donor = Donor::factory()->create([
            'recognition_preference' => RecognitionPreference::Anonymous->value,
        ]);
        $donation = Donation::factory()->create([
            'donor_id' => $donor->id,
            'status' => DonationStatus::Posted->value,
        ]);
        $receipt = app(ReceiptService::class)->issue($donation, $finance);

        $this->actingAs($finance)
            ->get(route('receipts.print', $receipt))
            ->assertOk()
            ->assertSee(__('receipts.print.anonymous_donor'))
            ->assertDontSee($donor->name);
    }

    public function test_guest_cannot_access_print_view(): void
    {
        $receipt = $this->issuedReceipt();

        $this->get(route('receipts.print', $receipt))->assertRedirect(route('login'));
    }
}
