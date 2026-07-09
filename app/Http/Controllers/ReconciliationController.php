<?php

namespace App\Http\Controllers;

use App\Enum\BankLineStatus;
use App\Enum\DonationFormStatus;
use App\Enum\DonationStatus;
use App\Enum\MatchState;
use App\Models\BankStatementLine;
use App\Models\Donation;
use App\Models\DonationForm;
use App\Models\Pledge;
use App\Models\ReconciliationMatch;
use App\Services\Bank\ReconciliationService;
use App\Support\Enums;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class ReconciliationController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->only(['status']);

        $lines = BankStatementLine::query()
            ->credits()
            ->with([
                'import:id,original_filename,currency',
                'matches' => fn ($q) => $q->whereIn('state', [MatchState::Suggested->value, MatchState::Proposed->value])
                    ->with(['donation:id,donation_code,amount', 'donationForm:id,reference,donor_name,amount', 'pledge:id,pledge_ref,balance', 'proposer:id,name']),
            ])
            ->when(
                $filters['status'] ?? null,
                fn ($q, $v) => $q->where('status', $v),
                fn ($q) => $q->open(),
            )
            ->orderBy('txn_date')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (BankStatementLine $l) => $this->presentLine($l));

        return Inertia::render('Reconciliation/Index', [
            'lines' => $lines,
            'filters' => $filters,
            'filterOptions' => ['statuses' => Enums::options(BankLineStatus::class)],
            'stats' => [
                'unmatched' => BankStatementLine::credits()->where('status', BankLineStatus::Unmatched->value)->count(),
                'suggested' => BankStatementLine::credits()->where('status', BankLineStatus::Suggested->value)->count(),
                'proposed' => BankStatementLine::credits()->where('status', BankLineStatus::Proposed->value)->count(),
                'matched' => BankStatementLine::credits()->where('status', BankLineStatus::Matched->value)->count(),
            ],
            'targets' => [
                'forms' => DonationForm::whereIn('status', [DonationFormStatus::Submitted->value, DonationFormStatus::AwaitingPayment->value])
                    ->latest()->limit(100)->get(['id', 'reference', 'donor_name', 'amount']),
                'pledges' => Pledge::outstanding()->with('donor:id,name')->latest()->limit(100)->get(['id', 'pledge_ref', 'donor_id', 'balance'])
                    ->map(fn ($p) => ['id' => $p->id, 'pledge_ref' => $p->pledge_ref, 'donor' => $p->donor?->name, 'balance' => $p->balance]),
                'donations' => Donation::whereIn('status', [DonationStatus::Pending->value, DonationStatus::Posted->value, DonationStatus::Unmatched->value])
                    ->latest()->limit(100)->get(['id', 'donation_code', 'amount']),
            ],
        ]);
    }

    public function propose(Request $request, BankStatementLine $line, ReconciliationService $service): RedirectResponse
    {
        $validated = $request->validate([
            'match_id' => ['nullable', 'exists:reconciliation_matches,id'],
            'donation_id' => ['nullable', 'exists:donations,id'],
            'donation_form_id' => ['nullable', 'exists:donation_forms,id'],
            'pledge_id' => ['nullable', 'exists:pledges,id'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $suggestion = ! empty($validated['match_id'])
            ? ReconciliationMatch::findOrFail($validated['match_id'])
            : null;

        try {
            $service->propose($line, $validated, $request->user(), $suggestion, $validated['note'] ?? null);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('reconciliation.flash.proposed'));
    }

    public function approve(Request $request, ReconciliationMatch $match, ReconciliationService $service): RedirectResponse
    {
        try {
            $service->approve($match, $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('reconciliation.flash.approved'));
    }

    public function reject(Request $request, ReconciliationMatch $match, ReconciliationService $service): RedirectResponse
    {
        $validated = $request->validate(['note' => ['nullable', 'string', 'max:255']]);

        $service->reject($match, $request->user(), $validated['note'] ?? null);

        return back()->with('success', __('reconciliation.flash.rejected'));
    }

    public function ignore(Request $request, BankStatementLine $line, ReconciliationService $service): RedirectResponse
    {
        $service->ignore($line, $request->user(), $request->input('note'));

        return back()->with('success', __('reconciliation.flash.ignored'));
    }

    public function markAnonymous(Request $request, BankStatementLine $line, ReconciliationService $service): RedirectResponse
    {
        $service->markAnonymous($line, $request->user(), $request->input('note'));

        return back()->with('success', __('reconciliation.flash.anonymous'));
    }

    /**
     * @return array<string, mixed>
     */
    protected function presentLine(BankStatementLine $l): array
    {
        $match = $l->matches->first();

        return [
            'id' => $l->id,
            'import' => $l->import?->original_filename,
            'import_id' => $l->bank_statement_import_id,
            'currency' => $l->import?->currency ?? 'TZS',
            'txn_date' => $l->txn_date?->toDateString(),
            'bank_ref' => $l->bank_ref,
            'narration' => $l->narration,
            'amount' => $l->amount,
            'extracted_reference' => $l->extracted_reference,
            'extracted_phone' => $l->extracted_phone,
            'status' => Enums::present($l->status),
            'match' => $match ? [
                'id' => $match->id,
                'type' => Enums::present($match->match_type),
                'confidence' => $match->confidence,
                'state' => Enums::present($match->state),
                'state_name' => $match->state->name,
                'reasons' => $match->reasons ?? [],
                'proposed_by' => $match->proposer?->name,
                'proposed_by_id' => $match->proposed_by,
                'target' => $match->donation
                    ? ['kind' => 'donation', 'label' => $match->donation->donation_code]
                    : ($match->donationForm
                        ? ['kind' => 'form', 'label' => $match->donationForm->reference.' · '.$match->donationForm->donor_name]
                        : ($match->pledge
                            ? ['kind' => 'pledge', 'label' => $match->pledge->pledge_ref]
                            : null)),
            ] : null,
        ];
    }
}
