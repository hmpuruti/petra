<script setup>
import { ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import debounce from 'lodash/debounce';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import EmptyState from '@/Components/UI/EmptyState.vue';
import Badge from '@/Components/UI/Badge.vue';
import Pagination from '@/Components/UI/Pagination.vue';
import ProgressBar from '@/Components/UI/ProgressBar.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { useI18n } from '@/composables/useI18n';
import { usePermissions } from '@/composables/usePermissions';

const props = defineProps({
    projects: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    filterOptions: { type: Object, required: true },
});

const { t } = useI18n();
const { can } = usePermissions();

const search = ref(props.filters.search ?? '');
const milestone = ref(props.filters.milestone ?? '');

const apply = () => {
    router.get(route('projects.index'), {
        search: search.value || undefined,
        milestone: milestone.value || undefined,
    }, { preserveState: true, replace: true });
};
watch(search, debounce(apply, 350));

const money = (v) => 'TZS ' + Number(v ?? 0).toLocaleString();
</script>

<template>
    <AppLayout :title="t('projects.title')">
        <template #header>
            <h2 class="font-semibold text-xl text-neutral-800 leading-tight">{{ t('projects.title') }}</h2>
        </template>

        <div class="py-8 max-w-7xl mx-auto sm:px-6 lg:px-8">
            <PageHeader :title="t('projects.title')" :subtitle="t('projects.index_subtitle')">
                <template #actions>
                    <Link v-if="can('manage_projects')" :href="route('projects.create')">
                        <PrimaryButton>{{ t('projects.create_title') }}</PrimaryButton>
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
                    v-model="milestone"
                    class="rounded-lg border-neutral-200 focus:border-brand-600 focus:shadow-ring focus:outline-none focus:ring-0 text-sm"
                    @change="apply"
                >
                    <option value="">{{ t('projects.fields.milestone') }}</option>
                    <option v-for="o in filterOptions.milestones" :key="o.value" :value="o.value">{{ o.label }}</option>
                </select>
            </div>

            <div class="mt-4 rounded-[10px] border border-neutral-150 bg-white shadow-card overflow-x-auto xl:overflow-visible">
                <table class="min-w-full divide-y divide-neutral-150">
                    <thead class="bg-neutral-25">
                        <tr class="text-left text-xs font-medium text-neutral-500 uppercase tracking-wider">
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-4 py-2.5 shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-left text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('projects.fields.name') }}</th>
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-4 py-2.5 shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-left text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('projects.fields.milestone') }}</th>
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-4 py-2.5 shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-right text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('projects.fields.budget') }}</th>
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-4 py-2.5 shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-right text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('projects.fields.funded') }}</th>
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-4 py-2.5 shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-right text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('projects.fields.gap') }}</th>
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-4 py-2.5 shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] w-40 text-left text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('common.labels.status') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        <tr
                            v-for="p in projects.data"
                            :key="p.id"
                            class="hover:bg-neutral-50 cursor-pointer transition-colors"
                            @click="router.visit(route('projects.show', p.id))"
                        >
                            <td class="px-4 py-3">
                                <div class="text-sm font-medium text-neutral-900">{{ p.name }}</div>
                                <div v-if="p.campaign" class="text-xs text-neutral-400">{{ p.campaign }}</div>
                            </td>
                            <td class="px-4 py-3"><Badge :color="p.milestone.color" :label="p.milestone.label" /></td>
                            <td class="px-4 py-3 text-sm text-right tabular-nums whitespace-nowrap text-neutral-900">{{ money(p.budget) }}</td>
                            <td class="px-4 py-3 text-sm text-right tabular-nums whitespace-nowrap text-success-700">{{ money(p.funded) }}</td>
                            <td class="px-4 py-3 text-sm text-right tabular-nums whitespace-nowrap" :class="Number(p.gap) > 0 ? 'text-warning-700 font-medium' : 'text-neutral-400'">
                                {{ money(p.gap) }}
                            </td>
                            <td class="px-4 py-3"><ProgressBar :percent="p.milestone_progress" color="blue" /></td>
                        </tr>
                        <tr v-if="projects.data.length === 0">
                            <td colspan="6"><EmptyState :title="t('projects.empty')" /></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <Pagination :links="projects.links" :meta="projects.meta ?? projects" />
        </div>
    </AppLayout>
</template>
