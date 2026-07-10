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
import { useI18n } from '@/composables/useI18n';
import { usePermissions } from '@/composables/usePermissions';

const props = defineProps({
    volunteers: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    filterOptions: { type: Object, required: true },
});

const { t } = useI18n();
const { can } = usePermissions();

const search = ref(props.filters.search ?? '');
const status = ref(props.filters.status ?? '');

const apply = () => {
    router.get(route('volunteers.index'), {
        search: search.value || undefined,
        status: status.value || undefined,
    }, { preserveState: true, replace: true });
};
watch(search, debounce(apply, 350));
</script>

<template>
    <AppLayout :title="t('volunteers.title')">
        <template #header>
            <h2 class="font-semibold text-xl text-neutral-800 leading-tight">{{ t('volunteers.title') }}</h2>
        </template>

        <div class="py-8 max-w-6xl mx-auto sm:px-6 lg:px-8">
            <PageHeader :title="t('volunteers.title')" :subtitle="t('volunteers.index_subtitle')">
                <template #actions>
                    <Link :href="route('events.index')">
                        <SecondaryButton>{{ t('common.nav.events') }}</SecondaryButton>
                    </Link>
                    <Link v-if="can('manage_tasks')" :href="route('volunteers.create')">
                        <PrimaryButton>{{ t('volunteers.create_title') }}</PrimaryButton>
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
                    <option value="">{{ t('common.labels.status') }}</option>
                    <option v-for="o in filterOptions.statuses" :key="o.value" :value="o.value">{{ o.label }}</option>
                </select>
            </div>

            <div class="mt-4 rounded-[10px] border border-neutral-150 bg-white shadow-card overflow-x-auto xl:overflow-visible">
                <table class="min-w-full divide-y divide-neutral-150">
                    <thead class="bg-neutral-25">
                        <tr class="text-left text-xs font-medium text-neutral-500 uppercase tracking-wider">
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-4 py-2.5 shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-left text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('volunteers.fields.code') }}</th>
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-4 py-2.5 shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-left text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('volunteers.fields.name') }}</th>
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-4 py-2.5 shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-left text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('volunteers.fields.skills') }}</th>
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-4 py-2.5 shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-left text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('common.labels.status') }}</th>
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-4 py-2.5 shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-right text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('volunteers.fields.total_hours') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        <tr
                            v-for="v in volunteers.data"
                            :key="v.id"
                            class="hover:bg-neutral-50 cursor-pointer transition-colors"
                            @click="router.visit(route('volunteers.show', v.id))"
                        >
                            <td class="px-4 py-3 text-sm font-mono text-neutral-500 whitespace-nowrap">{{ v.code }}</td>
                            <td class="px-4 py-3">
                                <div class="text-sm font-medium text-neutral-900">{{ v.name }}</div>
                                <div class="text-xs text-neutral-400">{{ v.phone ?? '—' }}</div>
                            </td>
                            <td class="px-4 py-3 text-sm text-neutral-600">{{ v.skills ?? '—' }}</td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-1.5">
                                    <Badge :color="v.status.color" :label="v.status.label" />
                                    <Badge v-if="v.is_donor" color="violet" :label="t('volunteers.fields.linked_donor')" />
                                </div>
                            </td>
                            <td class="px-4 py-3 text-sm text-right tabular-nums whitespace-nowrap text-neutral-900">{{ Number(v.hours).toLocaleString() }}</td>
                        </tr>
                        <tr v-if="volunteers.data.length === 0">
                            <td colspan="5"><EmptyState :title="t('volunteers.empty')" /></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <Pagination :links="volunteers.links" :meta="volunteers.meta ?? volunteers" />
        </div>
    </AppLayout>
</template>
