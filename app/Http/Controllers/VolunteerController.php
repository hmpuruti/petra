<?php

namespace App\Http\Controllers;

use App\Enum\DonorStatus;
use App\Enum\DonorType;
use App\Enum\VolunteerStatus;
use App\Models\Donor;
use App\Models\Event;
use App\Models\Volunteer;
use App\Services\ReferenceGenerator;
use App\Support\ActivityFeed;
use App\Support\Enums;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class VolunteerController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'status']);

        $volunteers = Volunteer::query()
            ->withSum('assignments', 'hours')
            ->search($filters['search'] ?? null)
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Volunteer $v) => [
                'id' => $v->id,
                'code' => $v->code,
                'name' => $v->name,
                'phone' => $v->phone,
                'skills' => $v->skills,
                'status' => Enums::present($v->status),
                'background_checked' => $v->background_checked,
                'hours' => (float) ($v->assignments_sum_hours ?? 0),
                'is_donor' => (bool) $v->donor_id,
            ]);

        return Inertia::render('Volunteers/Index', [
            'volunteers' => $volunteers,
            'filters' => $filters,
            'filterOptions' => ['statuses' => Enums::options(VolunteerStatus::class)],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Volunteers/Create');
    }

    public function store(Request $request, ReferenceGenerator $references): RedirectResponse
    {
        $data = $this->validateVolunteer($request);

        $volunteer = Volunteer::create([
            ...$data,
            'code' => sprintf('PETRA-VL-%04d', $references->nextNumber('PETRA-VL', null)),
            'created_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('volunteers.show', $volunteer)
            ->with('success', __('volunteers.flash.created', ['code' => $volunteer->code]));
    }

    public function show(Volunteer $volunteer): Response
    {
        $volunteer->load(['donor:id,donor_code,name', 'assignments.event:id,name,code']);

        return Inertia::render('Volunteers/Show', [
            'volunteer' => [
                'id' => $volunteer->id,
                'code' => $volunteer->code,
                'name' => $volunteer->name,
                'phone' => $volunteer->phone,
                'email' => $volunteer->email,
                'skills' => $volunteer->skills,
                'availability' => $volunteer->availability,
                'emergency_contact' => $volunteer->emergency_contact,
                'background_checked' => $volunteer->background_checked,
                'status' => Enums::present($volunteer->status),
                'status_value' => $volunteer->status->value,
                'donor_id' => $volunteer->donor_id,
                'donor' => $volunteer->donor?->name,
                'donor_code' => $volunteer->donor?->donor_code,
                'notes' => $volunteer->notes,
                'total_hours' => $volunteer->totalHours(),
                'assignments' => $volunteer->assignments->map(fn ($a) => [
                    'id' => $a->id,
                    'event' => $a->event?->name,
                    'event_id' => $a->event_id,
                    'role_label' => $a->role_label,
                    'assigned_date' => $a->assigned_date?->toDateString(),
                    'hours' => $a->hours,
                    'notes' => $a->notes,
                ]),
            ],
            'events' => Event::orderByDesc('event_date')->limit(50)->get(['id', 'name', 'code']),
            'activities' => ActivityFeed::for($volunteer),
        ]);
    }

    public function edit(Volunteer $volunteer): Response
    {
        return Inertia::render('Volunteers/Edit', [
            'volunteer' => [
                'id' => $volunteer->id,
                'code' => $volunteer->code,
                'name' => $volunteer->name,
                'phone' => $volunteer->phone,
                'email' => $volunteer->email,
                'skills' => $volunteer->skills,
                'availability' => $volunteer->availability,
                'emergency_contact' => $volunteer->emergency_contact,
                'background_checked' => $volunteer->background_checked,
                'status_value' => $volunteer->status->value,
                'notes' => $volunteer->notes,
            ],
            'options' => ['statuses' => Enums::options(VolunteerStatus::class)],
        ]);
    }

    public function update(Request $request, Volunteer $volunteer): RedirectResponse
    {
        $volunteer->update($this->validateVolunteer($request, updating: true));

        return redirect()
            ->route('volunteers.show', $volunteer)
            ->with('success', __('volunteers.flash.updated'));
    }

    public function destroy(Volunteer $volunteer): RedirectResponse
    {
        $volunteer->delete();

        return redirect()
            ->route('volunteers.index')
            ->with('success', __('volunteers.flash.archived'));
    }

    public function storeAssignment(Request $request, Volunteer $volunteer): RedirectResponse
    {
        $validated = $request->validate([
            'event_id' => ['nullable', 'exists:events,id'],
            'role_label' => ['required', 'string', 'max:100'],
            'assigned_date' => ['required', 'date'],
            'hours' => ['nullable', 'numeric', 'min:0', 'max:999'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $volunteer->assignments()->create([...$validated, 'hours' => $validated['hours'] ?? 0]);

        return back()->with('success', __('volunteers.flash.assignment_added'));
    }

    /**
     * Volunteer -> donor conversion (spec 5M): create a linked CRM record.
     */
    public function convertToDonor(Request $request, Volunteer $volunteer, ReferenceGenerator $references): RedirectResponse
    {
        if ($volunteer->donor_id) {
            return back()->with('error', __('volunteers.errors.already_donor'));
        }

        $donor = Donor::create([
            'donor_code' => $references->donorCode(),
            'type' => DonorType::Individual->value,
            'status' => DonorStatus::NewLead->value,
            'name' => $volunteer->name,
            'primary_phone' => $volunteer->phone,
            'email' => $volunteer->email,
            'notes' => __('volunteers.converted_note', ['code' => $volunteer->code]),
            'created_by' => $request->user()->id,
        ]);

        $volunteer->update(['donor_id' => $donor->id]);

        activity()->performedOn($volunteer)->causedBy($request->user())
            ->withProperties(['donor' => $donor->donor_code])->log('volunteer_converted_to_donor');

        return back()->with('success', __('volunteers.flash.converted', ['code' => $donor->donor_code]));
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateVolunteer(Request $request, bool $updating = false): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'skills' => ['nullable', 'string', 'max:255'],
            'availability' => ['nullable', 'string', 'max:255'],
            'emergency_contact' => ['nullable', 'string', 'max:255'],
            'background_checked' => ['boolean'],
            'status' => [$updating ? 'required' : 'sometimes', Rule::in(VolunteerStatus::values())],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);
    }
}
