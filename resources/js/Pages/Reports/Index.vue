<script setup>
import { computed, onMounted, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import VueApexCharts from 'vue3-apexcharts';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Card from '@/Components/UI/Card.vue';
import EmptyState from '@/Components/UI/EmptyState.vue';
import Skeleton from '@/Components/UI/Skeleton.vue';
import Badge from '@/Components/UI/Badge.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { useI18n } from '@/composables/useI18n';
import { usePermissions } from '@/composables/usePermissions';

const props = defineProps({
    trend: { type: Object, required: true },
    byChannel: { type: Array, default: () => [] },
    byFund: { type: Array, default: () => [] },
    byCampaign: { type: Array, default: () => [] },
    byProject: { type: Array, default: () => [] },
    aging: { type: Object, required: true },
    reconciliation: { type: Object, required: true },
    exportable: { type: Array, default: () => [] },
});

const { t } = useI18n();
const { can } = usePermissions();

const money = (v) => 'TZS ' + Number(v ?? 0).toLocaleString();

const exportCsv = (report) => {
    window.location.href = route('reports.export', report);
};

const chartOptions = computed(() => ({
    chart: { toolbar: { show: false }, fontFamily: 'inherit' },
    colors: ['#2153CC'],
    plotOptions: { bar: { borderRadius: 3, columnWidth: '55%' } },
    dataLabels: { enabled: false },
    xaxis: { categories: props.trend.categories, labels: { style: { colors: '#7C8AA0' } } },
    yaxis: {
        labels: {
            style: { colors: '#7C8AA0' },
            formatter: (v) => (v >= 1_000_000 ? (v / 1_000_000).toFixed(1) + 'M' : v >= 1_000 ? (v / 1_000).toFixed(0) + 'k' : v),
        },
    },
    grid: { borderColor: '#f3f4f6' },
    tooltip: { y: { formatter: (v) => 'TZS ' + Number(v).toLocaleString() } },
}));
const chartSeries = computed(() => [{ name: 'TZS', data: props.trend.totals }]);

const chartReady = ref(false);
onMounted(() => requestAnimationFrame(() => (chartReady.value = true)));

const groupSections = computed(() => [
    { key: 'by_channel', rows: props.byChannel },
    { key: 'by_fund', rows: props.byFund },
    { key: 'by_campaign', rows: props.byCampaign },
    { key: 'by_project', rows: props.byProject },
]);

const agingBuckets = computed(() => [
    { label: t('pledges.aging.bucket_0_30'), value: props.aging.buckets.b0_30, cls: 'text-success-700' },
    { label: t('pledges.aging.bucket_31_60'), value: props.aging.buckets.b31_60, cls: 'text-warning-700' },
    { label: t('pledges.aging.bucket_61_90'), value: props.aging.buckets.b61_90, cls: 'text-warning-700' },
    { label: t('pledges.aging.bucket_90_plus'), value: props.aging.buckets.b90_plus, cls: 'text-danger-700' },
]);
</script>

<template>
    <AppLayout :title="t('reports.title')">
        <template #header>
            <h2 class="font-semibold text-xl text-neutral-800 leading-tight">{{ t('reports.title') }}</h2>
        </template>

        <div class="py-8 max-w-7xl mx-auto sm:px-6 lg:px-8">
            <PageHeader :title="t('reports.title')" :subtitle="t('reports.index_subtitle')">
                <template #actions>
                    <SecondaryButton v-if="can('export_reports')" @click="exportCsv('donations')">
                        {{ t('reports.sections.donations_ledger') }} · {{ t('reports.labels.export_csv') }}
                    </SecondaryButton>
                </template>
            </PageHeader>
            <p v-if="can('export_reports')" class="mt-1 text-xs text-neutral-400">{{ t('reports.labels.exports_logged') }}</p>

            <!-- Trend -->
            <Card class="mt-6" :title="t('reports.sections.trend')">
                <VueApexCharts v-if="chartReady" type="bar" height="300" :options="chartOptions" :series="chartSeries" />
                <div v-else style="height: 300px" class="px-4 py-8"><Skeleton :lines="6" /></div>
            </Card>

            <!-- Grouped totals -->
            <div class="mt-6 grid grid-cols-1 lg:grid-cols-2 gap-6">
                <Card v-for="section in groupSections" :key="section.key" :title="t(`reports.sections.${section.key}`)">
                    <template #headerActions>
                        <button
                            v-if="can('export_reports')"
                            class="text-xs font-medium text-brand-600 hover:text-brand-700"
                            @click="exportCsv(section.key)"
                        >
                            {{ t('reports.labels.export_csv') }}
                        </button>
                    </template>
                    <EmptyState v-if="section.rows.length === 0" :title="t('common.pagination.no_results')" />
                    <table v-else class="min-w-full text-sm">
                        <thead>
                            <tr class="text-left text-xs font-medium text-neutral-500 uppercase tracking-wider">
                                <th class="py-2 pr-4"></th>
                                <th class="py-2 pr-4 text-right tabular-nums whitespace-nowrap">{{ t('reports.labels.count') }}</th>
                                <th class="py-2 text-right tabular-nums whitespace-nowrap">{{ t('reports.labels.total') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100">
                            <tr v-for="(row, i) in section.rows" :key="i">
                                <td class="py-2 pr-4 text-neutral-900">{{ row.label }}</td>
                                <td class="py-2 pr-4 text-right tabular-nums whitespace-nowrap text-neutral-500">{{ row.count }}</td>
                                <td class="py-2 text-right tabular-nums whitespace-nowrap font-medium text-neutral-900">{{ money(row.total) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </Card>
            </div>

            <!-- Aging + reconciliation -->
            <div class="mt-6 grid grid-cols-1 lg:grid-cols-2 gap-6">
                <Card :title="t('reports.sections.pledge_aging')">
                    <template #headerActions>
                        <button
                            v-if="can('export_reports')"
                            class="text-xs font-medium text-brand-600 hover:text-brand-700"
                            @click="exportCsv('pledge_aging')"
                        >
                            {{ t('reports.labels.export_csv') }}
                        </button>
                    </template>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                        <div v-for="b in agingBuckets" :key="b.label">
                            <div class="text-xs text-neutral-500">{{ b.label }}</div>
                            <div class="mt-1 text-lg font-semibold" :class="b.cls">{{ money(b.value) }}</div>
                        </div>
                    </div>
                    <div class="mt-4 border-t border-neutral-100 pt-3 flex justify-between text-sm">
                        <span class="text-neutral-500">{{ t('pledges.aging.total_outstanding') }}</span>
                        <span class="font-semibold text-neutral-900">{{ money(aging.total) }}</span>
                    </div>
                </Card>

                <Card :title="t('reports.sections.reconciliation')">
                    <dl class="grid grid-cols-2 gap-4 text-sm mb-4">
                        <div>
                            <dt class="text-xs text-neutral-500">{{ t('reports.labels.imports') }}</dt>
                            <dd class="mt-0.5 text-lg font-semibold text-neutral-900">{{ reconciliation.imports }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-neutral-500">{{ t('reports.labels.lines') }}</dt>
                            <dd class="mt-0.5 text-lg font-semibold text-neutral-900">{{ reconciliation.lines }}</dd>
                        </div>
                    </dl>
                    <ul class="divide-y divide-neutral-100 text-sm">
                        <li v-for="s in reconciliation.statuses" :key="s.label" class="py-1.5 flex justify-between">
                            <span class="text-neutral-600">{{ s.label }}</span>
                            <span class="font-medium text-neutral-900">{{ s.count }}</span>
                        </li>
                    </ul>
                </Card>
            </div>
        </div>
    </AppLayout>
</template>
