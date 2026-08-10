<script setup>
import { computed, onMounted, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import VueApexCharts from 'vue3-apexcharts';
import AppLayout from '@/Layouts/AppLayout.vue';
import Card from '@/Components/UI/Card.vue';
import Badge from '@/Components/UI/Badge.vue';
import Icon from '@/Components/UI/Icon.vue';
import ProgressBar from '@/Components/UI/ProgressBar.vue';
import Skeleton from '@/Components/UI/Skeleton.vue';
import EmptyState from '@/Components/UI/EmptyState.vue';
import TertiaryButton from '@/Components/TertiaryButton.vue';
import { useI18n } from '@/composables/useI18n';
import { usePermissions } from '@/composables/usePermissions';

const props = defineProps({
    stats: { type: Object, required: true },
    trend: { type: Object, required: true },
    range: { type: String, default: 'fy' },
    topCampaigns: { type: Array, default: () => [] },
    pledgesDueSoon: { type: Array, default: () => [] },
    latestEntries: { type: Array, default: () => [] },
});

const page = usePage();
const { t } = useI18n();
const { role, can } = usePermissions();

const user = computed(() => page.props.auth?.user);
const firstName = computed(() => (user.value?.name ?? '').split(' ')[0]);
const money = (v) => 'TZS ' + Number(v ?? 0).toLocaleString();
// Compact figure for the smaller KPI cards (24.1M / 350k / 900).
const compact = (v) => {
    const n = Number(v ?? 0);
    if (n >= 1_000_000) return (n / 1_000_000).toFixed(1) + 'M';
    if (n >= 1_000) return Math.round(n / 1_000) + 'k';
    return n.toLocaleString();
};
const num = (v) => Number(v ?? 0).toLocaleString();

// Chart renders after mount; a skeleton holds the space so nothing shifts.
const chartReady = ref(false);
onMounted(() => requestAnimationFrame(() => (chartReady.value = true)));

// Delta chip helper: positive => up (green), negative => down (red), null => hidden.
const deltaTone = (d) => (d === null || d === undefined ? null : d >= 0 ? 'up' : 'down');
const deltaLabel = (d) => (d >= 0 ? '+' : '') + Number(d).toFixed(1) + '%';

// The three secondary KPI cards, each gated by capability like the old sub-stats.
const receivedMonthDelta = computed(() => props.stats.received_this_month_delta);
const canViewReports = computed(() => can('view_reports'));

// Income chart range control.
const activeRange = ref(props.range);
const rangeReloading = ref(false);
const ranges = [
    { key: 'fy', label: 'reports.dashboard.range_fy' },
    { key: '12m', label: 'reports.dashboard.range_12m' },
    { key: 'all', label: 'reports.dashboard.range_all' },
];
const selectRange = (key) => {
    if (key === activeRange.value) return;
    activeRange.value = key;
    rangeReloading.value = true;
    router.get(
        route('dashboard'),
        { range: key },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            only: ['trend', 'range'],
            onFinish: () => (rangeReloading.value = false),
        },
    );
};

// Operational counters for the Operations panel — order mirrors the mockup.
const opsStats = computed(() =>
    [
        { key: 'unreconciled_lines', value: num(props.stats.unreconciled_lines), cap: 'reconcile', attention: true, href: route('reconciliation.index') },
        { key: 'pending_approvals', value: num(props.stats.pending_approvals), cap: 'approve_donations', href: route('donations.index', { status: 1 }) },
        { key: 'receiptable', value: num(props.stats.receiptable), cap: 'issue_receipts', href: route('donations.index') },
        { key: 'receipts_issued', value: num(props.stats.receipts_issued), cap: 'issue_receipts' },
        { key: 'donors', value: num(props.stats.donors), cap: 'view', href: route('donors.index') },
        { key: 'active_campaigns', value: num(props.stats.active_campaigns), cap: 'view', href: route('campaigns.index') },
        { key: 'in_kind_this_year', value: num(props.stats.in_kind_this_year), cap: 'view' },
        { key: 'grants_in_progress', value: num(props.stats.grants_in_progress), cap: 'view' },
    ].filter((c) => can(c.cap)),
);

const chartOptions = computed(() => ({
    chart: { toolbar: { show: false }, fontFamily: 'inherit', animations: { speed: 200 } },
    colors: ['#D4A72C'],
    plotOptions: { bar: { borderRadius: 3, columnWidth: '55%' } },
    dataLabels: { enabled: false },
    xaxis: { categories: props.trend.categories, labels: { style: { colors: '#7C8AA0' } }, axisBorder: { show: false }, axisTicks: { show: false } },
    yaxis: {
        labels: {
            style: { colors: '#7C8AA0' },
            formatter: (v) => (v >= 1_000_000 ? (v / 1_000_000).toFixed(1) + 'M' : v >= 1_000 ? (v / 1_000).toFixed(0) + 'k' : v),
        },
    },
    grid: { borderColor: '#E7ECF2' },
    tooltip: { y: { formatter: (v) => 'TZS ' + Number(v).toLocaleString() } },
}));

