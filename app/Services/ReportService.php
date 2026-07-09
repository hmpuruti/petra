<?php

namespace App\Services;

use App\Enum\BankLineStatus;
use App\Enum\DonationChannel;
use App\Enum\DonationStatus;
use App\Enum\PledgeStatus;
use App\Enum\ReceiptStatus;
use App\Models\BankStatementImport;
use App\Models\BankStatementLine;
use App\Models\Campaign;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\Fund;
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
     * @return array<string, mixed>
     */
    public function dashboardStats(): array
    {
        $now = Carbon::now();

        $receivedThisMonth = (float) $this->effectiveDonations()
            ->whereBetween('paid_at', [$now->copy()->startOfMonth()->toDateString(), $now->copy()->endOfMonth()->toDateString()])
            ->sum('amount');

        $receivedThisYear = (float) $this->effectiveDonations()
            ->whereBetween('paid_at', [$now->copy()->startOfYear()->toDateString(), $now->copy()->endOfYear()->toDateString()])
            ->sum('amount');

        $outstandingPledges = (float) Pledge::outstanding()->sum('balance');

        $overduePledges = Pledge::outstanding()
            ->whereDate('expected_date', '<', $now->toDateString())
            ->count();

        $restricted = (float) $this->effectiveDonations()->where('is_restricted', true)->sum('amount');
        $unrestricted = (float) $this->effectiveDonations()->where('is_restricted', false)->sum('amount');

        return [
            'received_this_month' => $receivedThisMonth,
            'received_this_year' => $receivedThisYear,
            'pledged_outstanding' => $outstandingPledges,
            'overdue_pledges' => $overduePledges,
            'restricted_total' => $restricted,
            'unrestricted_total' => $unrestricted,
            'donors' => Donor::count(),
            'active_campaigns' => Campaign::active()->count(),
            'pending_approvals' => Donation::where('status', DonationStatus::Pending->value)->count(),
            'unreconciled_lines' => BankStatementLine::credits()->open()->count(),
            'receipts_issued' => Receipt::where('status', ReceiptStatus::Issued->value)->count(),
            'receiptable' => Donation::whereIn('status', [DonationStatus::Posted->value, DonationStatus::Reconciled->value])
                ->whereNull('receipt_id')->count(),
        ];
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
