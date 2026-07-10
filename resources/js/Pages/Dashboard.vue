<script setup>
import { computed, onMounted, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import VueApexCharts from 'vue3-apexcharts';
import AppLayout from '@/Layouts/AppLayout.vue';
import Card from '@/Components/UI/Card.vue';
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
    topCampaigns: { type: Array, default: () => [] },
    pledgesDueSoon: { type: Array, default: () => [] },
});

const page = usePage();
const { t } = useI18n();
const { role, can } = usePermissions();

const user = computed(() => page.props.auth?.user);
const firstName = computed(() => (user.value?.name ?? '').split(' ')[0]);
const money = (v) => 'TZS ' + Number(v ?? 0).toLocaleString();

// Chart renders after mount; a skeleton holds the space so nothing shifts.
const chartReady = ref(false);
onMounted(() => requestAnimationFrame(() => (chartReady.value = true)));

// Secondary giving figures — deliberately quieter than the hero.
const givingStats = computed(() => [
    { key: 'received_this_month', value: money(props.stats.received_this_month), cap: 'view_reports' },
    { key: 'pledged_outstanding', value: money(props.stats.pledged_outstanding), cap: 'view' },
    { key: 'overdue_pledges', value: Number(props.stats.overdue_pledges).toLocaleString(), cap: 'view' },
].filter((c) => can(c.cap)));

// Operational counters for the side panel.
const opsStats = computed(() => [
    { key: 'pending_approvals', value: props.stats.pending_approvals, cap: 'approve_donations', href: route('donations.index', { status: 1 }) },
    { key: 'unreconciled_lines', value: props.stats.unreconciled_lines, cap: 'reconcile', href: route('reconciliation.index') },
    { key: 'receiptable', value: props.stats.receiptable, cap: 'issue_receipts', href: route('donations.index') },
    { key: 'restricted_total', value: money(props.stats.restricted_total), cap: 'view_reports' },
    { key: 'unrestricted_total', value: money(props.stats.unrestricted_total), cap: 'view_reports' },
    { key: 'donors', value: props.stats.donors, cap: 'view', href: route('donors.index') },
    { key: 'active_campaigns', value: props.stats.active_campaigns, cap: 'view', href: route('campaigns.index') },
].filter((c) => can(c.cap)));

const chartOptions = computed(() => ({
    chart: { toolbar: { show: false }, fontFamily: 'inherit', animations: { speed: 200 } },
    colors: ['#2153CC'],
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
                <Link v-if="can('view_reports')" :href="route('reports.index')">
                    <TertiaryButton>
                        {{ t('reports.dashboard.go_reports') }}
                        <Icon name="chevron-right" size="sm" />
                    </TertiaryButton>
                </Link>
            </div>

            <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-3">
                <!-- Hero: the one figure that matters -->
                <div class="lg:col-span-2">
                    <div class="relative overflow-hidden rounded-[10px] border border-brand-700 bg-gradient-to-b from-[#2A5BD2] to-[#1E4CBE] px-6 py-6 text-white shadow-raised">
                        <div
                            class="pointer-events-none absolute inset-0 [background-image:radial-gradient(rgb(255_255_255/0.16)_1px,transparent_1.3px)] [background-size:14px_14px] [mask-image:linear-gradient(100deg,transparent_52%,#000_92%)]"
                            aria-hidden="true"
                        />
                        <p class="text-sm font-medium text-brand-200">{{ t('reports.dashboard.received_this_year') }}</p>
                        <p class="mt-1 text-4xl font-bold tabular-nums tracking-tight">
                            {{ money(stats.received_this_year) }}
                        </p>

                        <!-- Supporting giving figures: inline, quiet, divided -->
                        <dl class="mt-5 flex flex-wrap divide-x divide-white/15 border-t border-white/15 pt-4">
                            <div v-for="(s, i) in givingStats" :key="s.key" :class="i === 0 ? 'pr-6' : 'px-6'">
                                <dt class="text-xs text-brand-200">{{ t(`reports.dashboard.${s.key}`) }}</dt>
                                <dd class="mt-0.5 text-base font-semibold tabular-nums text-white">{{ s.value }}</dd>
                            </div>
                        </dl>
                    </div>

                    <div class="mt-6 rounded-[10px] border border-neutral-150 bg-white shadow-card">
                        <div class="px-3 pb-2 pt-3">
                            <VueApexCharts v-if="chartReady" type="bar" height="230" :options="chartOptions" :series="chartSeries" />
                            <div v-else class="px-4 py-8" style="height: 230px">
                                <Skeleton :lines="5" />
                            </div>
                        </div>
                    </div>

                    <!-- Top campaigns -->
                    <Card class="mt-6" :title="t('reports.dashboard.top_campaigns')">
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

                <!-- Side panels -->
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

                    <Card :title="t('common.labels.details')">
                        <dl class="divide-y divide-neutral-100 text-sm">
                            <div
                                v-for="s in opsStats"
                                :key="s.key"
                                class="flex items-center justify-between py-2 first:pt-0 last:pb-0"
                            >
                                <dt class="text-neutral-500">
                                    <Link v-if="s.href" :href="s.href" class="transition-colors hover:text-brand-700">
                                        {{ t(`reports.dashboard.${s.key}`) }}
                                    </Link>
                                    <template v-else>{{ t(`reports.dashboard.${s.key}`) }}</template>
                                </dt>
                                <dd class="font-semibold tabular-nums text-neutral-900">{{ s.value }}</dd>
                            </div>
                        </dl>
                    </Card>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
