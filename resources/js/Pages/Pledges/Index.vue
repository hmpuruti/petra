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
import SecondaryButton from '@/Components/SecondaryButton.vue';
import Select from '@/Components/UI/Select.vue';
import { useI18n } from '@/composables/useI18n';
import { usePermissions } from '@/composables/usePermissions';

const props = defineProps({
    pledges: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    filterOptions: { type: Object, required: true },
});

const { t } = useI18n();
const { can } = usePermissions();

const search = ref(props.filters.search ?? '');
const status = ref(props.filters.status ?? '');
const type = ref(props.filters.type ?? '');
const assigned = ref(props.filters.assigned ?? '');

const apply = () => {
    router.get(route('pledges.index'), {
        search: search.value || undefined,
        status: status.value || undefined,
        type: type.value || undefined,
        assigned: assigned.value || undefined,
    }, { preserveState: true, replace: true });
};
watch(search, debounce(apply, 350));

const money = (v) => 'TZS ' + Number(v ?? 0).toLocaleString();
</script>

<template>
    <AppLayout :title="t('pledges.title')">
        <template #header>
            <h2 class="font-semibold text-xl text-neutral-800 leading-tight">{{ t('pledges.title') }}</h2>
        </template>

        <div class="py-8 max-w-7xl mx-auto sm:px-6 lg:px-8">
            <PageHeader :title="t('pledges.title')" :subtitle="t('pledges.index_subtitle')">
                <template #actions>
                    <Link :href="route('pledges.aging')">
                        <SecondaryButton>{{ t('pledges.aging.title') }}</SecondaryButton>
                    </Link>
                    <Link v-if="can('manage_pledges')" :href="route('pledges.create')">
                        <PrimaryButton>{{ t('pledges.create_title') }}</PrimaryButton>
                    </Link>
                </template>
            </PageHeader>

            <div class="mt-6 flex flex-wrap items-center gap-3">
                <input
                    v-model="search"
                    type="search"
                    placeholder="PETRA-PL-… / donor"
                    class="w-64 rounded-lg border-neutral-200 focus:border-brand-600 focus:shadow-ring focus:outline-none focus:ring-0 text-sm"
                />
                <Select
                    v-model="status"
                    size="sm"
                    :placeholder="t('common.labels.status')"
                    :options="[{ value: '', label: t('common.labels.status') }, ...filterOptions.statuses]"
                    @change="apply"
                />
                <Select
                    v-model="type"
                    size="sm"
                    :placeholder="t('common.labels.type')"
                    :options="[{ value: '', label: t('common.labels.type') }, ...filterOptions.types]"
                    @change="apply"
                />
                <Select
                    v-model="assigned"
                    size="sm"
                    :placeholder="t('pledges.fields.assigned_to')"
                    option-value="id"
                    option-label="name"
                    :options="[{ id: '', name: t('pledges.fields.assigned_to') }, ...filterOptions.owners]"
                    @change="apply"
                />
            </div>

            <div class="mt-4 rounded-[10px] border border-neutral-150 bg-white shadow-card overflow-x-auto xl:overflow-visible">
                <table class="min-w-full divide-y divide-neutral-150">
                    <thead class="bg-neutral-25">
                        <tr class="text-left text-xs font-medium text-neutral-500 uppercase tracking-wider">
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-4 py-2.5 shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-left text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('pledges.fields.pledge_ref') }}</th>
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-4 py-2.5 shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-left text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('pledges.fields.donor') }}</th>
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-4 py-2.5 shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-left text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('common.labels.type') }}</th>
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-4 py-2.5 shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-left text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('common.labels.status') }}</th>
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-4 py-2.5 shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-right text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('pledges.fields.amount') }}</th>
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-4 py-2.5 shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-right text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('pledges.fields.balance') }}</th>
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-4 py-2.5 shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-left text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('pledges.fields.expected_date') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        <tr
                            v-for="p in pledges.data"
                            :key="p.id"
                            class="hover:bg-neutral-50 cursor-pointer transition-colors"
                            @click="router.visit(route('pledges.show', p.id))"
                        >
                            <td class="px-4 py-3 text-sm font-mono text-neutral-500 whitespace-nowrap">{{ p.pledge_ref }}</td>
                            <td class="px-4 py-3">
                                <div class="text-sm font-medium text-neutral-900">{{ p.donor }}</div>
                                <div class="text-xs text-neutral-400">{{ p.donor_code }}</div>
                            </td>
                            <td class="px-4 py-3"><Badge :color="p.type.color" :label="p.type.label" /></td>
                            <td class="px-4 py-3"><Badge :color="p.status.color" :label="p.status.label" /></td>
                            <td class="px-4 py-3 text-sm text-neutral-900 text-right tabular-nums whitespace-nowrap">{{ money(p.amount) }}</td>
                            <td class="px-4 py-3 text-sm text-right tabular-nums whitespace-nowrap" :class="Number(p.balance) > 0 ? 'text-warning-700 font-medium' : 'text-neutral-400'">
                                {{ money(p.balance) }}
                            </td>
                            <td class="px-4 py-3 text-sm text-neutral-600 whitespace-nowrap">{{ $fd(p.expected_date) }}</td>
                        </tr>
                        <tr v-if="pledges.data.length === 0">
                            <td colspan="7"><EmptyState :title="t('pledges.empty')" /></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <Pagination :links="pledges.links" :meta="pledges.meta ?? pledges" />
        </div>
    </AppLayout>
</template>
