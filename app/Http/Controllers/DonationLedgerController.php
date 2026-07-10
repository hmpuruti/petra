<?php

namespace App\Http\Controllers;

use App\Enum\DonationChannel;
use App\Enum\RecognitionPreference;
use App\Models\Campaign;
use App\Models\Donation;
use App\Support\Enums;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Donation ledger — a chronological register of effective (posted) donations
 * with a running balance. The balance is money-in accumulated in donation-date
 * order and is correct across pages: the opening balance for a page is the sum
 * of every effective amount that sorts before the page's first row.
 */
class DonationLedgerController extends Controller
{
    protected const PER_PAGE = 25;

    /** Columns exported to CSV, in order. */
    protected const COLUMNS = [
        'date', 'donation_code', 'reference', 'donor', 'channel', 'allocation', 'amount', 'running_balance',
    ];

    public function index(Request $request): Response|StreamedResponse
    {
        $filters = $this->filters($request);

        if ($request->query('export') === 'csv') {
            return $this->export($request, $filters);
        }

        $page = max(1, (int) $request->query('page', 1));
        $offset = ($page - 1) * self::PER_PAGE;

        // Opening balance for this page = sum of all effective amounts that sort
        // before the first row on the page, under the same filters/order. LIMIT
        // does not constrain a bare SUM() (the aggregate collapses before the
        // limit), so the leading rows are pulled in an ordered subquery and the
        // sum is taken around it.
        $opening = 0.0;
        if ($offset > 0) {
            $leading = $this->baseQuery($filters)
                ->orderBy('paid_at')
                ->orderBy('id')
                ->limit($offset)
                ->toBase()
                ->select('amount');

            $opening = (float) DB::query()->fromSub($leading, 'leading')->sum('amount');
        }

        $donations = $this->baseQuery($filters)
            ->with(['donor:id,name,recognition_preference', 'campaign:id,title', 'fund:id,name'])
            ->orderBy('paid_at')
            ->orderBy('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $running = $opening;
        $donations->through(function (Donation $d) use (&$running) {
            $running += (float) $d->amount;

            return $this->presentRow($d, $running);
        });

        return Inertia::render('Donations/Ledger', [
            'donations' => $donations,
            'filters' => $filters,
            'filterOptions' => [
                'channels' => Enums::options(DonationChannel::class),
                'campaigns' => Campaign::orderBy('title')->get(['id', 'title'])
                    ->map(fn (Campaign $c) => ['value' => $c->id, 'label' => $c->title]),
            ],
        ]);
    }

    /**
     * Stream the full filtered set as a CSV download (no pagination). The
     * running balance accumulates row by row in donation-date order.
     *
     * @param  array<string, mixed>  $filters
     */
    protected function export(Request $request, array $filters): StreamedResponse
    {
        activity()
            ->causedBy($request->user())
            ->withProperties(['filters' => array_filter($filters, fn ($v) => $v !== null)])
            ->log('donation_ledger_exported');

        $filename = 'petra-donation-ledger-'.now()->format('Y-m-d').'.csv';

        $header = array_map(fn (string $c) => __('ledger.columns.'.$c), self::COLUMNS);

        return response()->streamDownload(function () use ($filters, $header) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $header);

            $running = 0.0;
            $this->baseQuery($filters)
                ->with(['donor:id,name,recognition_preference', 'campaign:id,title', 'fund:id,name'])
                ->orderBy('paid_at')
                ->orderBy('id')
                ->chunk(500, function ($chunk) use ($out, &$running) {
                    foreach ($chunk as $d) {
                        $running += (float) $d->amount;
                        fputcsv($out, [
                            $d->paid_at?->toDateString(),
                            $d->donation_code,
                            $d->reference,
                            $this->donorLabel($d),
                            $d->channel?->label(),
                            $this->allocation($d),
                            number_format((float) $d->amount, 2, '.', ''),
                            number_format($running, 2, '.', ''),
                        ]);
                    }
                });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    /**
     * Base query: effective donations only, with the ledger filters applied.
     * Ordering is added by the caller so the sum/paginate paths stay in sync.
     *
     * @param  array<string, mixed>  $filters
     */
    protected function baseQuery(array $filters): Builder
    {
        return Donation::query()
            ->effective()
            ->when($filters['from'] ?? null, fn (Builder $q, $v) => $q->whereDate('paid_at', '>=', $v))
            ->when($filters['to'] ?? null, fn (Builder $q, $v) => $q->whereDate('paid_at', '<=', $v))
            ->when($filters['channel'] ?? null, fn (Builder $q, $v) => $q->where('channel', $v))
            ->when($filters['campaign'] ?? null, fn (Builder $q, $v) => $q->where('campaign_id', $v));
    }

    /**
     * @return array<string, mixed>
     */
    protected function filters(Request $request): array
    {
        return [
            'from' => $request->query('from') ?: null,
            'to' => $request->query('to') ?: null,
            'channel' => $request->query('channel') ?: null,
            'campaign' => $request->query('campaign') ?: null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function presentRow(Donation $d, float $runningBalance): array
    {
        return [
            'id' => $d->id,
            'date' => $d->paid_at?->toDateString(),
            'donation_code' => $d->donation_code,
            'reference' => $d->reference,
            'donor' => [
                'id' => $d->donor_id,
                'name' => $this->donorLabel($d),
            ],
            'channel' => Enums::present($d->channel),
            'allocation' => $this->allocation($d),
            'amount' => $d->amount,
            'running_balance' => $runningBalance,
        ];
    }

    /**
     * Donor name, respecting the anonymous recognition preference.
     */
    protected function donorLabel(Donation $d): string
    {
        if ($d->donor === null) {
            return __('ledger.anonymous_donor');
        }

        return $d->donor->recognition_preference === RecognitionPreference::Anonymous
            ? __('ledger.anonymous_donor')
            : $d->donor->name;
    }

    /**
     * Campaign or fund the gift is allocated to, when restricted.
     */
    protected function allocation(Donation $d): ?string
    {
        return $d->campaign?->title ?? $d->fund?->name;
    }
}
