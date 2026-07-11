<?php

namespace App\Http\Controllers;

use App\Enum\ContactType;
use App\Enum\DonorStatus;
use App\Enum\DonorType;
use App\Enum\Language;
use App\Enum\RecognitionPreference;
use App\Models\Donor;
use App\Models\Tag;
use App\Models\User;
use App\Services\DuplicateDetector;
use App\Services\ReferenceGenerator;
use App\Support\ActivityFeed;
use App\Support\Enums;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class DonorController extends Controller
{
    /** Sortable columns exposed to the index. */
    protected const SORTS = [
        'name' => 'name',
        'code' => 'donor_code',
        'received' => 'total_received',
        'created' => 'created_at',
    ];

    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'type', 'status', 'tag', 'owner', 'sort', 'dir']);
        $sort = self::SORTS[$filters['sort'] ?? ''] ?? null;
        $dir = ($filters['dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        $donors = Donor::query()
            ->with(['tags:id,name,color', 'relationshipOwner:id,name'])
            ->search($filters['search'] ?? null)
            ->when($filters['type'] ?? null, fn ($q, $v) => $q->where('type', $v))
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($filters['owner'] ?? null, fn ($q, $v) => $q->where('relationship_owner_id', $v))
            ->when($filters['tag'] ?? null, fn ($q, $v) => $q->whereHas('tags', fn ($t) => $t->where('tags.id', $v)))
            ->when($sort, fn ($q) => $q->orderBy($sort, $dir), fn ($q) => $q->latest())
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Donor $donor) => $this->presentRow($donor));

        return Inertia::render('Donors/Index', [
            'donors' => $donors,
            'filters' => $filters,
            'filterOptions' => [
                'types' => Enums::options(DonorType::class),
                'statuses' => Enums::options(DonorStatus::class),
                'tags' => Tag::orderBy('name')->get(['id', 'name', 'color']),
                'owners' => User::orderBy('name')->get(['id', 'name']),
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Donors/Create', [
            'options' => $this->formOptions(),
        ]);
    }

    public function store(Request $request, DuplicateDetector $detector, ReferenceGenerator $references): RedirectResponse
    {
        $validated = $this->validateDonor($request);

        // Soft duplicate confirmation: unless the officer has already confirmed
        // (or explicitly forced past) the warning, surface likely existing
        // donors — matched on normalised name, phone (last 9) or bank account —
        // so they can pick the existing record or consciously create anyway.
        // Nothing is ever merged or modified here.
        if (! $request->boolean('confirmed_duplicate') && ! $request->boolean('force')) {
            $candidates = $detector->likelyDuplicatesFor(
                $validated['name'],
                $validated['primary_phone'] ?? null,
                $validated['bank_account'] ?? null,
            );

            if ($candidates->isNotEmpty()) {
                return back()
                    ->withInput()
                    ->with('duplicateCandidates', $candidates->map(fn ($m) => [
                        'donor' => [
                            'id' => $m['donor']->id,
                            'name' => $m['donor']->name,
                            'donor_code' => $m['donor']->donor_code,
                            'primary_phone' => $m['donor']->primary_phone,
                            'total_received' => $m['donor']->total_received,
                        ],
                        'reasons' => $m['reasons'],
                    ])->all());
            }
        }

        $donor = DB::transaction(function () use ($validated, $request, $references) {
            $donor = Donor::create([
                ...collect($validated)->except(['tag_ids', 'contacts', 'force', 'confirmed_duplicate'])->all(),
                'donor_code' => $references->donorCode(),
                'created_by' => $request->user()->id,
            ]);

            $donor->tags()->sync($validated['tag_ids'] ?? []);
            $this->syncContacts($donor, $validated['contacts'] ?? []);

            return $donor;
        });

        return redirect()
            ->route('donors.show', $donor)
            ->with('success', __('donors.flash.created', ['code' => $donor->donor_code]));
    }

    public function show(Donor $donor): Response
    {
        $donor->load(['contacts', 'tags:id,name,color', 'relationshipOwner:id,name', 'creator:id,name', 'documents']);

        return Inertia::render('Donors/Show', [
            'donor' => $this->presentDonor($donor),
            'activities' => ActivityFeed::for($donor),
        ]);
    }

    public function edit(Donor $donor): Response
    {
        $donor->load(['contacts', 'tags:id']);

        return Inertia::render('Donors/Edit', [
            'donor' => $this->presentDonor($donor),
            'options' => $this->formOptions(),
        ]);
    }

    public function update(Request $request, Donor $donor): RedirectResponse
    {
        $validated = $this->validateDonor($request);

        DB::transaction(function () use ($donor, $validated) {
            $donor->update(collect($validated)->except(['tag_ids', 'contacts', 'force', 'confirmed_duplicate'])->all());
            $donor->tags()->sync($validated['tag_ids'] ?? []);
            $this->syncContacts($donor, $validated['contacts'] ?? []);
        });

        return redirect()
            ->route('donors.show', $donor)
            ->with('success', __('donors.flash.updated'));
    }

    public function destroy(Donor $donor): RedirectResponse
    {
        // Soft archive only — donor records are never permanently deleted.
        $donor->delete();

        return redirect()
            ->route('donors.index')
            ->with('success', __('donors.flash.archived'));
    }

    /**
     * Standing list of possible duplicate donors for review.
     */
    public function duplicates(DuplicateDetector $detector): Response
    {
        $pairs = $detector->duplicatePairs()->map(fn ($pair) => [
            'a' => $this->presentRow($pair['a']),
            'b' => $this->presentRow($pair['b']),
            'confidence' => $pair['confidence'],
            'reasons' => $pair['reasons'],
        ])->all();

        return Inertia::render('Donors/Duplicates', [
            'pairs' => $pairs,
        ]);
    }

    /**
     * Merge the secondary donor into the primary. Contacts, documents and
     * donation forms move across; the secondary is archived. Nothing is deleted.
     */
    public function merge(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'primary_id' => ['required', 'different:secondary_id', 'exists:donors,id'],
            'secondary_id' => ['required', 'exists:donors,id'],
        ]);

        $primary = Donor::findOrFail($validated['primary_id']);
        $secondary = Donor::findOrFail($validated['secondary_id']);

        DB::transaction(function () use ($primary, $secondary) {
            $secondary->contacts()->update(['donor_id' => $primary->id]);
            $secondary->documents()->update(['documentable_id' => $primary->id]);
            $secondary->donationForms()->update(['donor_id' => $primary->id]);
            $primary->tags()->syncWithoutDetaching($secondary->tags()->pluck('tags.id'));

            activity()
                ->performedOn($primary)
                ->withProperties(['merged_from' => $secondary->donor_code])
                ->log('donor_merged');

            $secondary->delete();
        });

        return redirect()
            ->route('donors.show', $primary)
            ->with('success', __('donors.flash.merged', ['code' => $primary->donor_code]));
    }

    // ── Helpers ────────────────────────────────────────────────────────────

    /**
     * @return array<string, mixed>
     */
    protected function validateDonor(Request $request): array
    {
        return $request->validate([
            'type' => ['required', Rule::in(DonorType::values())],
            'status' => ['required', Rule::in(DonorStatus::values())],
            'name' => ['required', 'string', 'max:255'],
            'org_name' => ['nullable', 'string', 'max:255'],
            'salutation' => ['nullable', 'string', 'max:50'],
            'primary_phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'bank_account' => ['nullable', 'string', 'max:34'],
            'address' => ['nullable', 'string', 'max:1000'],
            'country' => ['nullable', 'string', 'max:100'],
            'language' => ['required', Rule::in(Language::values())],
            'recognition_preference' => ['required', Rule::in(RecognitionPreference::values())],
            'relationship_owner_id' => ['nullable', 'exists:users,id'],
            'consent_sms' => ['boolean'],
            'consent_whatsapp' => ['boolean'],
            'consent_email' => ['boolean'],
            'consent_newsletter' => ['boolean'],
            'consent_public_recognition' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'tag_ids' => ['array'],
            'tag_ids.*' => ['integer', 'exists:tags,id'],
            'contacts' => ['array'],
            'contacts.*.type' => ['required_with:contacts', Rule::in(ContactType::values())],
            'contacts.*.value' => ['required_with:contacts', 'string', 'max:255'],
            'contacts.*.label' => ['nullable', 'string', 'max:100'],
            'contacts.*.is_primary' => ['boolean'],
            'force' => ['boolean'],
            'confirmed_duplicate' => ['boolean'],
        ]);
    }

    protected function syncContacts(Donor $donor, array $contacts): void
    {
        $donor->contacts()->delete();

        foreach ($contacts as $contact) {
            if (blank($contact['value'] ?? null)) {
                continue;
            }

            $donor->contacts()->create([
                'type' => $contact['type'],
                'label' => $contact['label'] ?? null,
                'value' => $contact['value'],
                'is_primary' => (bool) ($contact['is_primary'] ?? false),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function formOptions(): array
    {
        return [
            'types' => Enums::options(DonorType::class),
            'statuses' => Enums::options(DonorStatus::class),
            'recognitionPreferences' => Enums::options(RecognitionPreference::class),
            'languages' => Enums::options(Language::class),
            'contactTypes' => Enums::options(ContactType::class),
            'tags' => Tag::orderBy('name')->get(['id', 'name', 'color']),
            'owners' => User::orderBy('name')->get(['id', 'name']),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function presentRow(Donor $donor): array
    {
        return [
            'id' => $donor->id,
            'donor_code' => $donor->donor_code,
            'name' => $donor->name,
            'org_name' => $donor->org_name,
            'type' => Enums::present($donor->type),
            'status' => Enums::present($donor->status),
            'primary_phone' => $donor->primary_phone,
            'email' => $donor->email,
            'total_received' => $donor->total_received,
            'tags' => $donor->relationLoaded('tags')
                ? $donor->tags->map(fn (Tag $t) => ['id' => $t->id, 'name' => $t->name, 'color' => $t->color])
                : [],
            'owner' => $donor->relationLoaded('relationshipOwner') && $donor->relationshipOwner
                ? $donor->relationshipOwner->name
                : null,
            'last_donation_at' => $donor->last_donation_at?->toDateString(),
            'created_at' => $donor->created_at?->toDateString(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function presentDonor(Donor $donor): array
    {
        return [
            'id' => $donor->id,
            'donor_code' => $donor->donor_code,
            'type' => Enums::present($donor->type),
            'status' => Enums::present($donor->status),
            'name' => $donor->name,
            'org_name' => $donor->org_name,
            'salutation' => $donor->salutation,
            'primary_phone' => $donor->primary_phone,
            'email' => $donor->email,
            'bank_account' => $donor->bank_account,
            'address' => $donor->address,
            'country' => $donor->country,
            'language' => Enums::present($donor->language),
            'recognition_preference' => Enums::present($donor->recognition_preference),
            'relationship_owner_id' => $donor->relationship_owner_id,
            'owner' => $donor->relationLoaded('relationshipOwner') && $donor->relationshipOwner
                ? $donor->relationshipOwner->name
                : null,
            'consent_sms' => $donor->consent_sms,
            'consent_whatsapp' => $donor->consent_whatsapp,
            'consent_email' => $donor->consent_email,
            'consent_newsletter' => $donor->consent_newsletter,
            'consent_public_recognition' => $donor->consent_public_recognition,
            'notes' => $donor->notes,
            'lifetime_value' => $donor->lifetime_value,
            'total_pledged' => $donor->total_pledged,
            'total_received' => $donor->total_received,
            'first_donation_at' => $donor->first_donation_at?->toDateString(),
            'last_donation_at' => $donor->last_donation_at?->toDateString(),
            'created_at' => $donor->created_at?->toDateString(),
            'created_by' => $donor->relationLoaded('creator') && $donor->creator ? $donor->creator->name : null,
            'tag_ids' => $donor->relationLoaded('tags') ? $donor->tags->pluck('id') : [],
            'tags' => $donor->relationLoaded('tags')
                ? $donor->tags->map(fn (Tag $t) => ['id' => $t->id, 'name' => $t->name, 'color' => $t->color])
                : [],
            'contacts' => $donor->relationLoaded('contacts')
                ? $donor->contacts->map(fn ($c) => [
                    'id' => $c->id,
                    'type' => Enums::present($c->type),
                    'type_value' => $c->type->value,
                    'label' => $c->label,
                    'value' => $c->value,
                    'is_primary' => $c->is_primary,
                ])
                : [],
            'documents' => $donor->relationLoaded('documents')
                ? $donor->documents->map(fn ($d) => [
                    'id' => $d->id,
                    'name' => $d->name,
                    'category' => $d->category,
                    'created_at' => $d->created_at?->toDateString(),
                ])
                : [],
        ];
    }
}
