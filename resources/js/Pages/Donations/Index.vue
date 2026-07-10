<script setup>
import { ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import debounce from 'lodash/debounce';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Badge from '@/Components/UI/Badge.vue';
import Pagination from '@/Components/UI/Pagination.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { useI18n } from '@/composables/useI18n';
import { usePermissions } from '@/composables/usePermissions';

const props = defineProps({
    donations: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    filterOptions: { type: Object, required: true },
});

const { t } = useI18n();
const { can } = usePermissions();

const search = ref(props.filters.search ?? '');
const status = ref(props.filters.status ?? '');
const channel = ref(props.filters.channel ?? '');

const apply = () => {
    router.get(route('donations.index'), {
        search: search.value || undefined,
        status: status.value || undefined,
        channel: channel.value || undefined,
    }, { preserveState: true, replace: true });
};
watch(search, debounce(apply, 350));

const selectClass = 'rounded-md border-neutral-300 focus:border-brand-500 focus:ring-brand-500 text-sm';
const money = (v, c) => `${c ?? 'TZS'} ` + Number(v ?? 0).toLocaleString();
</script>

<template>
    <AppLayout :title="t('donations.ledger.title')">
        <template #header>
            <h2 class="font-semibold text-xl text-neutral-800 leading-tight">{{ t('donations.ledger.title') }}</h2>
        </template>

        <div class="py-8 max-w-7xl mx-auto sm:px-6 lg:px-8">
            <PageHeader :title="t('donations.ledger.title')" :subtitle="t('donations.ledger.subtitle')">
                <template #actions>
                    <Link v-if="can('record_donations')" :href="route('donations.create')">
                        <PrimaryButton>{{ t('donations.ledger.create_title') }}</PrimaryButton>
                    </Link>
                </template>
            </PageHeader>

            <div class="mt-6 flex flex-wrap items-center gap-3">
                <input
                    v-model="search"
                    type="search"
                    placeholder="PETRA-DN-… / reference / donor"
                    class="w-72 rounded-md border-neutral-300 focus:border-brand-500 focus:ring-brand-500 text-sm"
                />
                <select v-model="status" :class="selectClass" @change="apply">
                    <option value="">{{ t('common.labels.status') }}</option>
                    <option v-for="o in filterOptions.statuses" :key="o.value" :value="o.value">{{ o.label }}</option>
                </select>
                <select v-model="channel" :class="selectClass" @change="apply">
                    <option value="">{{ t('donations.ledger.fields.channel') }}</option>
                    <option v-for="o in filterOptions.channels" :key="o.value" :value="o.value">{{ o.label }}</option>
                </select>
            </div>

            <div class="mt-4 rounded-lg border border-neutral-200 bg-white shadow-card overflow-hidden">
                <table class="min-w-full divide-y divide-neutral-200">
                    <thead class="bg-neutral-50">
                        <tr class="text-left text-xs font-medium text-neutral-500 uppercase tracking-wider">
                            <th class="px-4 py-3">{{ t('donations.ledger.fields.donation_code') }}</th>
                            <th class="px-4 py-3">{{ t('donations.ledger.fields.donor') }}</th>
                            <th class="px-4 py-3">{{ t('donations.ledger.fields.pledge') }}</th>
                            <th class="px-4 py-3 text-right">{{ t('donations.ledger.fields.amount') }}</th>
                            <th class="px-4 py-3">{{ t('donations.ledger.fields.channel') }}</th>
                            <th class="px-4 py-3">{{ t('common.labels.status') }}</th>
                            <th class="px-4 py-3">{{ t('donations.ledger.fields.paid_at') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        <tr
                            v-for="d in donations.data"
                            :key="d.id"
                            class="hover:bg-neutral-50 cursor-pointer"
                            @click="router.visit(route('donations.show', d.id))"
                        >
                            <td class="px-4 py-3 text-sm font-mono text-neutral-500 whitespace-nowrap">{{ d.donation_code }}</td>
                            <td class="px-4 py-3">
                                <div class="text-sm font-medium text-neutral-900">{{ d.donor ?? '—' }}</div>
                                <div class="text-xs text-neutral-400">{{ d.donor_code }}</div>
                            </td>
                            <td class="px-4 py-3 text-sm font-mono text-neutral-500 whitespace-nowrap">{{ d.pledge_ref ?? '—' }}</td>
                            <td class="px-4 py-3 text-sm text-neutral-900 text-right tabular-nums">{{ money(d.amount, d.currency) }}</td>
                            <td class="px-4 py-3"><Badge :color="d.channel.color" :label="d.channel.label" /></td>
                            <td class="px-4 py-3"><Badge :color="d.status.color" :label="d.status.label" /></td>
                            <td class="px-4 py-3 text-sm text-neutral-600 whitespace-nowrap">{{ d.paid_at ?? '—' }}</td>
                        </tr>
                        <tr v-if="donations.data.length === 0">
                            <td colspan="7" class="px-4 py-10 text-center text-sm text-neutral-400">{{ t('donations.ledger.empty') }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <Pagination :links="donations.links" :meta="donations.meta ?? donations" />
        </div>
    </AppLayout>
</template>
