<script setup>
import { ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import debounce from 'lodash/debounce';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import EmptyState from '@/Components/UI/EmptyState.vue';
import Badge from '@/Components/UI/Badge.vue';
import Pagination from '@/Components/UI/Pagination.vue';
import SortableTh from '@/Components/UI/SortableTh.vue';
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
const sort = ref(props.filters.sort ?? '');
const dir = ref(props.filters.dir ?? 'desc');

const apply = () => {
    router.get(route('donations.index'), {
        search: search.value || undefined,
        status: status.value || undefined,
        channel: channel.value || undefined,
        sort: sort.value || undefined,
        dir: sort.value ? dir.value : undefined,
    }, { preserveState: true, replace: true });
};

const sortBy = (field, direction) => {
    sort.value = field;
    dir.value = direction;
    apply();
};
watch(search, debounce(apply, 350));

const selectClass = 'rounded-lg border-neutral-200 focus:border-brand-600 focus:shadow-ring focus:outline-none focus:ring-0 text-sm';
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
                    class="w-72 rounded-lg border-neutral-200 focus:border-brand-600 focus:shadow-ring focus:outline-none focus:ring-0 text-sm"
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

            <div class="mt-4 rounded-[10px] border border-neutral-150 bg-white shadow-card overflow-x-auto xl:overflow-visible">
                <table class="min-w-full divide-y divide-neutral-150">
                    <thead class="bg-neutral-25">
                        <tr>
                            <SortableTh :label="t('donations.ledger.fields.donation_code')" field="code" :sort="sort" :dir="dir" @sort="sortBy" />
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-4 py-2.5 shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-left text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('donations.ledger.fields.donor') }}</th>
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-4 py-2.5 shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-left text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('donations.ledger.fields.pledge') }}</th>
                            <SortableTh :label="t('donations.ledger.fields.amount')" field="amount" :sort="sort" :dir="dir" align="right" @sort="sortBy" />
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-4 py-2.5 shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-left text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('donations.ledger.fields.channel') }}</th>
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-4 py-2.5 shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-left text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('common.labels.status') }}</th>
                            <SortableTh :label="t('donations.ledger.fields.paid_at')" field="paid" :sort="sort" :dir="dir" @sort="sortBy" />
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        <tr
                            v-for="d in donations.data"
                            :key="d.id"
                            class="hover:bg-neutral-50 cursor-pointer transition-colors"
                            @click="router.visit(route('donations.show', d.id))"
                        >
                            <td class="px-4 py-3 text-sm font-mono text-neutral-500 whitespace-nowrap">{{ d.donation_code }}</td>
                            <td class="px-4 py-3">
                                <div class="text-sm font-medium text-neutral-900">{{ d.donor ?? '—' }}</div>
                                <div class="text-xs text-neutral-400">{{ d.donor_code }}</div>
                            </td>
                            <td class="px-4 py-3 text-sm font-mono text-neutral-500 whitespace-nowrap">{{ d.pledge_ref ?? '—' }}</td>
                            <td class="px-4 py-3 text-sm text-neutral-900 text-right tabular-nums whitespace-nowrap">{{ money(d.amount, d.currency) }}</td>
                            <td class="px-4 py-3"><Badge :color="d.channel.color" :label="d.channel.label" /></td>
                            <td class="px-4 py-3"><Badge :color="d.status.color" :label="d.status.label" /></td>
                            <td class="px-4 py-3 text-sm text-neutral-600 whitespace-nowrap">{{ $fd(d.paid_at) }}</td>
                        </tr>
                        <tr v-if="donations.data.length === 0">
                            <td colspan="7"><EmptyState :title="t('donations.ledger.empty')" /></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <Pagination :links="donations.links" :meta="donations.meta ?? donations" />
        </div>
    </AppLayout>
</template>
