<?php

namespace App\Http\Controllers;

use App\Enum\DonationChannel;
use App\Enum\PledgeStatus;
use App\Enum\PledgeType;
use App\Models\Donor;
use App\Models\Pledge;
use App\Models\User;
use App\Services\PledgeService;
use App\Services\ReferenceGenerator;
use App\Support\ActivityFeed;
use App\Support\Enums;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PledgeController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'status', 'type', 'assigned']);

        $pledges = Pledge::query()
            ->with(['donor:id,donor_code,name', 'assignedTo:id,name'])
            ->search($filters['search'] ?? null)
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($filters['type'] ?? null, fn ($q, $v) => $q->where('type', $v))
            ->when($filters['assigned'] ?? null, fn ($q, $v) => $q->where('assigned_to', $v))
            ->latest()
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Pledge $p) => $this->presentRow($p));

        return Inertia::render('Pledges/Index', [
            'pledges' => $pledges,
            'filters' => $filters,
            'filterOptions' => [
                'statuses' => Enums::options(PledgeStatus::class),
                'types' => Enums::options(PledgeType::class),
                'owners' => User::orderBy('name')->get(['id', 'name']),
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('Pledges/Create', [
            'options' => $this->formOptions(),
            'prefill' => $request->filled('donor')
                ? Donor::where('id', $request->input('donor'))->get(['id', 'name', 'donor_code'])->first()
                : null,
        ]);
    }

    public function store(Request $request, ReferenceGenerator $references, PledgeService $service): RedirectResponse
    {
        $data = $this->validatePledge($request);

        $pledge = DB::transaction(function () use ($data, $request, $references, $service) {
            $data['donor_id'] = $service->resolveDonorId($data, $request->user());
            unset($data['donor_name']);

            $pledge = Pledge::create([
                ...collect($data)->except(['installments', 'frequency', 'first_due_date'])->all(),
                'pledge_ref' => $references->pledgeReference(),
                'currency' => $data['currency'] ?? config('petra.default_currency'),
                'created_by' => $request->user()->id,
                'balance' => $data['amount'],
            ]);

            $type = PledgeType::from($data['type']);
            if ($type->isScheduled() && ! empty($data['installments'])) {
                $service->generateSchedule(
                    $pledge,
                    (int) $data['installments'],
                    $data['frequency'] ?? 'monthly',
                    $data['first_due_date'] ?? $pledge->pledged_date->toDateString(),
                );
            }

            if ($pledge->campaign_id) {
                \App\Models\Campaign::find($pledge->campaign_id)?->recalculateTotals();
            }

            return $pledge;
        });

        return redirect()
            ->route('pledges.show', $pledge)
            ->with('success', __('pledges.flash.created', ['ref' => $pledge->pledge_ref]));
    }

    public function show(Pledge $pledge): Response
    {
        $pledge->load(['donor:id,donor_code,name', 'assignedTo:id,name', 'creator:id,name', 'schedules',
            'campaign:id,title', 'donations' => fn ($q) => $q->latest()]);

        return Inertia::render('Pledges/Show', [
            'pledge' => $this->presentPledge($pledge),
            'activities' => ActivityFeed::for($pledge),
        ]);
    }

    public function edit(Pledge $pledge): Response
    {
        return Inertia::render('Pledges/Edit', [
            'pledge' => $this->presentPledge($pledge->load('donor:id,donor_code,name')),
            'options' => $this->formOptions(),
        ]);
    }

    public function update(Request $request, Pledge $pledge): RedirectResponse
    {
        $data = $this->validatePledge($request, updating: true);

        $pledge->update(collect($data)->except(['installments', 'frequency', 'first_due_date', 'donor_name'])->all());
        $pledge->recalculate();

        if ($pledge->campaign_id) {
            \App\Models\Campaign::find($pledge->campaign_id)?->recalculateTotals();
        }

        return redirect()
            ->route('pledges.show', $pledge)
            ->with('success', __('pledges.flash.updated'));
    }

    public function destroy(Pledge $pledge): RedirectResponse
    {
        $pledge->delete();

        return redirect()
            ->route('pledges.index')
            ->with('success', __('pledges.flash.archived'));
    }

    public function confirm(Pledge $pledge): RedirectResponse
    {
        if ($pledge->status === PledgeStatus::Draft) {
            $pledge->update(['status' => PledgeStatus::Confirmed->value]);
        }

        return back()->with('success', __('pledges.flash.confirmed'));
    }

    public function writeOff(Request $request, Pledge $pledge): RedirectResponse
    {
        $request->validate(['reason' => ['nullable', 'string', 'max:255']]);

        $pledge->update(['status' => PledgeStatus::WrittenOff->value]);
        activity()->performedOn($pledge)->causedBy($request->user())
            ->withProperties(['reason' => $request->input('reason')])->log('pledge_written_off');

        return back()->with('success', __('pledges.flash.written_off'));
    }

    public function aging(): Response
    {
        $pledges = Pledge::query()->outstanding()->with('donor:id,donor_code,name')->get();

        $buckets = ['b0_30' => 0.0, 'b31_60' => 0.0, 'b61_90' => 0.0, 'b90_plus' => 0.0];
        $rows = [];

        foreach ($pledges as $p) {
            $days = ($p->expected_date && $p->expected_date->isPast())
                ? (int) $p->expected_date->diffInDays(now())
                : 0;

            $bucket = match (true) {
                $days <= 30 => 'b0_30',
                $days <= 60 => 'b31_60',
                $days <= 90 => 'b61_90',
                default => 'b90_plus',
            };

            $buckets[$bucket] += (float) $p->balance;

            $rows[] = [
                'id' => $p->id,
                'pledge_ref' => $p->pledge_ref,
                'donor' => $p->donor?->name,
                'donor_code' => $p->donor?->donor_code,
                'balance' => $p->balance,
                'expected_date' => $p->expected_date?->toDateString(),
                'days_overdue' => $days,
                'bucket' => $bucket,
                'status' => Enums::present($p->status),
            ];
        }

        return Inertia::render('Pledges/Aging', [
            'buckets' => $buckets,
            'rows' => $rows,
            'total' => array_sum($buckets),
        ]);
    }

    // ── Helpers ────────────────────────────────────────────────────────────

    /**
     * @return array<string, mixed>
     */
    protected function validatePledge(Request $request, bool $updating = false): array
    {
        $rules = [
            'donor_id' => ['nullable', 'exists:donors,id'],
            'donor_name' => ['nullable', 'string', 'max:255', 'required_without:donor_id'],
            'campaign_id' => ['nullable', 'exists:campaigns,id'],
            'fund_id' => ['nullable', 'exists:funds,id'],
            'type' => ['required', Rule::in(PledgeType::values())],
            // Status is only chosen at creation (draft vs confirmed); afterwards
            // it is driven by confirm/write-off actions and recalculation.
            'status' => ['required', Rule::in([PledgeStatus::Draft->value, PledgeStatus::Confirmed->value])],
            'amount' => ['required', 'numeric', 'min:1'],
            'currency' => ['nullable', 'string', 'size:3'],
            'pledged_date' => ['required', 'date'],
            'expected_date' => ['nullable', 'date', 'after_or_equal:pledged_date'],
            'payment_method' => ['nullable', Rule::in(DonationChannel::values())],
            'assigned_to' => ['nullable', 'exists:users,id'],
            'reminder_pref' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'installments' => ['nullable', 'integer', 'min:1', 'max:120'],
            'frequency' => ['nullable', Rule::in(['weekly', 'monthly', 'quarterly', 'annually'])],
            'first_due_date' => ['nullable', 'date'],
        ];

        if ($updating) {
            unset($rules['status']);
        }

        return $request->validate($rules);
    }

    /**
     * @return array<string, mixed>
     */
    protected function formOptions(): array
    {
        return [
            'donors' => Donor::orderBy('name')->limit(500)->get(['id', 'name', 'donor_code', 'primary_phone', 'bank_account']),
            'types' => Enums::options(PledgeType::class),
            'statuses' => Enums::options(PledgeStatus::class),
            'channels' => Enums::options(DonationChannel::class),
            'owners' => User::orderBy('name')->get(['id', 'name']),
            'campaigns' => \App\Models\Campaign::orderBy('title')->get(['id', 'title', 'fund_id']),
            'funds' => \App\Models\Fund::where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function presentRow(Pledge $p): array
    {
        return [
            'id' => $p->id,
            'pledge_ref' => $p->pledge_ref,
            'donor' => $p->donor?->name,
            'donor_code' => $p->donor?->donor_code,
            'type' => Enums::present($p->type),
            'status' => Enums::present($p->status),
            'amount' => $p->amount,
            'amount_paid' => $p->amount_paid,
            'balance' => $p->balance,
            'currency' => $p->currency,
            'expected_date' => $p->expected_date?->toDateString(),
            'assigned_to' => $p->assignedTo?->name,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function presentPledge(Pledge $p): array
    {
        return [
            'id' => $p->id,
            'pledge_ref' => $p->pledge_ref,
            'donor_id' => $p->donor_id,
            'donor' => $p->donor?->name,
            'donor_code' => $p->donor?->donor_code,
            'campaign_id' => $p->campaign_id,
            'campaign' => $p->campaign?->title,
            'fund_id' => $p->fund_id,
            'type' => Enums::present($p->type),
            'status' => Enums::present($p->status),
            'status_value' => $p->status->value,
            'amount' => $p->amount,
            'amount_paid' => $p->amount_paid,
            'balance' => $p->balance,
            'currency' => $p->currency,
            'pledged_date' => $p->pledged_date?->toDateString(),
            'expected_date' => $p->expected_date?->toDateString(),
            'payment_method' => Enums::present($p->payment_method),
            'assigned_to' => $p->assigned_to,
            'assigned_to_name' => $p->assignedTo?->name,
            'reminder_pref' => $p->reminder_pref,
            'notes' => $p->notes,
            'created_by' => $p->creator?->name,
            'schedules' => $p->relationLoaded('schedules') ? $p->schedules->map(fn ($s) => [
                'id' => $s->id,
                'installment_no' => $s->installment_no,
                'due_date' => $s->due_date?->toDateString(),
                'amount' => $s->amount,
                'amount_paid' => $s->amount_paid,
                'status' => Enums::present($s->status),
            ]) : [],
            'donations' => $p->relationLoaded('donations') ? $p->donations->map(fn ($d) => [
                'id' => $d->id,
                'donation_code' => $d->donation_code,
                'amount' => $d->amount,
                'channel' => Enums::present($d->channel),
                'status' => Enums::present($d->status),
                'paid_at' => $d->paid_at?->toDateString(),
            ]) : [],
        ];
    }
}
