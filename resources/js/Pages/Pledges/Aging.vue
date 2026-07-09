<script setup>
import { computed } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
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
    { key: 'b0_30', label: t('pledges.aging.bucket_0_30'), value: props.buckets.b0_30, color: 'text-emerald-700' },
    { key: 'b31_60', label: t('pledges.aging.bucket_31_60'), value: props.buckets.b31_60, color: 'text-amber-700' },
    { key: 'b61_90', label: t('pledges.aging.bucket_61_90'), value: props.buckets.b61_90, color: 'text-orange-700' },
    { key: 'b90_plus', label: t('pledges.aging.bucket_90_plus'), value: props.buckets.b90_plus, color: 'text-red-700' },
]);

const sortedRows = computed(() => [...props.rows].sort((a, b) => b.days_overdue - a.days_overdue));
</script>

<template>
    <AppLayout :title="t('pledges.aging.title')">
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ t('pledges.aging.title') }}</h2>
        </template>

        <div class="py-8 max-w-7xl mx-auto sm:px-6 lg:px-8">
            <PageHeader :title="t('pledges.aging.title')" :subtitle="t('pledges.aging.subtitle')">
                <template #actions>
                    <Link :href="route('pledges.index')"><SecondaryButton>{{ t('common.actions.back') }}</SecondaryButton></Link>
                </template>
            </PageHeader>

            <div class="mt-6 grid grid-cols-2 sm:grid-cols-5 gap-4">
                <Card v-for="b in bucketCards" :key="b.key">
                    <div class="text-xs text-gray-500">{{ b.label }}</div>
                    <div class="mt-1 text-lg font-semibold" :class="b.color">{{ money(b.value) }}</div>
                </Card>
                <Card>
                    <div class="text-xs text-gray-500">{{ t('pledges.aging.total_outstanding') }}</div>
                    <div class="mt-1 text-lg font-semibold text-gray-900">{{ money(total) }}</div>
                </Card>
            </div>

            <div class="mt-6 bg-white shadow-sm ring-1 ring-gray-900/5 rounded-xl overflow-hidden">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr class="text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            <th class="px-4 py-3">{{ t('pledges.fields.pledge_ref') }}</th>
                            <th class="px-4 py-3">{{ t('pledges.fields.donor') }}</th>
                            <th class="px-4 py-3 text-right">{{ t('pledges.fields.balance') }}</th>
                            <th class="px-4 py-3">{{ t('pledges.fields.expected_date') }}</th>
                            <th class="px-4 py-3 text-right">{{ t('pledges.aging.days_overdue') }}</th>
                            <th class="px-4 py-3">{{ t('common.labels.status') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr
                            v-for="r in sortedRows"
                            :key="r.id"
                            class="hover:bg-gray-50 cursor-pointer"
                            @click="router.visit(route('pledges.show', r.id))"
                        >
                            <td class="px-4 py-3 text-sm font-mono text-gray-500">{{ r.pledge_ref }}</td>
                            <td class="px-4 py-3">
                                <div class="text-sm font-medium text-gray-900">{{ r.donor }}</div>
                                <div class="text-xs text-gray-400">{{ r.donor_code }}</div>
                            </td>
                            <td class="px-4 py-3 text-sm text-right font-medium text-amber-700">{{ money(r.balance) }}</td>
                            <td class="px-4 py-3 text-sm text-gray-600">{{ r.expected_date ?? '—' }}</td>
                            <td class="px-4 py-3 text-sm text-right" :class="r.days_overdue > 0 ? 'text-red-700 font-medium' : 'text-gray-400'">
                                {{ r.days_overdue > 0 ? r.days_overdue : t('pledges.aging.current') }}
                            </td>
                            <td class="px-4 py-3"><Badge :color="r.status.color" :label="r.status.label" /></td>
                        </tr>
                        <tr v-if="rows.length === 0">
                            <td colspan="6" class="px-4 py-10 text-center text-sm text-gray-400">{{ t('pledges.empty') }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AppLayout>
</template>
