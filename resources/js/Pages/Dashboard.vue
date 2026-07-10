<script setup>
import { computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import VueApexCharts from 'vue3-apexcharts';
import AppLayout from '@/Layouts/AppLayout.vue';
import Card from '@/Components/UI/Card.vue';
import Badge from '@/Components/UI/Badge.vue';
import ProgressBar from '@/Components/UI/ProgressBar.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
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
const money = (v) => 'TZS ' + Number(v ?? 0).toLocaleString();

// Cards gated by what the role can see.
const moneyCards = computed(() => [
    { key: 'received_this_month', value: money(props.stats.received_this_month), cap: 'view_reports' },
    { key: 'received_this_year', value: money(props.stats.received_this_year), cap: 'view_reports' },
    { key: 'pledged_outstanding', value: money(props.stats.pledged_outstanding), cap: 'view' },
    { key: 'overdue_pledges', value: Number(props.stats.overdue_pledges).toLocaleString(), cap: 'view' },
].filter((c) => can(c.cap)));

const opsCards = computed(() => [
    { key: 'restricted_total', value: money(props.stats.restricted_total), cap: 'view_reports' },
    { key: 'unrestricted_total', value: money(props.stats.unrestricted_total), cap: 'view_reports' },
    { key: 'pending_approvals', value: props.stats.pending_approvals, cap: 'approve_donations' },
    { key: 'unreconciled_lines', value: props.stats.unreconciled_lines, cap: 'reconcile' },
    { key: 'receipts_issued', value: props.stats.receipts_issued, cap: 'issue_receipts' },
    { key: 'receiptable', value: props.stats.receiptable, cap: 'issue_receipts' },
    { key: 'donors', value: props.stats.donors, cap: 'view' },
    { key: 'active_campaigns', value: props.stats.active_campaigns, cap: 'view' },
].filter((c) => can(c.cap)));

const chartOptions = computed(() => ({
    chart: { toolbar: { show: false }, fontFamily: 'inherit' },
    colors: ['#346a53'],
    plotOptions: { bar: { borderRadius: 3, columnWidth: '55%' } },
    dataLabels: { enabled: false },
    xaxis: { categories: props.trend.categories, labels: { style: { colors: '#6b7280' } } },
    yaxis: {
        labels: {
            style: { colors: '#6b7280' },
            formatter: (v) => (v >= 1_000_000 ? (v / 1_000_000).toFixed(1) + 'M' : v >= 1_000 ? (v / 1_000).toFixed(0) + 'k' : v),
        },
    },
    grid: { borderColor: '#f3f4f6' },
    tooltip: { y: { formatter: (v) => 'TZS ' + Number(v).toLocaleString() } },
}));

const chartSeries = computed(() => [{ name: 'TZS', data: props.trend.totals }]);
</script>

<template>
    <AppLayout title="Dashboard">
        <template #header>
            <h2 class="font-semibold text-xl text-neutral-800 leading-tight">{{ t('common.nav.dashboard') }}</h2>
        </template>

        <div class="py-8 max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="sm:flex sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-semibold text-neutral-900">
                        {{ t('reports.dashboard.welcome', { name: user?.name }) }}
                    </h1>
                    <p v-if="role" class="mt-1 text-sm text-neutral-500">{{ role.label }}</p>
                </div>
                <Link v-if="can('view_reports')" :href="route('reports.index')">
                    <SecondaryButton>{{ t('reports.dashboard.go_reports') }}</SecondaryButton>
                </Link>
            </div>

            <!-- Money headline -->
            <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <Card v-for="c in moneyCards" :key="c.key">
                    <div class="text-xs text-neutral-500">{{ t(`reports.dashboard.${c.key}`) }}</div>
                    <div class="mt-1 text-2xl font-semibold text-neutral-900">{{ c.value }}</div>
                </Card>
            </div>

            <div class="mt-6 grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Trend chart -->
                <div class="lg:col-span-2">
                    <Card v-if="can('view_reports')" :title="t('reports.dashboard.trend_title')">
                        <VueApexCharts type="bar" height="280" :options="chartOptions" :series="chartSeries" />
                    </Card>

                    <!-- Top campaigns -->
                    <Card class="mt-6" :title="t('reports.dashboard.top_campaigns')">
                        <p v-if="topCampaigns.length === 0" class="text-sm text-neutral-400">{{ t('campaigns.empty') }}</p>
                        <ul v-else class="space-y-4">
                            <li
                                v-for="c in topCampaigns"
                                :key="c.id"
                                class="cursor-pointer"
                                @click="router.visit(route('campaigns.show', c.id))"
                            >
                                <div class="flex justify-between text-sm mb-1">
                                    <span class="font-medium text-neutral-900">{{ c.title }}</span>
                                    <span class="text-neutral-500">{{ money(c.total_received) }} / {{ money(c.target_amount) }}</span>
                                </div>
                                <ProgressBar :percent="c.progress" />
                            </li>
                        </ul>
                    </Card>
                </div>

                <!-- Side panels -->
                <div class="space-y-6">
                    <Card :title="t('reports.dashboard.pledges_due_soon')">
                        <p v-if="pledgesDueSoon.length === 0" class="text-sm text-neutral-400">{{ t('reports.dashboard.none_due') }}</p>
                        <ul v-else class="divide-y divide-neutral-100 text-sm">
                            <li
                                v-for="p in pledgesDueSoon"
                                :key="p.id"
                                class="py-2 flex justify-between hover:bg-neutral-50 cursor-pointer -mx-2 px-2 rounded"
                                @click="router.visit(route('pledges.show', p.id))"
                            >
                                <div>
                                    <div class="font-medium text-neutral-900">{{ p.donor }}</div>
                                    <div class="text-xs text-neutral-400">{{ p.expected_date }}</div>
                                </div>
                                <span class="text-warning-700 font-medium">{{ money(p.balance) }}</span>
                            </li>
                        </ul>
                    </Card>

                    <Card>
                        <dl class="grid grid-cols-2 gap-4">
                            <div v-for="c in opsCards" :key="c.key">
                                <dt class="text-xs text-neutral-500">{{ t(`reports.dashboard.${c.key}`) }}</dt>
                                <dd class="mt-0.5 text-lg font-semibold text-neutral-900">{{ c.value }}</dd>
                            </div>
                        </dl>
                    </Card>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
