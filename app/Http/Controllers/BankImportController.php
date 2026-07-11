<?php

namespace App\Http\Controllers;

use App\Enum\BankImportStatus;
use App\Enum\BankLineStatus;
use App\Enum\LineDirection;
use App\Models\BankStatementImport;
use App\Models\BankStatementLine;
use App\Services\Bank\BankImportService;
use App\Services\Bank\ReconciliationService;
use App\Support\ActivityFeed;
use App\Support\Enums;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class BankImportController extends Controller
{
    public function index(): Response
    {
        $imports = BankStatementImport::query()
            ->with('importer:id,name')
            ->latest()
            ->paginate(12)
            ->through(fn (BankStatementImport $i) => [
                'id' => $i->id,
                'bank' => $i->bank,
                'original_filename' => $i->original_filename,
                'period_start' => $i->period_start?->toDateString(),
                'period_end' => $i->period_end?->toDateString(),
                'lines_count' => $i->lines_count,
                'duplicates_count' => $i->duplicates_count,
                'status' => Enums::present($i->status),
                'has_issues' => ! empty($i->validation_issues),
                'imported_by' => $i->importer?->name,
                'created_at' => $i->created_at?->toDateTimeString(),
            ]);

        return Inertia::render('BankImports/Index', [
            'imports' => $imports,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('BankImports/Create');
    }

    public function store(Request $request, BankImportService $service): RedirectResponse
    {
        $validated = $request->validate([
            'statement' => ['required', 'file', 'mimes:pdf', 'max:20480'],
            'bank' => ['required', Rule::in(['CRDB', 'M-Pesa'])],
        ]);

        $import = $service->import($request->file('statement'), $request->user(), $validated['bank']);

        $flash = match ($import->status) {
            BankImportStatus::Failed => ['error', __('bank.flash.failed')],
            BankImportStatus::NeedsReview => ['warning', __('bank.flash.needs_review')],
            default => ['success', __('bank.flash.processed', ['count' => $import->lines_count])],
        };

        return redirect()->route('bank-imports.show', $import)->with($flash[0], $flash[1]);
    }

    public function show(Request $request, BankStatementImport $bankImport): Response
    {
        $filters = $request->only(['status', 'direction']);

        $lines = $bankImport->lines()
            ->with(['matches' => fn ($q) => $q->whereIn('state', [\App\Enum\MatchState::Suggested->value, \App\Enum\MatchState::Proposed->value])])
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($filters['direction'] ?? null, fn ($q, $v) => $q->where('direction', $v))
            ->orderBy('row_no')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (BankStatementLine $l) => $this->presentLine($l));

        return Inertia::render('BankImports/Show', [
            'import' => [
                'id' => $bankImport->id,
                'bank' => $bankImport->bank,
                'original_filename' => $bankImport->original_filename,
                'account_no' => $bankImport->account_no,
                'currency' => $bankImport->currency,
                'statement_date' => $bankImport->statement_date?->toDateString(),
                'period_start' => $bankImport->period_start?->toDateString(),
                'period_end' => $bankImport->period_end?->toDateString(),
                'opening_balance' => $bankImport->opening_balance,
                'closing_balance' => $bankImport->closing_balance,
                'total_debit' => $bankImport->total_debit,
                'total_credit' => $bankImport->total_credit,
                'computed_total_debit' => $bankImport->computed_total_debit,
                'computed_total_credit' => $bankImport->computed_total_credit,
                'lines_count' => $bankImport->lines_count,
                'duplicates_count' => $bankImport->duplicates_count,
                'status' => Enums::present($bankImport->status),
                'validation_issues' => $bankImport->validation_issues ?? [],
                'imported_by' => $bankImport->importer?->name,
            ],
            'lines' => $lines,
            'filters' => $filters,
            'filterOptions' => [
                'statuses' => Enums::options(BankLineStatus::class),
            ],
            'activities' => ActivityFeed::for($bankImport),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function presentLine(BankStatementLine $l): array
    {
        $openMatch = $l->matches->first();

        return [
            'id' => $l->id,
            'row_no' => $l->row_no,
            'txn_date' => $l->txn_date?->toDateString(),
            'bank_ref' => $l->bank_ref,
            'narration' => $l->narration,
            'direction' => Enums::present($l->direction),
            'amount' => $l->amount,
            'balance' => $l->balance,
            'extracted_reference' => $l->extracted_reference,
            'extracted_phone' => $l->extracted_phone,
            'channel' => BankStatementLine::channelPresentation($l->source_channel),
            'counterparty_name' => $l->counterparty_name,
            'counterparty_institution' => $l->counterparty_institution,
            'status' => Enums::present($l->status),
            'match' => $openMatch ? [
                'id' => $openMatch->id,
                'type' => Enums::present($openMatch->match_type),
                'confidence' => $openMatch->confidence,
                'state' => Enums::present($openMatch->state),
            ] : null,
        ];
    }

    /**
     * Post the reviewed statement lines. Every unprocessed credit defaults to
     * "post" (it stays in the reconciliation queue); lines the officer flipped
     * to "skip" are marked Ignored through the shared reconciliation pathway so
     * the audit trail matches a manual ignore.
     */
    public function postLines(Request $request, BankStatementImport $bankImport, ReconciliationService $reconciliation): RedirectResponse
    {
        $openStatuses = [
            BankLineStatus::Unmatched->value,
            BankLineStatus::Suggested->value,
            BankLineStatus::Proposed->value,
        ];

        $validated = $request->validate([
            'skip' => ['array'],
            'skip.*' => [
                'integer',
                Rule::exists('bank_statement_lines', 'id')
                    ->where('bank_statement_import_id', $bankImport->id)
                    ->where('direction', LineDirection::Credit->value)
                    ->whereIn('status', $openStatuses),
            ],
        ]);

        $skipIds = array_values(array_unique($validated['skip'] ?? []));

        // Ignore the skipped lines and count what remains open atomically, so the
        // reported figures reflect a single consistent view (a concurrent post
        // can never make skipped + posted disagree with the ledger).
        [$skipped, $posted] = DB::transaction(function () use ($bankImport, $skipIds, $reconciliation, $request) {
            $lines = $bankImport->lines()
                ->credits()
                ->open()
                ->whereIn('id', $skipIds)
                ->get();

            foreach ($lines as $line) {
                $reconciliation->ignore($line, $request->user());
            }

            // skipped = lines actually transitioned this call; posted = the open
            // credits still remaining after the ignores landed.
            return [$lines->count(), $bankImport->lines()->credits()->open()->count()];
        });

        return redirect()
            ->route('bank-imports.show', $bankImport)
            ->with('success', __('bank.flash.posted', [
                'posted' => $posted,
                'skipped' => $skipped,
            ]));
    }
}
