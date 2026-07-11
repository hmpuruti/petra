<?php

namespace App\Http\Controllers;

use App\Enum\ReceiptStatus;
use App\Models\Donation;
use App\Models\Receipt;
use App\Services\ReceiptService;
use App\Support\ActivityFeed;
use App\Support\Enums;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class ReceiptController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'status']);

        $receipts = Receipt::query()
            ->with(['donor:id,name,donor_code', 'donation:id,donation_code', 'issuer:id,name'])
            ->search($filters['search'] ?? null)
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->latest('issued_at')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Receipt $r) => $this->presentRow($r));

        return Inertia::render('Receipts/Index', [
            'receipts' => $receipts,
            'filters' => $filters,
            'filterOptions' => ['statuses' => Enums::options(ReceiptStatus::class)],
        ]);
    }

    /**
     * Issue a receipt for a donation (Finance).
     */
    public function issue(Request $request, Donation $donation, ReceiptService $service): RedirectResponse
    {
        try {
            $receipt = $service->issue($donation, $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('receipts.show', $receipt)
            ->with('success', __('receipts.flash.issued', ['no' => $receipt->receipt_no]));
    }

    public function show(Receipt $receipt): Response
    {
        $receipt->load([
            'donor:id,name,donor_code,recognition_preference',
            'donation:id,donation_code,paid_at',
            'campaign:id,title',
            'fund:id,name',
            'issuer:id,name',
            'voider:id,name',
        ]);

        return Inertia::render('Receipts/Show', [
            'receipt' => $this->presentReceipt($receipt),
            'org' => [
                'name' => config('petra.org.name'),
                'tagline' => __('receipts.print.tagline'),
                'contact' => config('petra.org.contact'),
            ],
            'activities' => ActivityFeed::for($receipt),
        ]);
    }

    public function void(Request $request, Receipt $receipt, ReceiptService $service): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $service->void($receipt, $request->user(), $validated['reason']);

        return back()->with('success', __('receipts.flash.voided', ['no' => $receipt->receipt_no]));
    }

    /**
     * Record a manual (re)send — print/email — in the receipt's send history.
     */
    public function recordSend(Request $request, Receipt $receipt, ReceiptService $service): RedirectResponse
    {
        $validated = $request->validate([
            'channel' => ['required', 'string', 'max:30'],
        ]);

        $service->recordSend($receipt, $validated['channel'], $request->user());

        return back()->with('success', __('receipts.flash.send_recorded'));
    }

    // ── Helpers ────────────────────────────────────────────────────────────

    /**
     * @return array<string, mixed>
     */
    protected function presentRow(Receipt $r): array
    {
        return [
            'id' => $r->id,
            'receipt_no' => $r->receipt_no,
            'donor' => $r->donor?->name,
            'donor_code' => $r->donor?->donor_code,
            'donation_code' => $r->donation?->donation_code,
            'amount' => $r->amount,
            'currency' => $r->currency,
            'status' => Enums::present($r->status),
            'issued_at' => $r->issued_at?->toDateString(),
            'issued_by' => $r->issuer?->name,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function presentReceipt(Receipt $r): array
    {
        $showDonorName = $r->donor
            && $r->donor->recognition_preference !== \App\Enum\RecognitionPreference::Anonymous;

        return [
            ...$this->presentRow($r),
            'donor_id' => $r->donor_id,
            'donor_display_name' => $showDonorName ? $r->donor?->name : __('receipts.print.anonymous_donor'),
            'donation_id' => $r->donation_id,
            'paid_at' => $r->donation?->paid_at?->toDateString(),
            'channel' => Enums::present($r->channel),
            'reference' => $r->reference,
            'campaign' => $r->campaign?->title,
            'fund' => $r->fund?->name,
            'language' => Enums::present($r->language),
            'issued_at_full' => $r->issued_at?->toDateTimeString(),
            'sent_log' => $r->sent_log ?? [],
            'voided_by' => $r->voider?->name,
            'voided_at' => $r->voided_at?->toDateTimeString(),
            'void_reason' => $r->void_reason,
        ];
    }

    /**
     * Print-optimised, standalone HTML receipt (A4). Not Inertia — a dedicated
     * Blade view so it renders cleanly through the browser print dialog.
     * Voided receipts print with a large diagonal VOID watermark.
     */
    public function print(Receipt $receipt): \Illuminate\Contracts\View\View
    {
        $receipt->load([
            'donor:id,name,donor_code,recognition_preference',
            'donation:id,donation_code,paid_at',
            'campaign:id,title',
            'fund:id,name',
            'issuer:id,name',
        ]);

        $showDonorName = $receipt->donor
            && $receipt->donor->recognition_preference !== \App\Enum\RecognitionPreference::Anonymous;

        return view('receipts.print', [
            'receipt' => $receipt,
            'donorName' => $showDonorName
                ? $receipt->donor?->name
                : __('receipts.print.anonymous_donor'),
            'channelLabel' => $receipt->channel?->label(),
            'amountWords' => $this->amountInWords((int) $receipt->amount),
            'isVoided' => $receipt->isVoided(),
            'org' => [
                'name' => config('petra.org.name'),
                'address' => config('petra.org.address'),
                'contact' => config('petra.org.contact'),
            ],
        ]);
    }

    /**
     * English words for a non-negative integer amount (TZS is not subdivided in
     * practice for receipts, so cents are ignored). No external package.
     */
    protected function amountInWords(int $amount): string
    {
        if ($amount === 0) {
            return 'Zero';
        }

        $ones = [
            '', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine',
            'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen',
            'Seventeen', 'Eighteen', 'Nineteen',
        ];
        $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

        $threeDigitsToWords = function (int $n) use ($ones, $tens): string {
            $parts = [];
            if ($n >= 100) {
                $parts[] = $ones[intdiv($n, 100)].' Hundred';
                $n %= 100;
            }
            if ($n >= 20) {
                $t = $tens[intdiv($n, 10)];
                $r = $n % 10;
                $parts[] = $r > 0 ? $t.' '.$ones[$r] : $t;
            } elseif ($n > 0) {
                $parts[] = $ones[$n];
            }

            return implode(' ', $parts);
        };

        $scales = ['', ' Thousand', ' Million', ' Billion', ' Trillion'];
        $groups = [];
        while ($amount > 0) {
            $groups[] = $amount % 1000;
            $amount = intdiv($amount, 1000);
        }

        $words = [];
        for ($i = count($groups) - 1; $i >= 0; $i--) {
            if ($groups[$i] === 0) {
                continue;
            }
            $words[] = $threeDigitsToWords($groups[$i]).$scales[$i];
        }

        return implode(' ', $words);
    }
}
