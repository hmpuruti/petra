<script setup>
import { computed } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import EmptyState from '@/Components/UI/EmptyState.vue';
import Card from '@/Components/UI/Card.vue';
import Badge from '@/Components/UI/Badge.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { useI18n } from '@/composables/useI18n';

const props = defineProps({
    buckets: { type: Object, required: true },
    rows: { type: Array, default: () => [] },
    total: { type: Number, default: 0 },
});

const { t } = useI18n();
const money = (v) => 'TZS ' + Number(v ?? 0).toLocaleString();

const bucketCards = computed(() => [
    { key: 'b0_30', label: t('pledges.aging.bucket_0_30'), value: props.buckets.b0_30, color: 'text-success-700' },
    { key: 'b31_60', label: t('pledges.aging.bucket_31_60'), value: props.buckets.b31_60, color: 'text-warning-700' },
    { key: 'b61_90', label: t('pledges.aging.bucket_61_90'), value: props.buckets.b61_90, color: 'text-warning-700' },
    { key: 'b90_plus', label: t('pledges.aging.bucket_90_plus'), value: props.buckets.b90_plus, color: 'text-danger-700' },
]);

const sortedRows = computed(() => [...props.rows].sort((a, b) => b.days_overdue - a.days_overdue));
</script>

<template>
    <AppLayout :title="t('pledges.aging.title')">
        <template #header>
            <h2 class="font-semibold text-xl text-neutral-800 leading-tight">{{ t('pledges.aging.title') }}</h2>
        </template>

        <div class="py-8 max-w-7xl mx-auto sm:px-6 lg:px-8">
            <PageHeader :title="t('pledges.aging.title')" :subtitle="t('pledges.aging.subtitle')">
                <template #actions>
                    <Link :href="route('pledges.index')"><SecondaryButton>{{ t('common.actions.back') }}</SecondaryButton></Link>
                </template>
            </PageHeader>

            <div class="mt-6 grid grid-cols-2 sm:grid-cols-5 gap-4">
                <Card v-for="b in bucketCards" :key="b.key">
                    <div class="text-xs text-neutral-500">{{ b.label }}</div>
                    <div class="mt-1 text-lg font-semibold" :class="b.color">{{ money(b.value) }}</div>
                </Card>
                <Card>
                    <div class="text-xs text-neutral-500">{{ t('pledges.aging.total_outstanding') }}</div>
                    <div class="mt-1 text-lg font-semibold text-neutral-900">{{ money(total) }}</div>
                </Card>
            </div>

            <div class="mt-6 rounded-[10px] border border-neutral-150 bg-white shadow-card overflow-x-auto xl:overflow-visible">
                <table class="min-w-full divide-y divide-neutral-150">
                    <thead class="bg-neutral-25">
                        <tr class="text-left text-xs font-medium text-neutral-500 uppercase tracking-wider">
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-4 py-2.5 shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-left text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('pledges.fields.pledge_ref') }}</th>
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-4 py-2.5 shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-left text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('pledges.fields.donor') }}</th>
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-4 py-2.5 shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-right text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('pledges.fields.balance') }}</th>
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-4 py-2.5 shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-left text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('pledges.fields.expected_date') }}</th>
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-4 py-2.5 shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-right text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('pledges.aging.days_overdue') }}</th>
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-4 py-2.5 shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-left text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('common.labels.status') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        <tr
                            v-for="r in sortedRows"
                            :key="r.id"
                            class="hover:bg-neutral-50 cursor-pointer transition-colors"
                            @click="router.visit(route('pledges.show', r.id))"
                        >
                            <td class="px-4 py-3 text-sm font-mono text-neutral-500 whitespace-nowrap">{{ r.pledge_ref }}</td>
                            <td class="px-4 py-3">
                                <div class="text-sm font-medium text-neutral-900">{{ r.donor }}</div>
                                <div class="text-xs text-neutral-400">{{ r.donor_code }}</div>
                            </td>
                            <td class="px-4 py-3 text-sm text-right tabular-nums whitespace-nowrap font-medium text-warning-700">{{ money(r.balance) }}</td>
                            <td class="px-4 py-3 text-sm text-neutral-600 whitespace-nowrap">{{ $fd(r.expected_date) }}</td>
                            <td class="px-4 py-3 text-sm text-right tabular-nums whitespace-nowrap" :class="r.days_overdue > 0 ? 'text-danger-700 font-medium' : 'text-neutral-400'">
                                {{ r.days_overdue > 0 ? r.days_overdue : t('pledges.aging.current') }}
                            </td>
                            <td class="px-4 py-3"><Badge :color="r.status.color" :label="r.status.label" /></td>
                        </tr>
                        <tr v-if="rows.length === 0">
                            <td colspan="6"><EmptyState :title="t('pledges.empty')" /></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AppLayout>
</template>
