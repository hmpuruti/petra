<?php

namespace App\Http\Controllers;

use App\Enum\InKindCategory;
use App\Enum\InKindStatus;
use App\Enum\ItemCondition;
use App\Models\Campaign;
use App\Models\Donor;
use App\Models\Fund;
use App\Models\InKindDonation;
use App\Models\Project;
use App\Services\InKindService;
use App\Support\ActivityFeed;
use App\Support\Enums;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class InKindDonationController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'status', 'category']);

        $gifts = InKindDonation::query()
            ->with(['donor:id,donor_code,name', 'campaign:id,title'])
            ->search($filters['search'] ?? null)
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($filters['category'] ?? null, fn ($q, $v) => $q->where('category', $v))
            ->latest()
            ->paginate(15)
            ->withQueryString()
            ->through(fn (InKindDonation $g) => $this->presentRow($g));

        return Inertia::render('InKind/Index', [
            'gifts' => $gifts,
            'filters' => $filters,
            'filterOptions' => [
                'statuses' => Enums::options(InKindStatus::class),
                'categories' => Enums::options(InKindCategory::class),
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('InKind/Create', [
            'options' => $this->formOptions(),
            'prefillDonorId' => $request->filled('donor') ? (int) $request->input('donor') : null,
        ]);
    }

    public function store(Request $request, InKindService $service): RedirectResponse
    {
        $data = $request->validate([
            'donor_id' => ['nullable', 'exists:donors,id'],
            'category' => ['required', Rule::in(InKindCategory::values())],
            'item_name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'quantity' => ['required', 'numeric', 'min:0.01'],
            'unit' => ['nullable', 'string', 'max:30'],
            'condition' => ['nullable', Rule::in(ItemCondition::values())],
            'estimated_value' => ['required', 'numeric', 'min:0'],
            'date_promised' => ['nullable', 'date'],
            'date_received' => ['nullable', 'date'],
            'storage_location' => ['nullable', 'string', 'max:255'],
            'campaign_id' => ['nullable', 'exists:campaigns,id'],
            'fund_id' => ['nullable', 'exists:funds,id'],
            'project_id' => ['nullable', 'exists:projects,id'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $gift = $service->record($data, $request->user());

        return redirect()
            ->route('in-kind.show', $gift)
            ->with('success', __('inkind.flash.created', ['code' => $gift->code]));
    }

    public function show(InKindDonation $inKind): Response
    {
        $inKind->load([
            'donor:id,donor_code,name',
            'campaign:id,title',
            'fund:id,name',
            'project:id,name',
            'donation:id,donation_code,status,receipt_id',
            'valueApprover:id,name',
            'creator:id,name',
        ]);

        return Inertia::render('InKind/Show', [
            'gift' => $this->presentGift($inKind),
            'options' => [
                'conditions' => Enums::options(ItemCondition::class),
            ],
            'activities' => ActivityFeed::for($inKind),
        ]);
    }

    public function receive(Request $request, InKindDonation $inKind, InKindService $service): RedirectResponse
    {
        $data = $request->validate([
            'date_received' => ['nullable', 'date'],
            'condition' => ['nullable', Rule::in(ItemCondition::values())],
            'storage_location' => ['nullable', 'string', 'max:255'],
            'quantity' => ['nullable', 'numeric', 'min:0.01'],
        ]);

        try {
            $service->receive($inKind, $request->user(), $data);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('inkind.flash.received'));
    }

    public function approveValue(Request $request, InKindDonation $inKind, InKindService $service): RedirectResponse
    {
        try {
            $service->approveValue($inKind, $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('inkind.flash.valued'));
    }

    public function dispose(Request $request, InKindDonation $inKind, InKindService $service): RedirectResponse
    {
        $validated = $request->validate([
            'note' => ['required', 'string', 'max:255'],
        ]);

        try {
            $service->dispose($inKind, $request->user(), $validated['note']);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('inkind.flash.disposed'));
    }

    // ── Helpers ────────────────────────────────────────────────────────────

    /**
     * @return array<string, mixed>
     */
    protected function formOptions(): array
    {
        return [
            'donors' => Donor::orderBy('name')->limit(500)->get(['id', 'name', 'donor_code']),
            'categories' => Enums::options(InKindCategory::class),
            'conditions' => Enums::options(ItemCondition::class),
            'campaigns' => Campaign::orderBy('title')->get(['id', 'title', 'fund_id']),
            'funds' => Fund::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'projects' => Project::orderBy('name')->get(['id', 'name', 'campaign_id']),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function presentRow(InKindDonation $g): array
    {
        return [
            'id' => $g->id,
            'code' => $g->code,
            'item_name' => $g->item_name,
            'donor' => $g->donor?->name,
            'donor_code' => $g->donor?->donor_code,
            'category' => Enums::present($g->category),
            'status' => Enums::present($g->status),
            'quantity' => $g->quantity,
            'unit' => $g->unit,
            'estimated_value' => $g->estimated_value,
            'currency' => $g->currency,
            'campaign' => $g->campaign?->title,
            'date_received' => $g->date_received?->toDateString(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function presentGift(InKindDonation $g): array
    {
        return [
            ...$this->presentRow($g),
            'donor_id' => $g->donor_id,
            'description' => $g->description,
            'condition' => Enums::present($g->condition),
            'date_promised' => $g->date_promised?->toDateString(),
            'storage_location' => $g->storage_location,
            'fund' => $g->fund?->name,
            'project' => $g->project?->name,
            'donation_id' => $g->donation_id,
            'donation_code' => $g->donation?->donation_code,
            'value_approved_by' => $g->valueApprover?->name,
            'value_approved_at' => $g->value_approved_at?->toDateTimeString(),
            'disposed_at' => $g->disposed_at?->toDateTimeString(),
            'disposal_note' => $g->disposal_note,
            'notes' => $g->notes,
            'created_by' => $g->creator?->name,
            'created_by_id' => $g->created_by,
        ];
    }
}
