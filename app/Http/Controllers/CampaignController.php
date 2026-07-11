<?php

namespace App\Http\Controllers;

use App\Enum\CampaignStatus;
use App\Enum\CampaignType;
use App\Models\Campaign;
use App\Models\Fund;
use App\Models\User;
use App\Support\ActivityFeed;
use App\Support\Enums;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CampaignController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'status', 'type']);

        $campaigns = Campaign::query()
            ->with(['fund:id,name,type', 'manager:id,name'])
            ->search($filters['search'] ?? null)
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($filters['type'] ?? null, fn ($q, $v) => $q->where('type', $v))
            ->latest()
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Campaign $c) => $this->presentRow($c));

        return Inertia::render('Campaigns/Index', [
            'campaigns' => $campaigns,
            'filters' => $filters,
            'filterOptions' => [
                'statuses' => Enums::options(CampaignStatus::class),
                'types' => Enums::options(CampaignType::class),
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Campaigns/Create', [
            'options' => $this->formOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateCampaign($request);

        $campaign = Campaign::create([
            ...$data,
            'code' => $this->nextCode(),
            'currency' => config('petra.default_currency'),
            'created_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('campaigns.show', $campaign)
            ->with('success', __('campaigns.flash.created', ['title' => $campaign->title]));
    }

    public function show(Campaign $campaign): Response
    {
        $campaign->load([
            'fund:id,name,type',
            'manager:id,name',
            'projects' => fn ($q) => $q->latest(),
            'donations' => fn ($q) => $q->with('donor:id,name,donor_code')->latest()->limit(10),
        ]);

        return Inertia::render('Campaigns/Show', [
            'campaign' => $this->presentCampaign($campaign),
            'giveUrl' => URL::temporarySignedRoute(
                'give.show',
                now()->addDays(config('petra.give_link_ttl_days')),
                ['campaign' => $campaign->id],
            ),
            'giveQrUrl' => route('give-qr.campaign', $campaign->id),
            'activities' => ActivityFeed::for($campaign),
        ]);
    }

    public function edit(Campaign $campaign): Response
    {
        return Inertia::render('Campaigns/Edit', [
            'campaign' => $this->presentCampaign($campaign->load('fund:id,name,type')),
            'options' => $this->formOptions(),
        ]);
    }

    public function update(Request $request, Campaign $campaign): RedirectResponse
    {
        $data = $this->validateCampaign($request, $campaign);

        $campaign->update($data);
        $campaign->recalculateTotals();

        return redirect()
            ->route('campaigns.show', $campaign)
            ->with('success', __('campaigns.flash.updated'));
    }

    public function destroy(Campaign $campaign): RedirectResponse
    {
        $campaign->delete();

        return redirect()
            ->route('campaigns.index')
            ->with('success', __('campaigns.flash.archived'));
    }

    // ── Helpers ────────────────────────────────────────────────────────────

    protected function nextCode(): string
    {
        $n = app(\App\Services\ReferenceGenerator::class)->nextNumber('PETRA-CMP', null);

        return sprintf('PETRA-CMP-%03d', $n);
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateCampaign(Request $request, ?Campaign $campaign = null): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('campaigns', 'slug')->ignore($campaign?->id)],
            'description' => ['nullable', 'string', 'max:10000'],
            'type' => ['required', Rule::in(CampaignType::values())],
            'status' => ['required', Rule::in(CampaignStatus::values())],
            'target_amount' => ['required', 'numeric', 'min:0'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'is_public' => ['boolean'],
            'is_restricted' => ['boolean'],
            'fund_id' => ['nullable', 'exists:funds,id'],
            'manager_id' => ['nullable', 'exists:users,id'],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function formOptions(): array
    {
        return [
            'types' => Enums::options(CampaignType::class),
            'statuses' => Enums::options(CampaignStatus::class),
            'funds' => Fund::where('is_active', true)->orderBy('name')->get(['id', 'name', 'type']),
            'managers' => User::orderBy('name')->get(['id', 'name']),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function presentRow(Campaign $c): array
    {
        return [
            'id' => $c->id,
            'code' => $c->code,
            'title' => $c->title,
            'type' => Enums::present($c->type),
            'status' => Enums::present($c->status),
            'target_amount' => $c->target_amount,
            'total_received' => $c->total_received,
            'total_pledged' => $c->total_pledged,
            'currency' => $c->currency,
            'progress' => $c->progressPercent(),
            'fund' => $c->fund?->name,
            'is_restricted' => $c->is_restricted,
            'manager' => $c->manager?->name,
            'end_date' => $c->end_date?->toDateString(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function presentCampaign(Campaign $c): array
    {
        return [
            ...$this->presentRow($c),
            'slug' => $c->slug,
            'description' => $c->description,
            'type_value' => $c->type->value,
            'status_value' => $c->status->value,
            'start_date' => $c->start_date?->toDateString(),
            'is_public' => $c->is_public,
            'fund_id' => $c->fund_id,
            'manager_id' => $c->manager_id,
            'projects' => $c->relationLoaded('projects') ? $c->projects->map(fn ($p) => [
                'id' => $p->id,
                'name' => $p->name,
                'budget' => $p->budget,
                'funded' => $p->funded,
                'milestone' => Enums::present($p->milestone),
                'milestone_progress' => $p->milestone->progressPercent(),
            ]) : [],
            'donations' => $c->relationLoaded('donations') ? $c->donations->map(fn ($d) => [
                'id' => $d->id,
                'donation_code' => $d->donation_code,
                'donor' => $d->donor?->name,
                'amount' => $d->amount,
                'status' => Enums::present($d->status),
                'paid_at' => $d->paid_at?->toDateString(),
            ]) : [],
        ];
    }
}
