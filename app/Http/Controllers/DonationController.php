<?php

namespace App\Http\Controllers;

use App\Enum\DonationChannel;
use App\Enum\DonationStatus;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\Pledge;
use App\Services\DonationService;
use App\Support\ActivityFeed;
use App\Support\Enums;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class DonationController extends Controller
{
    /** Sortable columns exposed to the ledger. */
    protected const SORTS = [
        'code' => 'donation_code',
        'amount' => 'amount',
        'paid' => 'paid_at',
        'recorded' => 'created_at',
    ];

    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'status', 'channel', 'sort', 'dir']);
        $sort = self::SORTS[$filters['sort'] ?? ''] ?? null;
        $dir = ($filters['dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        $donations = Donation::query()
            ->with(['donor:id,donor_code,name', 'pledge:id,pledge_ref'])
            ->search($filters['search'] ?? null)
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($filters['channel'] ?? null, fn ($q, $v) => $q->where('channel', $v))
            ->when($sort, fn ($q) => $q->orderBy($sort, $dir), fn ($q) => $q->latest())
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Donation $d) => $this->presentRow($d));

        return Inertia::render('Donations/Index', [
            'donations' => $donations,
            'filters' => $filters,
            'filterOptions' => [
                'statuses' => Enums::options(DonationStatus::class),
                'channels' => Enums::options(DonationChannel::class),
            ],
        ]);
    }

    public function create(Request $request, DonationService $service): Response
    {
        $pledge = $request->filled('pledge')
            ? Pledge::with('donor:id,name,donor_code')->find($request->input('pledge'))
            : null;

        return Inertia::render('Donations/Create', [
            'options' => [
                'donors' => Donor::orderBy('name')->limit(500)->get(['id', 'name', 'donor_code', 'primary_phone', 'bank_account']),
                'channels' => Enums::options(DonationChannel::class),
                'campaigns' => \App\Models\Campaign::active()->orderBy('title')->get(['id', 'title', 'fund_id']),
                'funds' => \App\Models\Fund::where('is_active', true)->orderBy('name')->get(['id', 'name']),
                'projects' => \App\Models\Project::orderBy('name')->get(['id', 'name', 'campaign_id']),
            ],
            'prefill' => $pledge ? [
                'pledge_id' => $pledge->id,
                'pledge_ref' => $pledge->pledge_ref,
                'donor_id' => $pledge->donor_id,
                'amount' => $pledge->balance,
            ] : ($request->filled('donor') ? ['donor_id' => (int) $request->input('donor')] : null),
            'approvalThreshold' => $service->threshold(),
            'currency' => config('petra.default_currency'),
        ]);
    }

    public function store(Request $request, DonationService $service): RedirectResponse
    {
        $data = $request->validate([
            'donor_id' => ['nullable', 'exists:donors,id'],
            // A typed name for a not-yet-registered donor. Donor overall stays
            // optional so anonymous gifts still post (see maker-checker flow).
            'donor_name' => ['nullable', 'string', 'max:255'],
            'pledge_id' => ['nullable', 'exists:pledges,id'],
            'pledge_schedule_id' => ['nullable', 'exists:pledge_schedules,id'],
            'amount' => ['required', 'numeric', 'min:1'],
            'currency' => ['nullable', 'string', 'size:3'],
            'channel' => ['required', Rule::in(DonationChannel::values())],
            'reference' => ['nullable', 'string', 'max:100'],
            'external_txn_id' => ['nullable', 'string', 'max:100'],
            'paid_at' => ['nullable', 'date'],
            'is_restricted' => ['nullable', 'boolean'],
            'campaign_id' => ['nullable', 'exists:campaigns,id'],
            'fund_id' => ['nullable', 'exists:funds,id'],
            'project_id' => ['nullable', 'exists:projects,id'],
        ]);

        $donation = $service->record([
            ...$data,
            'currency' => $data['currency'] ?? config('petra.default_currency'),
        ], $request->user());

        $flash = $donation->status === DonationStatus::Pending
            ? __('donations.ledger.flash.recorded_pending', ['code' => $donation->donation_code])
            : __('donations.ledger.flash.recorded_posted', ['code' => $donation->donation_code]);

        return redirect()->route('donations.show', $donation)->with('success', $flash);
    }

    public function show(Request $request, Donation $donation): Response
    {
        $donation->load(['donor:id,donor_code,name', 'pledge:id,pledge_ref', 'creator:id,name',
            'approver:id,name', 'voider:id,name', 'campaign:id,title', 'fund:id,name',
            'project:id,name', 'receipt:id,receipt_no,status']);

        return Inertia::render('Donations/Show', [
            'donation' => $this->presentDonation($donation),
            'makerChecker' => [
                // A checker cannot approve their own entry (separation of duties);
                // the super admin flag is the only override.
                'isOwnEntry' => $donation->created_by === $request->user()->id
                    && ! $request->user()->isSuperAdmin(),
            ],
            'activities' => ActivityFeed::for($donation),
        ]);
    }

    public function approve(Request $request, Donation $donation, DonationService $service): RedirectResponse
    {
        if ($donation->created_by === $request->user()->id && ! $request->user()->isSuperAdmin()) {
            return back()->with('error', __('donations.ledger.flash.cannot_self_approve'));
        }

        $service->approve($donation, $request->user());

        return back()->with('success', __('donations.ledger.flash.approved', ['code' => $donation->donation_code]));
    }

    public function void(Request $request, Donation $donation, DonationService $service): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $service->void($donation, $request->user(), $validated['reason']);

        return back()->with('success', __('donations.ledger.flash.voided', ['code' => $donation->donation_code]));
    }

    // ── Helpers ────────────────────────────────────────────────────────────

    /**
     * @return array<string, mixed>
     */
    protected function presentRow(Donation $d): array
    {
        return [
            'id' => $d->id,
            'donation_code' => $d->donation_code,
            'donor' => $d->donor?->name,
            'donor_code' => $d->donor?->donor_code,
            'pledge_ref' => $d->pledge?->pledge_ref,
            'amount' => $d->amount,
            'currency' => $d->currency,
            'channel' => Enums::present($d->channel),
            'status' => Enums::present($d->status),
            'reference' => $d->reference,
            'paid_at' => $d->paid_at?->toDateString(),
            'recorded_at' => $d->recorded_at?->toDateTimeString(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function presentDonation(Donation $d): array
    {
        return [
            'id' => $d->id,
            'donation_code' => $d->donation_code,
            'donor_id' => $d->donor_id,
            'donor' => $d->donor?->name,
            'donor_code' => $d->donor?->donor_code,
            'pledge_id' => $d->pledge_id,
            'pledge_ref' => $d->pledge?->pledge_ref,
            'amount' => $d->amount,
            'currency' => $d->currency,
            'channel' => Enums::present($d->channel),
            'status' => Enums::present($d->status),
            'status_value' => $d->status->value,
            'reference' => $d->reference,
            'external_txn_id' => $d->external_txn_id,
            'paid_at' => $d->paid_at?->toDateString(),
            'recorded_at' => $d->recorded_at?->toDateTimeString(),
            'is_restricted' => $d->is_restricted,
            'recorded_by' => $d->creator?->name,
            'recorded_by_id' => $d->created_by,
            'approved_by' => $d->approver?->name,
            'approved_at' => $d->approved_at?->toDateTimeString(),
            'voided_by' => $d->voider?->name,
            'voided_at' => $d->voided_at?->toDateTimeString(),
            'void_reason' => $d->void_reason,
            'campaign' => $d->campaign?->title,
            'campaign_id' => $d->campaign_id,
            'fund' => $d->fund?->name,
            'project' => $d->project?->name,
            'project_id' => $d->project_id,
            'receipt_id' => $d->receipt_id,
            'receipt_no' => $d->receipt?->receipt_no,
            'can_receipt' => $d->status->isEffective() && ! $d->receipt_id,
        ];
    }
}
