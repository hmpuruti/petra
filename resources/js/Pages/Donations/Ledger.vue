<script setup>
import { computed, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import EmptyState from '@/Components/UI/EmptyState.vue';
import Badge from '@/Components/UI/Badge.vue';
import Pagination from '@/Components/UI/Pagination.vue';
import Select from '@/Components/UI/Select.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { useI18n } from '@/composables/useI18n';

const props = defineProps({
    donations: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    filterOptions: { type: Object, required: true },
});

const { t } = useI18n();

const from = ref(props.filters.from ?? '');
const to = ref(props.filters.to ?? '');
const channel = ref(props.filters.channel ?? '');
const campaign = ref(props.filters.campaign ?? '');

const query = computed(() => ({
    from: from.value || undefined,
    to: to.value || undefined,
    channel: channel.value || undefined,
    campaign: campaign.value || undefined,
}));

const apply = () => {
    router.get(route('donations.ledger'), query.value, { preserveState: true, replace: true });
};

const exportHref = computed(() => route('donations.ledger', { ...query.value, export: 'csv' }));

const money = (v) => 'TZS ' + Number(v ?? 0).toLocaleString();

const stickyTh =
    'xl:sticky xl:top-16 z-10 bg-neutral-25 px-4 py-2.5 shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400';
</script>

<template>
    <AppLayout :title="t('ledger.title')">
        <template #header>
            <h2 class="font-semibold text-xl text-neutral-800 leading-tight">{{ t('ledger.title') }}</h2>
        </template>

        <div class="py-8 max-w-7xl mx-auto sm:px-6 lg:px-8">
            <PageHeader :title="t('ledger.title')" :subtitle="t('ledger.subtitle')">
                <template #actions>
                    <a :href="exportHref">
                        <SecondaryButton>{{ t('ledger.filters.export_csv') }}</SecondaryButton>
                    </a>
                </template>
            </PageHeader>

            <div class="mt-6 flex flex-wrap items-end gap-3">
                <label class="flex flex-col gap-1">
                    <span class="text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('ledger.filters.from') }}</span>
                    <input
                        v-model="from"
                        type="date"
                        class="h-8 rounded-lg border-neutral-200 focus:border-brand-600 focus:shadow-ring focus:outline-none focus:ring-0 text-[12.5px]"
                        @change="apply"
                    />
                </label>
                <label class="flex flex-col gap-1">
                    <span class="text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('ledger.filters.to') }}</span>
                    <input
                        v-model="to"
                        type="date"
                        class="h-8 rounded-lg border-neutral-200 focus:border-brand-600 focus:shadow-ring focus:outline-none focus:ring-0 text-[12.5px]"
                        @change="apply"
                    />
                </label>
                <div class="w-48">
                    <Select
                        v-model="channel"
                        size="sm"
                        :placeholder="t('ledger.filters.all_channels')"
                        :options="[{ value: '', label: t('ledger.filters.all_channels') }, ...filterOptions.channels]"
                        @change="apply"
                    />
                </div>
                <div class="w-56">
                    <Select
                        v-model="campaign"
                        size="sm"
                        :placeholder="t('ledger.filters.all_campaigns')"
                        :options="[{ value: '', label: t('ledger.filters.all_campaigns') }, ...filterOptions.campaigns]"
                        @change="apply"
                    />
                </div>
            </div>

            <div class="mt-4 rounded-[10px] border border-neutral-150 bg-white shadow-card overflow-x-auto xl:overflow-visible">
                <table class="min-w-full divide-y divide-neutral-150">
                    <thead class="bg-neutral-25">
                        <tr>
                            <th :class="stickyTh" class="text-left">{{ t('ledger.columns.date') }}</th>
                            <th :class="stickyTh" class="text-left">{{ t('ledger.columns.donation_code') }}</th>
                            <th :class="stickyTh" class="text-left">{{ t('ledger.columns.reference') }}</th>
                            <th :class="stickyTh" class="text-left">{{ t('ledger.columns.donor') }}</th>
                            <th :class="stickyTh" class="text-left">{{ t('ledger.columns.channel') }}</th>
                            <th :class="stickyTh" class="text-left">{{ t('ledger.columns.allocation') }}</th>
                            <th :class="stickyTh" class="text-right">{{ t('ledger.columns.amount') }}</th>
                            <th :class="stickyTh" class="text-right">{{ t('ledger.columns.running_balance') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        <tr v-for="d in donations.data" :key="d.id" class="hover:bg-neutral-50 transition-colors">
                            <td class="px-4 py-3 text-sm text-neutral-600 whitespace-nowrap">{{ $fd(d.date) }}</td>
                            <td class="px-4 py-3 text-sm font-mono text-neutral-500 whitespace-nowrap">{{ d.donation_code }}</td>
                            <td class="px-4 py-3 text-sm text-neutral-500 whitespace-nowrap">{{ d.reference ?? '—' }}</td>
                            <td class="px-4 py-3 text-sm font-medium text-neutral-900">{{ d.donor.name }}</td>
                            <td class="px-4 py-3"><Badge :color="d.channel.color" :label="d.channel.label" /></td>
                            <td class="px-4 py-3 text-sm text-neutral-600">{{ d.allocation ?? '—' }}</td>
                            <td class="px-4 py-3 text-sm text-neutral-900 text-right tabular-nums font-mono whitespace-nowrap">{{ money(d.amount) }}</td>
                            <td class="px-4 py-3 text-sm font-semibold text-neutral-900 text-right tabular-nums font-mono whitespace-nowrap">{{ money(d.running_balance) }}</td>
                        </tr>
                        <tr v-if="donations.data.length === 0">
                            <td colspan="8"><EmptyState :title="t('ledger.empty')" /></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <Pagination :links="donations.links" :meta="donations.meta ?? donations" />
        </div>
    </AppLayout>
</template>
