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
                    class="w-64 rounded-md border-neutral-300 focus:border-brand-500 focus:ring-brand-500 text-sm"
                />
                <select
                    v-model="status"
                    class="rounded-md border-neutral-300 focus:border-brand-500 focus:ring-brand-500 text-sm"
                    @change="apply"
                >
                    <option value="">{{ t('common.labels.status') }}</option>
                    <option v-for="o in filterOptions.statuses" :key="o.value" :value="o.value">{{ o.label }}</option>
                </select>
            </div>

            <div class="mt-4 rounded-lg border border-neutral-200 bg-white shadow-card overflow-hidden">
                <table class="min-w-full divide-y divide-neutral-200">
                    <thead class="bg-neutral-50">
                        <tr class="text-left text-xs font-medium text-neutral-500 uppercase tracking-wider">
                            <th class="sticky top-16 z-10 bg-neutral-50 px-4 py-3">{{ t('volunteers.fields.code') }}</th>
                            <th class="sticky top-16 z-10 bg-neutral-50 px-4 py-3">{{ t('volunteers.fields.name') }}</th>
                            <th class="sticky top-16 z-10 bg-neutral-50 px-4 py-3">{{ t('volunteers.fields.skills') }}</th>
                            <th class="sticky top-16 z-10 bg-neutral-50 px-4 py-3">{{ t('common.labels.status') }}</th>
                            <th class="sticky top-16 z-10 bg-neutral-50 px-4 py-3 text-right">{{ t('volunteers.fields.total_hours') }}</th>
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
