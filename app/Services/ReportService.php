<?php

namespace App\Services;

use App\Enum\BankLineStatus;
use App\Enum\DonationChannel;
use App\Enum\DonationStatus;
use App\Enum\GrantStatus;
use App\Enum\ReceiptStatus;
use App\Models\BankStatementImport;
use App\Models\BankStatementLine;
use App\Models\Campaign;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\Fund;
use App\Models\Grant;
use App\Models\InKindDonation;
use App\Models\Pledge;
use App\Models\Project;
use App\Models\Receipt;
use App\Support\Enums;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Read-model for dashboards and reports (spec section 8). Everything derives
 * from the ledger — effective donations only (posted/reconciled/receipted),
 * voided money never counts.
 */
class ReportService
{
    protected function effectiveDonations()
    {
        return Donation::query()->whereIn('status', DonationStatus::effectiveValues());
    }

    /**
     * Start of the current financial year. Tanzania's fiscal year runs July → June,
     * so anything from 1 July of the current-or-prior calendar year forward counts
     * as "this year" on the dashboard.
     */
    protected function financialYearStart(?Carbon $on = null): Carbon
    {
        $on = ($on ?? Carbon::now())->copy();
        $year = $on->month >= 7 ? $on->year : $on->year - 1;

        return Carbon::create($year, 7, 1)->startOfDay();
    }

    /**
     * Effective donations received within a date window (inclusive of both ends).
     */
    protected function receivedBetween(Carbon $start, Carbon $end): float
    {
        return (float) $this->effectiveDonations()
            ->whereBetween('paid_at', [$start->toDateString(), $end->toDateString()])
            ->sum('amount');
    }

