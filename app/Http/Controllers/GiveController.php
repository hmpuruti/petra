<?php

namespace App\Http\Controllers;

use App\Enum\DonationFormStatus;
use App\Enum\PaymentRequestStatus;
use App\Models\Campaign;
use App\Models\DonationForm;
use App\Models\Event;
use App\Models\PaymentRequest;
use App\Services\Payment\PaymentRequestService;
use App\Services\Payment\PhoneCarrier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Public mobile-money giving front door. Every action here is reached through a
 * signed link (or throttled status poll) and exposes only public-safe data: a
 * context title, whether the gateway is live, and the reference/status of a
 * push. It never touches gateway internals directly — {@see PaymentRequestService}
 * owns the (sandbox-gated) initiation and refuses to call out when disabled.
 */
class GiveController extends Controller
{
    public function __construct(protected PaymentRequestService $payments) {}

    /**
     * Render the giving page. The context (campaign/event title, suggested
     * amount) comes from the signed link's query params; nothing internal is
     * echoed. The POST route is signed too, so we mint a signed push URL that
     * carries the same context params.
     */
    public function show(Request $request): Response
    {
        [$campaignId, $eventId] = $this->contextIds($request);

        $title = $this->contextTitle($campaignId, $eventId);
        $amount = $this->suggestedAmount($request);

        return Inertia::render('Give', [
            'context' => [
                'title' => $title,
                'suggested_amount' => $amount,
            ],
            'enabled' => $this->payments->enabled(),
            // Page-session artifact — minted fresh on each page load, so a short
            // one-day window is plenty for the visitor to submit the form.
            'pushUrl' => URL::temporarySignedRoute(
                'give.push',
                now()->addDay(),
                $this->contextParams($campaignId, $eventId, $amount),
            ),
        ]);
    }

    /**
     * Record the intent and (only when the gateway is live) push it to the
     * supporter's phone. Returns just enough for the page to poll: reference,
     * status name, the status poll URL and whether the gateway is live. When
     * disabled the row still records so the sandbox flow is observable.
     */
    public function push(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:20', function ($attribute, $value, $fail) {
                if (! PhoneCarrier::isSupported($value)) {
                    $fail(__('give.errors.phone_unsupported'));
                }
            }],
            'amount' => ['required', 'integer', 'min:1000', 'max:50000000'],
            // Both optional and payer-supplied (UNTRUSTED). The name attributes
            // the gift on settlement; the reference links a submitted donation
            // form so it settles alongside the payment.
            'name' => ['nullable', 'string', 'max:120'],
            'reference' => ['nullable', 'string', 'max:40'],
        ]);

        // A quoted reference must resolve to a still-open donation form. Normalise
        // as donors quote it (trim + uppercase) before the lookup. The route is
        // already throttled, so a plain found/not-found error leaks nothing useful.
        $donationFormId = null;
        if (filled($validated['reference'] ?? null)) {
            $reference = strtoupper(trim($validated['reference']));

            $donationFormId = DonationForm::query()
                ->where('reference', $reference)
                ->whereIn('status', [
                    DonationFormStatus::Submitted->value,
                    DonationFormStatus::AwaitingPayment->value,
                ])
                ->value('id');

            if ($donationFormId === null) {
                throw ValidationException::withMessages([
                    'reference' => __('give.errors.reference_not_found'),
                ]);
            }
        }

        [$campaignId, $eventId] = $this->contextIds($request);

        $paymentRequest = $this->payments->initiate([
            'amount' => $validated['amount'],
            'phone' => $validated['phone'],
            'donor_name' => filled($validated['name'] ?? null) ? trim($validated['name']) : null,
            'donation_form_id' => $donationFormId,
            'campaign_id' => $campaignId,
            'event_id' => $eventId,
        ]);

        return response()->json([
            'reference' => $paymentRequest->reference,
            'status' => $paymentRequest->status->name,
            // Page-session artifact, minted per push — a one-day poll window
            // comfortably outlasts the ~2-minute client-side polling loop.
            'status_url' => URL::temporarySignedRoute(
                'give.status',
                now()->addDay(),
                ['paymentRequest' => $paymentRequest->reference],
            ),
            'enabled' => $this->payments->enabled(),
        ]);
    }

    /**
     * Poll target. Reports the status name and — only on failure — a public-safe
     * message. No amounts, phones or gateway identifiers are echoed.
     */
    public function status(PaymentRequest $paymentRequest): JsonResponse
    {
        // The webhook is the primary settlement trigger, but it can never reach a
        // localhost/sandbox or firewalled host — so a genuinely-approved push
        // would poll "Pending" forever. When the gateway is live and the request
        // is still open, re-verify here (the same trigger-only seam the webhook
        // uses) so an approved payment settles on the next poll. This runs BEFORE
        // the virtual-Expired check so a late confirmation still lands as
        // Succeeded rather than being masked as Expired.
        if (! $paymentRequest->isTerminal() && $this->payments->enabled()) {
            try {
                $this->payments->verifyAndSettle($paymentRequest);
            } catch (\Throwable $e) {
                // Swallow: a failed verify must not 500 the poll or leak gateway
                // detail. We degrade to today's behaviour — report the local row.
                Log::warning('Give status poll settlement failed', [
                    'reference' => $paymentRequest->reference,
                    'error' => $e->getMessage(),
                ]);
            }

            $paymentRequest->refresh();
        }

        $status = $paymentRequest->status;

        // A still-pending push whose expiry has passed is reported as Expired so
        // the page stops polling. This is a virtual status only — the DB row is
        // left untouched, because a genuine late gateway confirmation must still
        // be able to settle it.
        if ($status === PaymentRequestStatus::Pending
            && $paymentRequest->expires_at !== null
            && $paymentRequest->expires_at->isPast()) {
            return response()->json([
                'status' => 'Expired',
                'message' => __('give.status.expired_public'),
            ]);
        }

        return response()->json([
            'status' => $status->name,
            // Never echo the raw gateway message — it can carry internal detail
            // (amount mismatches, gateway codes). A single generic public string.
            'message' => $status === PaymentRequestStatus::Failed
                ? __('give.status.failed_public')
                : null,
        ]);
    }

    /**
     * Resolve the campaign/event ids from the signed query params, keeping only
     * ids that point at a real record.
     *
     * @return array{0: int|null, 1: int|null}
     */
    protected function contextIds(Request $request): array
    {
        $campaignId = $request->integer('campaign') ?: null;
        $eventId = $request->integer('event') ?: null;

        return [$campaignId, $eventId];
    }

    /**
     * A public-safe context title (campaign title or event name), or null when
     * the link carries no context.
     */
    protected function contextTitle(?int $campaignId, ?int $eventId): ?string
    {
        if ($campaignId) {
            return Campaign::whereKey($campaignId)->value('title');
        }

        if ($eventId) {
            return Event::whereKey($eventId)->value('name');
        }

        return null;
    }

    /**
     * The suggested amount from the signed link, clamped to the valid range;
     * null when absent or out of range.
     */
    protected function suggestedAmount(Request $request): ?int
    {
        $amount = $request->integer('amount');

        return $amount >= 1000 && $amount <= 50000000 ? $amount : null;
    }

    /**
     * The context params re-embedded into the signed push URL. Only present keys
     * are included so the signature stays minimal.
     *
     * @return array<string, int>
     */
    protected function contextParams(?int $campaignId, ?int $eventId, ?int $amount): array
    {
        return array_filter([
            'campaign' => $campaignId,
            'event' => $eventId,
            'amount' => $amount,
        ], fn ($v) => $v !== null);
    }
}