const chartSeries = computed(() => [{ name: 'TZS', data: props.trend.totals }]);
</script>

<template>
    <AppLayout title="Dashboard">
        <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            <div class="sm:flex sm:items-end sm:justify-between">
                <div>
                    <h1 class="text-title font-bold text-neutral-900">
                        {{ t('reports.dashboard.welcome', { name: firstName }) }}
                    </h1>
                    <p v-if="role" class="mt-1 text-sm text-neutral-500">{{ role.label }} · Petra Elderly Centre</p>
                </div>
                <Link v-if="canViewReports" :href="route('reports.index')">
                    <TertiaryButton>
                        {{ t('reports.dashboard.go_reports') }}
                        <Icon name="chevron-right" size="sm" />
                    </TertiaryButton>
                </Link>
            </div>

            <!-- KPI row: hero + three secondary cards -->
            <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-[1.25fr_1fr_1fr_1fr]">
                <!-- Hero: the one figure that matters -->
                <div class="relative overflow-hidden rounded-[10px] border border-charcoal-800 bg-gradient-to-b from-[#33322F] to-[#21201E] px-5 py-4 text-white shadow-raised">
                    <div
                        class="pointer-events-none absolute inset-0 [background-image:radial-gradient(rgb(255_255_255/0.16)_1px,transparent_1.3px)] [background-size:14px_14px] [mask-image:linear-gradient(100deg,transparent_52%,#000_92%)]"
                        aria-hidden="true"
                    />
                    <p class="text-xs font-bold uppercase tracking-wider text-gold-400">{{ t('reports.dashboard.received_this_year') }}</p>
                    <p class="mt-1.5 text-[26px] font-bold leading-tight tabular-nums tracking-tight">
                        {{ money(stats.received_this_year) }}
                    </p>
                    <div class="mt-2 flex items-center gap-2 text-xs text-white/60">
                        <span
                            v-if="deltaTone(stats.received_this_year_delta)"
                            class="inline-flex items-center gap-1 rounded-full bg-white/[0.16] px-2 py-0.5 text-[11.5px] font-semibold text-white"
                        >
                            <span aria-hidden="true">{{ stats.received_this_year_delta >= 0 ? '▲' : '▼' }}</span>
                            {{ deltaLabel(stats.received_this_year_delta) }}
                        </span>
                        <span>{{ t('reports.dashboard.received_this_year_note') }}</span>
                    </div>
                </div>

                <!-- This month -->
                <div v-if="canViewReports" class="rounded-[10px] border border-neutral-150 bg-white px-5 py-4 shadow-card">
                    <p class="text-xs font-medium text-neutral-400">{{ t('reports.dashboard.received_this_month') }}</p>
                    <p class="mt-1.5 text-[26px] font-bold leading-tight tabular-nums tracking-tight text-neutral-900">
                        <span class="mr-1 align-baseline text-[13px] font-semibold text-neutral-400">TZS</span>{{ compact(stats.received_this_month) }}
                    </p>
                    <div class="mt-2 flex items-center gap-2 text-xs text-neutral-400">
                        <span
                            v-if="deltaTone(receivedMonthDelta) === 'up'"
                            class="inline-flex items-center gap-1 rounded-full bg-success-50 px-2 py-0.5 text-[11.5px] font-semibold text-success-600"
                        >
                            <span aria-hidden="true">▲</span>{{ deltaLabel(receivedMonthDelta) }}
                        </span>
                        <span
                            v-else-if="deltaTone(receivedMonthDelta) === 'down'"
                            class="inline-flex items-center gap-1 rounded-full bg-danger-50 px-2 py-0.5 text-[11.5px] font-semibold text-danger-600"
                        >
                            <span aria-hidden="true">▼</span>{{ deltaLabel(receivedMonthDelta) }}
                        </span>
                        <span>{{ t('reports.dashboard.gifts_this_month', { count: num(stats.gifts_this_month) }) }}</span>
                    </div>
                </div>

                <!-- Pledged & unpaid -->
                <div class="rounded-[10px] border border-neutral-150 bg-white px-5 py-4 shadow-card">
                    <p class="text-xs font-medium text-neutral-400">{{ t('reports.dashboard.pledged_outstanding') }}</p>
                    <p class="mt-1.5 text-[26px] font-bold leading-tight tabular-nums tracking-tight text-neutral-900">
                        <span class="mr-1 align-baseline text-[13px] font-semibold text-neutral-400">TZS</span>{{ compact(stats.pledged_outstanding) }}
                    </p>
                    <div class="mt-2 flex items-center gap-2 text-xs text-neutral-400">
                        <span class="inline-flex items-center rounded-full bg-warning-50 px-2 py-0.5 text-[11.5px] font-semibold text-warning-600">
                            {{ t('reports.dashboard.open_pledges', { count: num(stats.open_pledges) }) }}
                        </span>
                        <span>{{ t('reports.dashboard.pledge_donors', { count: num(stats.pledge_donors) }) }}</span>
                    </div>
                </div>

                <!-- Overdue pledges -->
                <div class="rounded-[10px] border border-neutral-150 bg-white px-5 py-4 shadow-card">
                    <p class="text-xs font-medium text-neutral-400">{{ t('reports.dashboard.overdue_pledges') }}</p>
                    <p class="mt-1.5 text-[26px] font-bold leading-tight tabular-nums tracking-tight" :class="stats.overdue_pledges > 0 ? 'text-danger-600' : 'text-neutral-900'">
                        {{ num(stats.overdue_pledges) }}
                    </p>
                    <div class="mt-2 flex items-center gap-2 text-xs text-neutral-400">
                        <span
                            v-if="stats.overdue_pledges > 0"
                            class="inline-flex items-center rounded-full bg-danger-50 px-2 py-0.5 text-[11.5px] font-semibold text-danger-600"
                        >
                            {{ t('reports.dashboard.oldest_overdue', { count: num(stats.oldest_overdue_days) }) }}
                        </span>
                    </div>
                </div>
            </div>

            <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-3">
                <!-- Left column: chart + ledger -->
                <div class="space-y-6 lg:col-span-2">
                    <div class="rounded-[10px] border border-neutral-150 bg-white shadow-card">
                        <div class="flex items-center justify-between border-b border-neutral-100 px-5 py-3.5">
                            <div>
                                <h3 class="text-sm font-semibold text-neutral-900">{{ t('reports.dashboard.income') }}</h3>
                                <p class="mt-0.5 text-xs text-neutral-400">{{ t('reports.dashboard.income_sub') }}</p>
                            </div>
                            <div class="inline-flex gap-0.5 rounded-lg border border-neutral-100 bg-neutral-50 p-0.5" role="tablist">
                                <button
                                    v-for="r in ranges"
                                    :key="r.key"
                                    type="button"
                                    role="tab"
                                    :aria-selected="activeRange === r.key"
                                    class="rounded-md px-3 py-1 text-xs font-semibold transition-colors"
                                    :class="activeRange === r.key ? 'bg-white text-neutral-900 shadow-card' : 'text-neutral-500 hover:text-neutral-700'"
                                    @click="selectRange(r.key)"
                                >
                                    {{ t(r.label) }}
                                </button>
                            </div>
                        </div>
                        <div class="px-3 pb-2 pt-3">
                            <VueApexCharts v-if="chartReady && !rangeReloading" type="bar" height="230" :options="chartOptions" :series="chartSeries" />
                            <div v-else class="px-4 py-8" style="height: 230px">
                                <Skeleton :lines="5" />
                            </div>
                        </div>
                    </div>

                    <!-- Latest ledger entries -->
                    <div v-if="can('view')" class="rounded-[10px] border border-neutral-150 bg-white shadow-card">
                        <div class="flex items-center justify-between border-b border-neutral-100 px-5 py-3.5">
                            <div>
                                <h3 class="text-sm font-semibold text-neutral-900">{{ t('reports.dashboard.latest_entries') }}</h3>
                                <p class="mt-0.5 text-xs text-neutral-400">{{ t('reports.dashboard.latest_entries_sub') }}</p>
                            </div>
                            <Link :href="route('donations.index')">
                                <TertiaryButton>
                                    {{ t('reports.dashboard.view_ledger') }}
                                    <Icon name="chevron-right" size="sm" />
                                </TertiaryButton>
                            </Link>
                        </div>
                        <EmptyState
                            v-if="latestEntries.length === 0"
                            class="p-6"
                            icon="banknotes"
                            :title="t('reports.dashboard.none_recorded')"
                        />
                        <div v-else class="overflow-x-auto">
                            <table class="w-full border-collapse">
                                <thead>
                                    <tr>
                                        <th class="border-b border-neutral-100 bg-neutral-25 px-5 py-2.5 text-left text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('reports.dashboard.col_reference') }}</th>
                                        <th class="border-b border-neutral-100 bg-neutral-25 px-5 py-2.5 text-left text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('reports.dashboard.col_donor') }}</th>
                                        <th class="border-b border-neutral-100 bg-neutral-25 px-5 py-2.5 text-left text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('reports.dashboard.col_channel') }}</th>
                                        <th class="border-b border-neutral-100 bg-neutral-25 px-5 py-2.5 text-right text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('reports.dashboard.col_amount', { currency: 'TZS' }) }}</th>
                                        <th class="border-b border-neutral-100 bg-neutral-25 px-5 py-2.5 text-left text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('reports.dashboard.col_status') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr
                                        v-for="d in latestEntries"
                                        :key="d.id"
                                        class="cursor-pointer border-b border-neutral-50 transition-colors last:border-b-0 hover:bg-neutral-25"
                                        @click="router.visit(route('donations.show', d.id))"
                                    >
                                        <td class="whitespace-nowrap px-5 py-2.5 font-mono text-xs tabular-nums text-neutral-400">{{ d.donation_code }}</td>
                                        <td class="px-5 py-2.5">
                                            <div class="text-sm font-semibold text-neutral-900">{{ d.donor ?? t('reports.dashboard.anonymous_donor') }}</div>
                                            <div v-if="d.context" class="mt-0.5 text-[11.5px] text-neutral-400">{{ d.context }}</div>
                                        </td>
                                        <td class="px-5 py-2.5 text-sm text-neutral-700">{{ d.channel?.label }}</td>
                                        <td class="whitespace-nowrap px-5 py-2.5 text-right text-sm font-semibold tabular-nums text-neutral-900">{{ num(d.amount) }}</td>
                                        <td class="px-5 py-2.5"><Badge :color="d.status?.color" :label="d.status?.label" /></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Top campaigns -->
                    <Card :title="t('reports.dashboard.top_campaigns')">
                        <EmptyState v-if="topCampaigns.length === 0" icon="megaphone" :title="t('campaigns.empty')" />
                        <ul v-else class="space-y-4">
                            <li
                                v-for="c in topCampaigns"
                                :key="c.id"
                                class="-mx-2 cursor-pointer rounded-md px-2 py-1.5 transition-colors hover:bg-neutral-50"
                                @click="router.visit(route('campaigns.show', c.id))"
                            >
                                <div class="mb-1.5 flex justify-between gap-3 text-sm">
                                    <span class="truncate font-medium text-neutral-900">{{ c.title }}</span>
                                    <span class="shrink-0 tabular-nums text-neutral-500">
                                        {{ money(c.total_received) }}
                                        <span class="text-neutral-400">/ {{ money(c.target_amount) }}</span>
                                    </span>
                                </div>
                                <ProgressBar :percent="c.progress" />
                            </li>
                        </ul>
                    </Card>
                </div>

                <!-- Right column: side panels -->
                <div class="space-y-6">
                    <Card :title="t('reports.dashboard.pledges_due_soon')">
                        <EmptyState
                            v-if="pledgesDueSoon.length === 0"
                            icon="check-circle"
                            :title="t('reports.dashboard.none_due')"
                        />
                        <ul v-else class="divide-y divide-neutral-100 text-sm">
                            <li
                                v-for="p in pledgesDueSoon"
                                :key="p.id"
                                class="-mx-2 flex cursor-pointer justify-between rounded-md px-2 py-2 transition-colors hover:bg-neutral-50"
                                @click="router.visit(route('pledges.show', p.id))"
                            >
                                <div class="min-w-0">
                                    <div class="truncate font-medium text-neutral-900">{{ p.donor }}</div>
                                    <div class="text-xs text-neutral-400">{{ $fd(p.expected_date) }}</div>
                                </div>
                                <span class="shrink-0 font-medium tabular-nums text-warning-700">{{ money(p.balance) }}</span>
                            </li>
                        </ul>
                    </Card>

                    <!-- Operations: two-column grid of counters -->
                    <div class="rounded-[10px] border border-neutral-150 bg-white shadow-card">
                        <div class="border-b border-neutral-100 px-5 py-3.5">
                            <h3 class="text-sm font-semibold text-neutral-900">{{ t('reports.dashboard.operations') }}</h3>
                            <p class="mt-0.5 text-xs text-neutral-400">{{ t('reports.dashboard.operations_sub') }}</p>
                        </div>
                        <dl class="grid grid-cols-2">
                            <div
                                v-for="(s, i) in opsStats"
                                :key="s.key"
                                class="border-neutral-50 px-5 py-3"
                                :class="[i % 2 === 0 ? 'border-r' : '', i < opsStats.length - (opsStats.length % 2 === 0 ? 2 : 1) ? 'border-b' : '']"
                            >
                                <dt class="text-[11.5px] text-neutral-400">
                                    <Link v-if="s.href" :href="s.href" class="transition-colors hover:text-brand-700">
                                        {{ t(`reports.dashboard.${s.key}`) }}
                                    </Link>
                                    <template v-else>{{ t(`reports.dashboard.${s.key}`) }}</template>
                                </dt>
                                <dd class="mt-0.5 text-lg font-bold tabular-nums" :class="s.attention && Number(stats[s.key]) > 0 ? 'text-danger-600' : 'text-neutral-900'">
                                    {{ s.value }}
                                </dd>
                            </div>
                        </dl>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
