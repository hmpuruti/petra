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
    /** Amount bands (in the statement currency) selectable from the toolbar. */
    protected const AMOUNT_BANDS = ['under_100k', '100k_1m', 'over_1m'];

    /** Sort orders selectable from the toolbar. */
    protected const SORTS = ['confidence', 'newest', 'amount'];

    public function index(Request $request): Response
    {
        $status = $request->string('status')->toString() ?: null;
        $search = $request->string('search')->trim()->toString() ?: null;

        $amountBand = in_array($request->input('amount_band'), self::AMOUNT_BANDS, true)
            ? $request->input('amount_band')
            : null;

        $sort = in_array($request->input('sort'), self::SORTS, true)
            ? $request->input('sort')
            : null;

        $filters = [
            'status' => $status,
            'search' => $search,
            'amount_band' => $amountBand,
            'sort' => $sort,
        ];

        // Shared search/amount-band filter so the stat badges count exactly the
        // universe the list shows. The status dimension stays per-context (the
        // list applies the selected status/open scope; each stat its own status).
        $applyFilters = function ($q) use ($search, $amountBand) {
            return $q
                ->when(
                    $search,
                    fn ($q, $v) => $q->where(
                        fn ($w) => $w->where('narration', 'like', '%'.$v.'%')
                            ->orWhere('bank_ref', 'like', '%'.$v.'%')
                            ->orWhere('extracted_reference', 'like', '%'.$v.'%')
                            ->orWhere('extracted_phone', 'like', '%'.$v.'%'),
                    ),
                )
                ->when($amountBand === 'under_100k', fn ($q) => $q->where('amount', '<', 100_000))
                ->when($amountBand === '100k_1m', fn ($q) => $q->whereBetween('amount', [100_000, 1_000_000]))
                ->when($amountBand === 'over_1m', fn ($q) => $q->where('amount', '>', 1_000_000));
        };

        $lines = BankStatementLine::query()
            ->credits()
            ->with([
                'import:id,original_filename,currency',
                'matches' => fn ($q) => $q->whereIn('state', [MatchState::Suggested->value, MatchState::Proposed->value])
                    ->with(['donation:id,donation_code,amount', 'donationForm:id,reference,donor_name,amount', 'pledge:id,pledge_ref,balance', 'proposer:id,name']),
            ])
            ->when(
                $status,
                fn ($q, $v) => $q->where('status', $v),
                fn ($q) => $q->open(),
            )
            ->tap($applyFilters)
            ->when($sort === 'amount', fn ($q) => $q->orderByDesc('amount'))
            ->when($sort === 'newest', fn ($q) => $q->orderByDesc('txn_date')->orderByDesc('id'))
            ->when(
                $sort === null || $sort === 'confidence',
                // Confidence is the default: highest-confidence active suggestion first,
                // lines without a suggestion fall to the bottom, then oldest-first,
                // and finally by id so pagination is stable across pages.
                fn ($q) => $q
                    ->orderByRaw('(select max(confidence) from reconciliation_matches
                        where reconciliation_matches.bank_statement_line_id = bank_statement_lines.id
                        and reconciliation_matches.state in (?, ?)) desc', [MatchState::Suggested->value, MatchState::Proposed->value])
                    ->orderBy('txn_date')
                    ->orderBy('id'),
            )
            ->paginate(15)
            ->withQueryString()
            ->through(fn (BankStatementLine $l) => $this->presentLine($l));

        // One grouped count over the shared filtered universe, keyed by status,
        // instead of a COUNT per badge. Missing statuses default to 0 so the
        // stats array keeps its exact shape.
        $counts = BankStatementLine::credits()
            ->tap($applyFilters)
            ->groupBy('status')
            ->selectRaw('status, count(*) as aggregate')
            ->pluck('aggregate', 'status');

        return Inertia::render('Reconciliation/Index', [
            'lines' => $lines,
            'filters' => $filters,
            'filterOptions' => ['statuses' => Enums::options(BankLineStatus::class)],
            'stats' => [
                'unmatched' => (int) $counts->get(BankLineStatus::Unmatched->value, 0),
                'suggested' => (int) $counts->get(BankLineStatus::Suggested->value, 0),
                'proposed' => (int) $counts->get(BankLineStatus::Proposed->value, 0),
                'matched' => (int) $counts->get(BankLineStatus::Matched->value, 0),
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
            'channel' => BankStatementLine::channelPresentation($l->source_channel),
            'counterparty_name' => $l->counterparty_name,
            'counterparty_institution' => $l->counterparty_institution,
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
