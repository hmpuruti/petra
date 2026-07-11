<?php

namespace App\Http\Controllers;

use App\Enum\DonationStatus;
use App\Enum\EventStatus;
use App\Enum\GuestStatus;
use App\Enum\RecognitionPreference;
use App\Models\Campaign;
use App\Models\Donation;
use App\Models\Event;
use App\Models\EventGuest;
use App\Models\User;
use App\Services\ReferenceGenerator;
use App\Support\ActivityFeed;
use App\Support\Enums;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class EventController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'status']);

        $events = Event::query()
            ->with('manager:id,name')
            ->withCount('guests')
            ->search($filters['search'] ?? null)
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->orderByDesc('event_date')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Event $e) => [
                'id' => $e->id,
                'code' => $e->code,
                'name' => $e->name,
                'status' => Enums::present($e->status),
                'event_date' => $e->event_date?->toDateString(),
                'venue' => $e->venue,
                'is_ticketed' => $e->is_ticketed,
                'target_amount' => $e->target_amount,
                'currency' => $e->currency,
                'guests_count' => $e->guests_count,
                'manager' => $e->manager?->name,
            ]);

        return Inertia::render('Events/Index', [
            'events' => $events,
            'filters' => $filters,
            'filterOptions' => ['statuses' => Enums::options(EventStatus::class)],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Events/Create', [
            'options' => $this->formOptions(),
        ]);
    }

    public function store(Request $request, ReferenceGenerator $references): RedirectResponse
    {
        $data = $this->validateEvent($request);

        $event = Event::create([
            ...$data,
            'code' => sprintf('PETRA-EV-%04d', $references->nextNumber('PETRA-EV', null)),
            'currency' => config('petra.default_currency'),
            'created_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('events.show', $event)
            ->with('success', __('events.flash.created', ['code' => $event->code]));
    }

    public function show(Event $event): Response
    {
        $event->load([
            'campaign:id,title',
            'manager:id,name',
            'guests' => fn ($q) => $q->latest(),
            'expenses' => fn ($q) => $q->orderByDesc('spent_at'),
            'donations' => fn ($q) => $q->with('donor:id,name')->latest()->limit(10),
            'assignments.volunteer:id,name,code',
        ]);

        $income = $event->totalIncome();
        $expenses = $event->totalExpenses();

        return Inertia::render('Events/Show', [
            'event' => [
                'id' => $event->id,
                'code' => $event->code,
                'name' => $event->name,
                'description' => $event->description,
                'status' => Enums::present($event->status),
                'status_value' => $event->status->value,
                'is_ticketed' => $event->is_ticketed,
                'ticket_price' => $event->ticket_price,
                'event_date' => $event->event_date?->toDateString(),
                'venue' => $event->venue,
                'target_amount' => $event->target_amount,
                'currency' => $event->currency,
                'campaign' => $event->campaign?->title,
                'campaign_id' => $event->campaign_id,
                'manager' => $event->manager?->name,
                'manager_id' => $event->manager_id,
                'income' => $income,
                'expenses_total' => $expenses,
                'net' => $income - $expenses,
                'guests' => $event->guests->map(fn (EventGuest $g) => [
                    'id' => $g->id,
                    'name' => $g->name,
                    'phone' => $g->phone,
                    'status' => Enums::present($g->status),
                    'party_size' => $g->party_size,
                    'checked_in_at' => $g->checked_in_at?->toDateTimeString(),
                ]),
                'expense_rows' => $event->expenses->map(fn ($x) => [
                    'id' => $x->id,
                    'description' => $x->description,
                    'amount' => $x->amount,
                    'spent_at' => $x->spent_at?->toDateString(),
                ]),
                'donation_rows' => $event->donations->map(fn ($d) => [
                    'id' => $d->id,
                    'donation_code' => $d->donation_code,
                    'donor' => $d->donor?->name,
                    'amount' => $d->amount,
                    'status' => Enums::present($d->status),
                ]),
                'volunteers' => $event->assignments->map(fn ($a) => [
                    'id' => $a->id,
                    'volunteer' => $a->volunteer?->name,
                    'volunteer_id' => $a->volunteer_id,
                    'role_label' => $a->role_label,
                    'hours' => $a->hours,
                ]),
            ],
            'guestStatuses' => Enums::options(GuestStatus::class),
            'liveUrl' => URL::temporarySignedRoute(
                'events.live',
                now()->addDays(config('petra.live_link_ttl_days')),
                $event,
            ),
            'giveUrl' => URL::temporarySignedRoute(
                'give.show',
                now()->addDays(config('petra.give_link_ttl_days')),
                ['event' => $event->id],
            ),
            'giveQrUrl' => route('give-qr.event', $event->id),
            'activities' => ActivityFeed::for($event),
        ]);
    }

    public function edit(Event $event): Response
    {
        return Inertia::render('Events/Edit', [
            'event' => [
                'id' => $event->id,
                'code' => $event->code,
                'name' => $event->name,
                'description' => $event->description,
                'status_value' => $event->status->value,
                'is_ticketed' => $event->is_ticketed,
                'ticket_price' => $event->ticket_price,
                'event_date' => $event->event_date?->toDateString(),
                'venue' => $event->venue,
                'target_amount' => $event->target_amount,
                'campaign_id' => $event->campaign_id,
                'manager_id' => $event->manager_id,
            ],
            'options' => $this->formOptions(),
        ]);
    }

    public function update(Request $request, Event $event): RedirectResponse
    {
        $event->update($this->validateEvent($request));

        return redirect()
            ->route('events.show', $event)
            ->with('success', __('events.flash.updated'));
    }

    public function destroy(Event $event): RedirectResponse
    {
        $event->delete();

        return redirect()
            ->route('events.index')
            ->with('success', __('events.flash.archived'));
    }

    // ── Guests ──────────────────────────────────────────────────────────────

    public function storeGuest(Request $request, Event $event): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'party_size' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $event->guests()->create([...$validated, 'party_size' => $validated['party_size'] ?? 1]);

        return back()->with('success', __('events.flash.guest_added'));
    }

    public function updateGuestStatus(Request $request, EventGuest $guest): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(GuestStatus::values())],
        ]);

        $guest->update(['status' => $validated['status']]);

        return back()->with('success', __('events.flash.guest_updated'));
    }

    public function checkInGuest(EventGuest $guest): RedirectResponse
    {
        if (! $guest->checked_in_at) {
            $guest->update(['checked_in_at' => now()]);
        }

        return back()->with('success', __('events.flash.guest_checked_in', ['name' => $guest->name]));
    }

    // ── Expenses ────────────────────────────────────────────────────────────

    public function storeExpense(Request $request, Event $event): RedirectResponse
    {
        $validated = $request->validate([
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'spent_at' => ['required', 'date'],
        ]);

        $event->expenses()->create([...$validated, 'created_by' => $request->user()->id]);

        return back()->with('success', __('events.flash.expense_added'));
    }

    // ── Helpers ────────────────────────────────────────────────────────────

    /**
     * @return array<string, mixed>
     */
    protected function validateEvent(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'status' => ['sometimes', Rule::in(EventStatus::values())],
            'is_ticketed' => ['boolean'],
            'ticket_price' => ['nullable', 'numeric', 'min:0'],
            'event_date' => ['required', 'date'],
            'venue' => ['nullable', 'string', 'max:255'],
            'target_amount' => ['nullable', 'numeric', 'min:0'],
            'campaign_id' => ['nullable', 'exists:campaigns,id'],
            'manager_id' => ['nullable', 'exists:users,id'],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function formOptions(): array
    {
        return [
            'statuses' => Enums::options(EventStatus::class),
            'campaigns' => Campaign::orderBy('title')->get(['id', 'title']),
            'managers' => User::orderBy('name')->get(['id', 'name']),
        ];
    }

    /**
     * Public, signed big-screen view. Renders only public-safe aggregates and
     * an anonymity-respecting contributions feed — no auth data, no contact
     * details, no donor codes.
     */
    public function live(Event $event): Response
    {
        $effective = DonationStatus::effectiveValues();

        $received = (float) $event->donations()
            ->whereIn('status', $effective)
            ->sum('amount');

        $giftsCount = (int) $event->donations()
            ->whereIn('status', $effective)
            ->count();

        $target = (float) $event->target_amount;
        $progress = $target > 0 ? min(100, round($received / $target * 100, 1)) : 0.0;

        $feed = $event->donations()
            ->whereIn('status', $effective)
            ->with('donor:id,name,recognition_preference,consent_public_recognition')
            ->latest('recorded_at')
            ->latest('id')
            ->limit(15)
            ->get()
            ->map(fn (Donation $d) => [
                'id' => $d->id,
                'name' => $this->publicDonorName($d),
                'amount' => (float) $d->amount,
                'minutes_ago' => (int) ($d->recorded_at ?? $d->created_at)?->diffInMinutes(now()),
            ]);

        return Inertia::render('Events/Live', [
            'event' => [
                'name' => $event->name,
                'event_date' => $event->event_date?->toDateString(),
                'venue' => $event->venue,
                'currency' => $event->currency,
                'target' => $target,
                'received' => $received,
                'progress' => $progress,
                'gifts_count' => $giftsCount,
            ],
            'feed' => $feed,
        ]);
    }

    /**
     * Resolve a donor name for public display, honouring anonymity: donors who
     * asked not to be published, who chose anonymity, or who withheld public
     * recognition consent — and unlinked gifts — appear as "Well-wisher".
     */
    protected function publicDonorName(Donation $donation): string
    {
        $donor = $donation->donor;

        if (! $donor || ! $donor->name) {
            return __('events.live.well_wisher');
        }

        $prefersPublic = $donor->recognition_preference === RecognitionPreference::ShowName
            && $donor->consent_public_recognition;

        return $prefersPublic ? $donor->name : __('events.live.well_wisher');
    }
}
