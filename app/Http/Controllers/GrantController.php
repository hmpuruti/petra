<?php

namespace App\Http\Controllers;

use App\Enum\GrantMilestoneType;
use App\Enum\GrantStatus;
use App\Models\Campaign;
use App\Models\Donor;
use App\Models\Fund;
use App\Models\Grant;
use App\Models\GrantMilestone;
use App\Models\User;
use App\Services\GrantService;
use App\Support\ActivityFeed;
use App\Support\Enums;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class GrantController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'status']);

        $grants = Grant::query()
            ->with(['manager:id,name', 'fund:id,name'])
            ->search($filters['search'] ?? null)
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->latest()
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Grant $g) => $this->presentRow($g));

        return Inertia::render('Grants/Index', [
            'grants' => $grants,
            'filters' => $filters,
            'filterOptions' => ['statuses' => Enums::options(GrantStatus::class)],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Grants/Create', [
            'options' => $this->formOptions(),
        ]);
    }

    public function store(Request $request, GrantService $service): RedirectResponse
    {
        $grant = $service->record($this->validateGrant($request), $request->user());

        return redirect()
            ->route('grants.show', $grant)
            ->with('success', __('grants.flash.created', ['code' => $grant->code]));
    }

    public function show(Grant $grant): Response
    {
        $grant->load([
            'donor:id,donor_code,name',
            'fund:id,name',
            'campaign:id,title',
            'manager:id,name',
            'creator:id,name',
            'milestones.completer:id,name',
        ]);

        return Inertia::render('Grants/Show', [
            'grant' => $this->presentGrant($grant),
            'transitions' => array_map(
                fn (GrantStatus $s) => Enums::present($s),
                $grant->status->allowedTransitions(),
            ),
            'milestoneTypes' => Enums::options(GrantMilestoneType::class),
            'activities' => ActivityFeed::for($grant),
        ]);
    }

    public function edit(Grant $grant): Response
    {
        return Inertia::render('Grants/Edit', [
            'grant' => $this->presentGrant($grant),
            'options' => $this->formOptions(),
        ]);
    }

    public function update(Request $request, Grant $grant): RedirectResponse
    {
        $grant->update($this->validateGrant($request));

        return redirect()
            ->route('grants.show', $grant)
            ->with('success', __('grants.flash.updated'));
    }

    public function destroy(Grant $grant): RedirectResponse
    {
        $grant->delete();

        return redirect()
            ->route('grants.index')
            ->with('success', __('grants.flash.archived'));
    }

    public function updateStatus(Request $request, Grant $grant, GrantService $service): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(GrantStatus::values())],
        ]);

        try {
            $service->updateStatus($grant, GrantStatus::from((int) $validated['status']), $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('grants.flash.status_updated'));
    }

    public function storeMilestone(Request $request, Grant $grant): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', Rule::in(GrantMilestoneType::values())],
            'title' => ['required', 'string', 'max:255'],
            'due_date' => ['required', 'date'],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $grant->milestones()->create($validated);

        return back()->with('success', __('grants.flash.milestone_added'));
    }

    public function completeMilestone(Request $request, GrantMilestone $milestone, GrantService $service): RedirectResponse
    {
        try {
            $milestone = $service->completeMilestone($milestone, $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        $flash = $milestone->donation_id
            ? __('grants.flash.disbursement_recorded')
            : __('grants.flash.milestone_completed');

        return back()->with('success', $flash);
    }

    // ── Helpers ────────────────────────────────────────────────────────────

    /**
     * @return array<string, mixed>
     */
    protected function validateGrant(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'funder_name' => ['required', 'string', 'max:255'],
            'donor_id' => ['nullable', 'exists:donors,id'],
            'status' => ['sometimes', Rule::in(GrantStatus::values())],
            'amount_requested' => ['required', 'numeric', 'min:0'],
            'amount_awarded' => ['nullable', 'numeric', 'min:0'],
            'fund_id' => ['nullable', 'exists:funds,id'],
            'campaign_id' => ['nullable', 'exists:campaigns,id'],
            'submission_deadline' => ['nullable', 'date'],
            'decision_date' => ['nullable', 'date'],
            'agreement_signed_at' => ['nullable', 'date'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'purpose' => ['nullable', 'string', 'max:10000'],
            'compliance_notes' => ['nullable', 'string', 'max:10000'],
            'manager_id' => ['nullable', 'exists:users,id'],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function formOptions(): array
    {
        return [
            'statuses' => Enums::options(GrantStatus::class),
            'funders' => Donor::whereIn('type', [
                \App\Enum\DonorType::Foundation->value,
                \App\Enum\DonorType::Company->value,
                \App\Enum\DonorType::Church->value,
            ])->orderBy('name')->get(['id', 'name', 'donor_code']),
            'funds' => Fund::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'campaigns' => Campaign::orderBy('title')->get(['id', 'title']),
            'managers' => User::orderBy('name')->get(['id', 'name']),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function presentRow(Grant $g): array
    {
        return [
            'id' => $g->id,
            'code' => $g->code,
            'title' => $g->title,
            'funder_name' => $g->funder_name,
            'status' => Enums::present($g->status),
            'amount_requested' => $g->amount_requested,
            'amount_awarded' => $g->amount_awarded,
            'currency' => $g->currency,
            'submission_deadline' => $g->submission_deadline?->toDateString(),
            'end_date' => $g->end_date?->toDateString(),
            'manager' => $g->manager?->name,
            'fund' => $g->fund?->name,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function presentGrant(Grant $g): array
    {
        return [
            ...$this->presentRow($g),
            'status_value' => $g->status->value,
            'donor_id' => $g->donor_id,
            'donor' => $g->donor?->name,
            'donor_code' => $g->donor?->donor_code,
            'fund_id' => $g->fund_id,
            'campaign_id' => $g->campaign_id,
            'campaign' => $g->campaign?->title,
            'decision_date' => $g->decision_date?->toDateString(),
            'agreement_signed_at' => $g->agreement_signed_at?->toDateString(),
            'start_date' => $g->start_date?->toDateString(),
            'purpose' => $g->purpose,
            'compliance_notes' => $g->compliance_notes,
            'manager_id' => $g->manager_id,
            'created_by' => $g->creator?->name,
            'total_disbursed' => $g->totalDisbursed(),
            'milestones' => $g->relationLoaded('milestones') ? $g->milestones->map(fn (GrantMilestone $m) => [
                'id' => $m->id,
                'type' => Enums::present($m->type),
                'title' => $m->title,
                'due_date' => $m->due_date?->toDateString(),
                'amount' => $m->amount,
                'completed_at' => $m->completed_at?->toDateString(),
                'completed_by' => $m->completer?->name,
                'donation_id' => $m->donation_id,
                'is_overdue' => $m->isOverdue(),
                'notes' => $m->notes,
            ]) : [],
        ];
    }
}
