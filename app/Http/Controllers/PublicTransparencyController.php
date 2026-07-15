<?php

namespace App\Http\Controllers;

use App\Enum\CampaignStatus;
use App\Enum\DonationChannel;
use App\Models\Campaign;
use App\Models\Donation;
use App\Models\Fund;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Public transparency landing page. Everything rendered here is world-readable,
 * so only aggregates and a strictly anonymised gift register leave this
 * controller: no donor contact details, internal codes, references or gateway
 * identifiers — ever. Donors appear by name only when they chose ShowName AND
 * consented to public recognition; DoNotPublish donors are counted in totals
 * but never itemised. Figures are cached briefly so the page stays cheap under
 * public traffic.
 */
class PublicTransparencyController extends Controller
{
    protected const CACHE_TTL_MINUTES = 10;

    protected const REGISTER_ROWS = 60;

    protected const CAMPAIGN_ROWS = 6;

    public function index(): Response
    {
        $figures = Cache::remember(
            'transparency.public',
            now()->addMinutes(self::CACHE_TTL_MINUTES),
            fn () => [
                'stats' => $this->stats(),
                'monthly' => $this->monthly(),
                'funds' => $this->funds(),
                'channels' => $this->channels(),
                'campaigns' => $this->campaigns(),
                'gifts' => $this->gifts(),
                'generated_at' => now()->toIso8601String(),
            ],
        );

        return Inertia::render('Transparency', [
            ...$figures,
            'currency' => config('petra.default_currency'),
            'org' => config('petra.org'),
            'giving' => [
                ...config('petra.public_giving'),
                // Same long-lived signed link staff print on posters — lets a
                // visitor give by phone straight from the public page.
                'give_url' => URL::temporarySignedRoute(
                    'give.show',
                    now()->addDays(config('petra.give_link_ttl_days')),
                ),
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function stats(): array
    {
        $base = fn () => Donation::query()->effective();

        return [
            'year_total' => (float) $base()->whereDate('paid_at', '>=', now()->startOfYear())->sum('amount'),
            'all_time_total' => (float) $base()->sum('amount'),
            'gift_count' => $base()->count(),
            'supporter_count' => $base()->whereNotNull('donor_id')->distinct()->count('donor_id'),
        ];
    }

    /**
     * Twelve calendar months ending this month. Grouped in PHP so the query
     * stays portable across MySQL (dev) and SQLite (tests).
     *
     * @return array<int, array<string, mixed>>
     */
    protected function monthly(): array
    {
        $start = now()->subMonths(11)->startOfMonth();

        $totals = Donation::query()
            ->effective()
            ->whereDate('paid_at', '>=', $start)
            ->get(['paid_at', 'amount'])
            ->groupBy(fn (Donation $d) => $d->paid_at->format('Y-m'))
            ->map(fn ($group) => (float) $group->sum('amount'));

        return collect(range(0, 11))
            ->map(function (int $offset) use ($start, $totals) {
                $month = $start->copy()->addMonths($offset);

                return [
                    'label' => $month->isoFormat('MMM'),
                    'year' => $month->year,
                    'total' => $totals[$month->format('Y-m')] ?? 0.0,
                ];
            })
            ->all();
    }

    /**
     * Effective totals per fund, largest first. Gifts with no fund roll into a
     * general-support bucket so the shares always sum to the whole ledger.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function funds(): array
    {
        $totals = Donation::query()
            ->effective()
            ->selectRaw('fund_id, SUM(amount) AS total')
            ->groupBy('fund_id')
            ->pluck('total', 'fund_id');

        $names = Fund::query()
            ->whereIn('id', $totals->keys()->filter())
            ->pluck('name', 'id');

        return $this->shares($totals->mapWithKeys(fn ($total, $fundId) => [
            $fundId === null
                ? __('transparency.funds.general')
                : ($names[$fundId] ?? __('transparency.funds.general')) => (float) $total,
        ]));
    }

    /**
     * Effective totals per giving channel, largest first.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function channels(): array
    {
        $totals = Donation::query()
            ->effective()
            ->selectRaw('channel, SUM(amount) AS total')
            ->groupBy('channel')
            ->pluck('total', 'channel')
            ->mapWithKeys(fn ($total, $channel) => [
                DonationChannel::from((int) $channel)->label() => (float) $total,
            ]);

        return $this->shares($totals);
    }

    /**
     * Named totals -> [{name, total, percent}], sorted largest first.
     *
     * @param  \Illuminate\Support\Collection<string, float>  $totals
     * @return array<int, array<string, mixed>>
     */
    protected function shares($totals): array
    {
        $sum = (float) $totals->sum();

        return $totals
            ->sortDesc()
            ->map(fn (float $total, string $name) => [
                'name' => $name,
                'total' => $total,
                'percent' => $sum > 0 ? round($total / $sum * 100) : 0,
            ])
            ->values()
            ->all();
    }

    /**
     * Campaigns the organisation chose to publish, active ones first.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function campaigns(): array
    {
        return Campaign::query()
            ->where('is_public', true)
            ->whereIn('status', [CampaignStatus::Active->value, CampaignStatus::Completed->value])
            ->orderBy('status')
            ->orderByDesc('start_date')
            ->limit(self::CAMPAIGN_ROWS)
            ->get()
            ->map(fn (Campaign $c) => [
                'title' => $c->title,
                'description' => $c->description,
                'target_amount' => (float) $c->target_amount,
                'total_received' => (float) $c->total_received,
                'percent' => $c->progressPercent(),
                'is_active' => $c->status === CampaignStatus::Active,
                'status' => $c->status->label(),
            ])
            ->all();
    }

    /**
     * The public donation register: up to one year of the newest listable
     * donations, reduced to the five public-safe fields.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function gifts(): array
    {
        return Donation::query()
            ->publiclyListable()
            ->whereDate('paid_at', '>=', now()->subYear()->startOfDay())
            ->with([
                'donor:id,name,recognition_preference,consent_public_recognition',
                'campaign:id,title',
                'fund:id,name',
            ])
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->limit(self::REGISTER_ROWS)
            ->get()
            ->map(fn (Donation $d) => [
                'date' => $d->paid_at?->toDateString(),
                'amount' => (float) $d->amount,
                'channel' => $d->channel?->label(),
                'donor' => $d->donor?->publicLabel() ?? __('transparency.anonymous'),
                'allocation' => $d->campaign?->title ?? $d->fund?->name,
            ])
            ->all();
    }
}
