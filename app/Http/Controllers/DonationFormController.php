<?php

namespace App\Http\Controllers;

use App\Enum\DonationChannel;
use App\Enum\DonationFormStatus;
use App\Enum\DonationPurpose;
use App\Enum\RecognitionPreference;
use App\Models\DonationForm;
use App\Models\Donor;
use App\Services\ReferenceGenerator;
use App\Support\ActivityFeed;
use App\Support\Enums;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class DonationFormController extends Controller
{
    public function index(Request $request): Response
    {
        $forms = DonationForm::query()
            ->with('donor:id,donor_code,name')
            ->when($request->input('search'), fn ($q, $v) => $q->where('reference', 'like', "%{$v}%")
                ->orWhere('donor_name', 'like', "%{$v}%"))
            ->when($request->input('status'), fn ($q, $v) => $q->where('status', $v))
            ->latest()
            ->paginate(15)
            ->withQueryString()
            ->through(fn (DonationForm $form) => $this->presentRow($form));

        return Inertia::render('DonationForms/Index', [
            'forms' => $forms,
            'filters' => $request->only(['search', 'status']),
            'filterOptions' => [
                'statuses' => Enums::options(DonationFormStatus::class),
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        $donor = $request->filled('donor')
            ? Donor::find($request->input('donor'))
            : null;

        return Inertia::render('DonationForms/Create', [
            'options' => [
                'purposes' => Enums::options(DonationPurpose::class),
                'channels' => Enums::options(DonationChannel::class),
                'recognitionPreferences' => Enums::options(RecognitionPreference::class),
            ],
            'prefill' => $donor ? [
                'donor_id' => $donor->id,
                'donor_name' => $donor->name,
                'phone' => $donor->primary_phone,
                'email' => $donor->email,
            ] : null,
        ]);
    }

    public function store(Request $request, ReferenceGenerator $references): RedirectResponse
    {
        $validated = $request->validate([
            'donor_id' => ['nullable', 'exists:donors,id'],
            'donor_name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'amount' => ['required', 'numeric', 'min:1'],
            'currency' => ['nullable', 'string', 'size:3'],
            'purpose' => ['required', Rule::in(DonationPurpose::values())],
            'is_pledge' => ['boolean'],
            'payment_method' => ['nullable', Rule::in(DonationChannel::values())],
            'recognition_preference' => ['required', Rule::in(RecognitionPreference::values())],
            'dedication' => ['nullable', 'string', 'max:255'],
            'consent' => ['boolean'],
        ]);

        $form = DonationForm::create([
            ...$validated,
            'currency' => $validated['currency'] ?? 'TZS',
            'reference' => $references->donationReference(),
            'status' => DonationFormStatus::AwaitingPayment->value,
            'created_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('donation-forms.show', $form)
            ->with('success', __('donations.flash.submitted', ['reference' => $form->reference]));
    }

    public function show(DonationForm $donationForm): Response
    {
        $donationForm->load('donor:id,donor_code,name');

        return Inertia::render('DonationForms/Show', [
            'form' => [
                'id' => $donationForm->id,
                'reference' => $donationForm->reference,
                'donor_id' => $donationForm->donor_id,
                'donor_name' => $donationForm->donor_name,
                'donor_code' => $donationForm->donor?->donor_code,
                'phone' => $donationForm->phone,
                'email' => $donationForm->email,
                'amount' => $donationForm->amount,
                'currency' => $donationForm->currency,
                'purpose' => Enums::present($donationForm->purpose),
                'is_pledge' => $donationForm->is_pledge,
                'payment_method' => Enums::present($donationForm->payment_method),
                'recognition_preference' => Enums::present($donationForm->recognition_preference),
                'dedication' => $donationForm->dedication,
                'status' => Enums::present($donationForm->status),
                'created_at' => $donationForm->created_at?->toDateTimeString(),
            ],
            'activities' => ActivityFeed::for($donationForm),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function presentRow(DonationForm $form): array
    {
        return [
            'id' => $form->id,
            'reference' => $form->reference,
            'donor_name' => $form->donor_name,
            'donor_code' => $form->donor?->donor_code,
            'amount' => $form->amount,
            'currency' => $form->currency,
            'purpose' => Enums::present($form->purpose),
            'is_pledge' => $form->is_pledge,
            'payment_method' => Enums::present($form->payment_method),
            'status' => Enums::present($form->status),
            'created_at' => $form->created_at?->toDateString(),
        ];
    }
}