    /**
     * Percentage change of $current over $previous, rounded to one decimal.
     * Returns null when there is no baseline to compare against.
     */
    protected function deltaPercent(float $current, float $previous): ?float
    {
        if ($previous <= 0.0) {
            return null;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }

    /**
     * @return array<string, mixed>
     */
    public function dashboardStats(): array
    {
        $now = Carbon::now();

        $monthStart = $now->copy()->startOfMonth();
        $prevMonthStart = $now->copy()->subMonthNoOverflow()->startOfMonth();
        $prevMonthEnd = $now->copy()->subMonthNoOverflow()->endOfMonth();

        $receivedThisMonth = $this->receivedBetween($monthStart, $now->copy()->endOfMonth());
        $receivedPrevMonth = $this->receivedBetween($prevMonthStart, $prevMonthEnd);

        $fyStart = $this->financialYearStart($now);
        $prevFyStart = $this->financialYearStart($fyStart->copy()->subDay());

        $receivedThisYear = $this->receivedBetween($fyStart, $now);
        // Same elapsed window one financial year earlier — a like-for-like baseline.
        $receivedPrevYear = $this->receivedBetween($prevFyStart, $now->copy()->subYearNoOverflow());

        $donationsThisMonth = $this->effectiveDonations()
            ->whereBetween('paid_at', [$monthStart->toDateString(), $now->copy()->endOfMonth()->toDateString()])
            ->count();

        $outstandingPledges = (float) Pledge::outstanding()->sum('balance');
        $openPledges = Pledge::outstanding()->get(['id', 'donor_id', 'expected_date', 'balance']);

        $overdue = $openPledges->filter(fn (Pledge $p) => $p->expected_date && $p->expected_date->isBefore($now->copy()->startOfDay()));
        $oldestOverdueDays = $overdue
            ->map(fn (Pledge $p) => (int) $p->expected_date->startOfDay()->diffInDays($now->copy()->startOfDay()))
            ->max() ?? 0;

        $restricted = (float) $this->effectiveDonations()->where('is_restricted', true)->sum('amount');
        $unrestricted = (float) $this->effectiveDonations()->where('is_restricted', false)->sum('amount');

        return [
            'received_this_month' => $receivedThisMonth,
            'received_this_month_delta' => $this->deltaPercent($receivedThisMonth, $receivedPrevMonth),
            'gifts_this_month' => $donationsThisMonth,
            'received_this_year' => $receivedThisYear,
            'received_this_year_delta' => $this->deltaPercent($receivedThisYear, $receivedPrevYear),
            'pledged_outstanding' => $outstandingPledges,
            'open_pledges' => $openPledges->count(),
            'pledge_donors' => $openPledges->pluck('donor_id')->filter()->unique()->count(),
            'overdue_pledges' => $overdue->count(),
            'oldest_overdue_days' => (int) $oldestOverdueDays,
            'restricted_total' => $restricted,
            'unrestricted_total' => $unrestricted,
            'donors' => Donor::count(),
            'active_campaigns' => Campaign::active()->count(),
            'pending_approvals' => Donation::where('status', DonationStatus::Pending->value)->count(),
            'unreconciled_lines' => BankStatementLine::credits()->open()->count(),
            'receipts_issued' => Receipt::where('status', ReceiptStatus::Issued->value)->count(),
            'receiptable' => Donation::whereIn('status', [DonationStatus::Posted->value, DonationStatus::Reconciled->value])
                ->whereNull('receipt_id')->count(),
            'in_kind_this_year' => InKindDonation::whereBetween('created_at', [$fyStart, $now])->count(),
            'grants_in_progress' => Grant::whereNotIn('status', [GrantStatus::Rejected->value, GrantStatus::Closed->value])->count(),
        ];
    }

    /**
     * The 7 most recent donations for the dashboard ledger preview.
     *
     * @return array<int, array<string, mixed>>
     */
    public function latestLedgerEntries(int $limit = 7): array
    {
        return Donation::with(['donor:id,donor_code,name', 'pledge:id,pledge_ref', 'campaign:id,title', 'fund:id,name'])
            ->latest()
            ->limit($limit)
            ->get()
            ->map(fn (Donation $d) => [
                'id' => $d->id,
                'donation_code' => $d->donation_code,
                'donor' => $d->donor?->name,
                'context' => $this->ledgerContextLine($d),
                'amount' => $d->amount,
                'currency' => $d->currency,
                'channel' => Enums::present($d->channel),
                'status' => Enums::present($d->status),
            ])
            ->all();
    }

    /**
     * A short human line describing where a donation came from — pledge, campaign,
     * fund or channel — mirroring the "context" copy in the mockup.
     */
    protected function ledgerContextLine(Donation $d): ?string
    {
        return match (true) {
            $d->pledge !== null => __('reports.dashboard.ledger_context.pledge', ['ref' => $d->pledge->pledge_ref]),
            $d->campaign !== null => __('reports.dashboard.ledger_context.campaign', ['title' => $d->campaign->title]),
            $d->fund !== null => $d->fund->name,
            $d->reference !== null && $d->reference !== '' => $d->reference,
            default => $d->channel?->label(),
        };
    }

    /**
     * Effective donations per month for the trailing 12 months.
     *
     * @return array{categories: array<int, string>, totals: array<int, float>}
     */
    public function monthlyTrend(int $months = 12): array
    {
        $start = Carbon::now()->startOfMonth()->subMonths($months - 1);

        $rows = $this->effectiveDonations()
            ->whereNotNull('paid_at')
            ->whereDate('paid_at', '>=', $start->toDateString())
            ->get(['paid_at', 'amount'])
            ->groupBy(fn (Donation $d) => $d->paid_at->format('Y-m'));

        $categories = [];
        $totals = [];
        for ($i = 0; $i < $months; $i++) {
            $month = $start->copy()->addMonths($i);
            $key = $month->format('Y-m');
            $categories[] = $month->format('M y');
            $totals[] = round((float) ($rows->get($key)?->sum('amount') ?? 0), 2);
        }

        return ['categories' => $categories, 'totals' => $totals];
    }

    /**
     * Income trend for the dashboard chart, keyed by the selected range:
     *   fy  — financial year to date (default), one bar per month since 1 July
     *   12m — trailing 12 months
     *   all — every month from the first effective donation to now
     *
     * @return array{categories: array<int, string>, totals: array<int, float>}
     */
    public function trend(string $range = 'fy'): array
    {
        $now = Carbon::now();

        $start = match ($range) {
            '12m' => $now->copy()->startOfMonth()->subMonths(11),
            'all' => $this->firstEffectiveMonth(),
            default => $this->financialYearStart($now),
        };

        return $this->monthlyBuckets($start->copy()->startOfMonth(), $now->copy()->startOfMonth());
    }

    /**
     * First month that carries an effective donation, defaulting to the current
     * month when the ledger is empty so "all time" always renders at least one bar.
     */
    protected function firstEffectiveMonth(): Carbon
    {
        $earliest = $this->effectiveDonations()
            ->whereNotNull('paid_at')
            ->min('paid_at');

        return $earliest ? Carbon::parse($earliest)->startOfMonth() : Carbon::now()->startOfMonth();
    }

    /**
     * Sum effective donations into one bucket per calendar month across the
     * inclusive [$start, $end] range.
     *
     * @return array{categories: array<int, string>, totals: array<int, float>}
     */
    protected function monthlyBuckets(Carbon $start, Carbon $end): array
    {
        $rows = $this->effectiveDonations()
            ->whereNotNull('paid_at')
            ->whereDate('paid_at', '>=', $start->toDateString())
            ->get(['paid_at', 'amount'])
            ->groupBy(fn (Donation $d) => $d->paid_at->format('Y-m'));

        $categories = [];
        $totals = [];
        $cursor = $start->copy();
        while ($cursor->lessThanOrEqualTo($end)) {
            $key = $cursor->format('Y-m');
            $categories[] = $cursor->format('M y');
            $totals[] = round((float) ($rows->get($key)?->sum('amount') ?? 0), 2);
            $cursor->addMonth();
        }

        return ['categories' => $categories, 'totals' => $totals];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function byChannel(): array
    {
        return $this->groupedTotals('channel')
            ->map(fn ($row) => [
                'label' => DonationChannel::tryFrom((int) $row->group_key)?->label() ?? (string) $row->group_key,
                'count' => (int) $row->cnt,
                'total' => (float) $row->total,
            ])->values()->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function byFund(): array
    {
        $funds = Fund::pluck('name', 'id');

        return $this->groupedTotals('fund_id')
            ->map(fn ($row) => [
                'label' => $row->group_key ? ($funds[$row->group_key] ?? __('reports.labels.unallocated')) : __('reports.labels.unallocated'),
                'count' => (int) $row->cnt,
                'total' => (float) $row->total,
            ])->values()->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function byCampaign(): array
    {
        $campaigns = Campaign::pluck('title', 'id');

        return $this->groupedTotals('campaign_id')
            ->map(fn ($row) => [
                'label' => $row->group_key ? ($campaigns[$row->group_key] ?? __('reports.labels.unallocated')) : __('reports.labels.unallocated'),
                'count' => (int) $row->cnt,
                'total' => (float) $row->total,
            ])->values()->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function byProject(): array
    {
        $projects = Project::pluck('name', 'id');

        return $this->groupedTotals('project_id')
            ->filter(fn ($row) => $row->group_key)
            ->map(fn ($row) => [
                'label' => $projects[$row->group_key] ?? ('#'.$row->group_key),
                'count' => (int) $row->cnt,
                'total' => (float) $row->total,
            ])->values()->all();
    }

    protected function groupedTotals(string $column): Collection
    {
        return $this->effectiveDonations()
            ->selectRaw("{$column} as group_key, count(*) as cnt, sum(amount) as total")
            ->groupBy($column)
            ->orderByDesc('total')
            ->get();
    }

    /**
     * Outstanding pledge balances bucketed by days overdue (spec 5C).
     *
     * @return array{buckets: array<string, float>, rows: array<int, array<string, mixed>>, total: float}
     */
    public function pledgeAging(): array
    {
        $pledges = Pledge::query()->outstanding()->with('donor:id,donor_code,name')->get();

        $buckets = ['b0_30' => 0.0, 'b31_60' => 0.0, 'b61_90' => 0.0, 'b90_plus' => 0.0];
        $rows = [];

        foreach ($pledges as $p) {
            $days = ($p->expected_date && $p->expected_date->isPast())
                ? (int) $p->expected_date->diffInDays(now())
                : 0;

            $bucket = match (true) {
                $days <= 30 => 'b0_30',
                $days <= 60 => 'b31_60',
                $days <= 90 => 'b61_90',
                default => 'b90_plus',
            };

            $buckets[$bucket] += (float) $p->balance;

            $rows[] = [
                'id' => $p->id,
                'pledge_ref' => $p->pledge_ref,
                'donor' => $p->donor?->name,
                'donor_code' => $p->donor?->donor_code,
                'balance' => $p->balance,
                'expected_date' => $p->expected_date?->toDateString(),
                'days_overdue' => $days,
                'bucket' => $bucket,
                'status' => Enums::present($p->status),
            ];
        }

        return ['buckets' => $buckets, 'rows' => $rows, 'total' => array_sum($buckets)];
    }

    /**
     * @return array<string, mixed>
     */
    public function reconciliationSummary(): array
    {
        $statuses = [];
        foreach (BankLineStatus::cases() as $status) {
            $statuses[] = [
                'label' => $status->label(),
                'count' => BankStatementLine::where('status', $status->value)->count(),
            ];
        }

        return [
            'imports' => BankStatementImport::count(),
            'lines' => BankStatementLine::count(),
            'statuses' => $statuses,
        ];
    }

    /**
     * CSV rows (header + data) for an exportable report.
     *
     * @return array<int, array<int, string|int|float|null>>
     */
    public function exportRows(string $report): array
    {
        return match ($report) {
            'donations' => $this->donationLedgerRows(),
            'by_channel' => $this->simpleRows($this->byChannel(), __('reports.sections.by_channel')),
            'by_fund' => $this->simpleRows($this->byFund(), __('reports.sections.by_fund')),
            'by_campaign' => $this->simpleRows($this->byCampaign(), __('reports.sections.by_campaign')),
            'by_project' => $this->simpleRows($this->byProject(), __('reports.sections.by_project')),
            'pledge_aging' => $this->agingRows(),
            default => throw new \InvalidArgumentException("Unknown report [{$report}]."),
        };
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    protected function donationLedgerRows(): array
    {
        $rows = [['Code', 'Donor', 'Amount', 'Currency', 'Channel', 'Status', 'Reference', 'External Ref', 'Paid', 'Campaign', 'Fund', 'Restricted']];

        Donation::with(['donor:id,name', 'campaign:id,title', 'fund:id,name'])
            ->orderBy('id')
            ->chunk(500, function ($donations) use (&$rows) {
                foreach ($donations as $d) {
                    $rows[] = [
                        $d->donation_code,
                        $d->donor?->name,
                        (string) $d->amount,
                        $d->currency,
                        $d->channel?->label(),
                        $d->status->label(),
                        $d->reference,
                        $d->external_txn_id,
                        $d->paid_at?->toDateString(),
                        $d->campaign?->title,
                        $d->fund?->name,
                        $d->is_restricted ? 'yes' : 'no',
                    ];
                }
            });

        return $rows;
    }

    /**
     * @param  array<int, array<string, mixed>>  $data
     * @return array<int, array<int, mixed>>
     */
    protected function simpleRows(array $data, string $label): array
    {
        $rows = [[$label, 'Count', 'Total']];
        foreach ($data as $row) {
            $rows[] = [$row['label'], $row['count'], (string) $row['total']];
        }

        return $rows;
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    protected function agingRows(): array
    {
        $aging = $this->pledgeAging();
        $rows = [['Pledge', 'Donor', 'Balance', 'Expected', 'Days Overdue']];
        foreach ($aging['rows'] as $r) {
            $rows[] = [$r['pledge_ref'], $r['donor'], (string) $r['balance'], $r['expected_date'], $r['days_overdue']];
        }

        return $rows;
    }
}
