<script setup>
import { ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import debounce from 'lodash/debounce';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import EmptyState from '@/Components/UI/EmptyState.vue';
import Badge from '@/Components/UI/Badge.vue';
import Pagination from '@/Components/UI/Pagination.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { useI18n } from '@/composables/useI18n';
import { usePermissions } from '@/composables/usePermissions';

const props = defineProps({
    grants: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    filterOptions: { type: Object, required: true },
});

const { t } = useI18n();
const { can } = usePermissions();

const search = ref(props.filters.search ?? '');
const status = ref(props.filters.status ?? '');

const apply = () => {
    router.get(route('grants.index'), {
        search: search.value || undefined,
        status: status.value || undefined,
    }, { preserveState: true, replace: true });
};
watch(search, debounce(apply, 350));

const money = (v, c) => `${c ?? 'TZS'} ` + Number(v ?? 0).toLocaleString();
</script>

<template>
    <AppLayout :title="t('grants.title')">
        <template #header>
            <h2 class="font-semibold text-xl text-neutral-800 leading-tight">{{ t('grants.title') }}</h2>
        </template>

        <div class="py-8 max-w-7xl mx-auto sm:px-6 lg:px-8">
            <PageHeader :title="t('grants.title')" :subtitle="t('grants.index_subtitle')">
                <template #actions>
                    <Link v-if="can('manage_campaigns')" :href="route('grants.create')">
                        <PrimaryButton>{{ t('grants.create_title') }}</PrimaryButton>
                    </Link>
                </template>
            </PageHeader>

            <div class="mt-6 flex flex-wrap items-center gap-3">
                <input
                    v-model="search"
                    type="search"
                    :placeholder="t('common.actions.search') + '…'"
                    class="w-64 rounded-lg border-neutral-200 focus:border-brand-600 focus:shadow-ring focus:outline-none focus:ring-0 text-sm"
                />
                <select
                    v-model="status"
                    class="rounded-lg border-neutral-200 focus:border-brand-600 focus:shadow-ring focus:outline-none focus:ring-0 text-sm"
                    @change="apply"
                >
                    <option value="">{{ t('grants.fields.status') }}</option>
                    <option v-for="o in filterOptions.statuses" :key="o.value" :value="o.value">{{ o.label }}</option>
                </select>
            </div>

            <div class="mt-4 rounded-[10px] border border-neutral-150 bg-white shadow-card overflow-x-auto xl:overflow-visible">
                <table class="min-w-full divide-y divide-neutral-150">
                    <thead class="bg-neutral-25">
                        <tr class="text-left text-xs font-medium text-neutral-500 uppercase tracking-wider">
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-4 py-2.5 shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-left text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('grants.fields.code') }}</th>
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-4 py-2.5 shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-left text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('grants.fields.title') }}</th>
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-4 py-2.5 shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-left text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('grants.fields.funder_name') }}</th>
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-4 py-2.5 shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-left text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('grants.fields.status') }}</th>
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-4 py-2.5 shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-right text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('grants.fields.amount_requested') }}</th>
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-4 py-2.5 shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-right text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('grants.fields.amount_awarded') }}</th>
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-4 py-2.5 shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-left text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('grants.fields.manager') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        <tr
                            v-for="g in grants.data"
                            :key="g.id"
                            class="hover:bg-neutral-50 cursor-pointer transition-colors"
                            @click="router.visit(route('grants.show', g.id))"
                        >
                            <td class="px-4 py-3 text-sm font-mono text-neutral-500 whitespace-nowrap">{{ g.code }}</td>
                            <td class="px-4 py-3">
                                <div class="text-sm font-medium text-neutral-900">{{ g.title }}</div>
                                <div v-if="g.fund" class="text-xs text-neutral-400">{{ g.fund }}</div>
                            </td>
                            <td class="px-4 py-3 text-sm text-neutral-600">{{ g.funder_name }}</td>
                            <td class="px-4 py-3"><Badge :color="g.status.color" :label="g.status.label" /></td>
                            <td class="px-4 py-3 text-sm text-right tabular-nums whitespace-nowrap text-neutral-600">{{ money(g.amount_requested, g.currency) }}</td>
                            <td class="px-4 py-3 text-sm text-right tabular-nums whitespace-nowrap font-medium" :class="Number(g.amount_awarded) > 0 ? 'text-success-700' : 'text-neutral-400'">
                                {{ money(g.amount_awarded, g.currency) }}
                            </td>
                            <td class="px-4 py-3 text-sm text-neutral-600">{{ g.manager ?? '—' }}</td>
                        </tr>
                        <tr v-if="grants.data.length === 0">
                            <td colspan="7"><EmptyState :title="t('grants.empty')" /></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <Pagination :links="grants.links" :meta="grants.meta ?? grants" />
        </div>
    </AppLayout>
</template>
