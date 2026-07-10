<script setup>
import { ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import debounce from 'lodash/debounce';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import EmptyState from '@/Components/UI/EmptyState.vue';
import Badge from '@/Components/UI/Badge.vue';
import Pagination from '@/Components/UI/Pagination.vue';
import SortableTh from '@/Components/UI/SortableTh.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import Select from '@/Components/UI/Select.vue';
import { useI18n } from '@/composables/useI18n';
import { usePermissions } from '@/composables/usePermissions';

const props = defineProps({
    donors: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    filterOptions: { type: Object, required: true },
});

const { t } = useI18n();
const { can } = usePermissions();

const search = ref(props.filters.search ?? '');
const type = ref(props.filters.type ?? '');
const status = ref(props.filters.status ?? '');
const tag = ref(props.filters.tag ?? '');
const owner = ref(props.filters.owner ?? '');
const sort = ref(props.filters.sort ?? '');
const dir = ref(props.filters.dir ?? 'desc');

const apply = () => {
    router.get(route('donors.index'), {
        search: search.value || undefined,
        type: type.value || undefined,
        status: status.value || undefined,
        tag: tag.value || undefined,
        owner: owner.value || undefined,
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

const money = (v) => 'TZS ' + Number(v ?? 0).toLocaleString();
</script>

<template>
    <AppLayout :title="t('donors.title')">
        <template #header>
            <h2 class="font-semibold text-xl text-neutral-800 leading-tight">{{ t('donors.title') }}</h2>
        </template>

        <div class="py-8 max-w-7xl mx-auto sm:px-6 lg:px-8">
            <PageHeader :title="t('donors.title')" :subtitle="t('donors.index_subtitle')">
                <template #actions>
                    <Link v-if="can('merge_donors')" :href="route('donors.duplicates')">
                        <SecondaryButton>{{ t('donors.duplicates.title') }}</SecondaryButton>
                    </Link>
                    <Link v-if="can('manage_donors')" :href="route('donors.create')">
                        <PrimaryButton>{{ t('donors.create_title') }}</PrimaryButton>
                    </Link>
                </template>
            </PageHeader>

            <!-- Filters -->
            <div class="mt-6 flex flex-wrap items-center gap-3">
                <input
                    v-model="search"
                    type="search"
                    :placeholder="t('donors.search.placeholder')"
                    class="w-72 max-w-full rounded-lg border-neutral-200 focus:border-brand-600 focus:shadow-ring focus:outline-none focus:ring-0 text-sm"
                />
                <Select
                    v-model="type"
                    size="sm"
                    :placeholder="t('donors.filters.type')"
                    :options="[{ value: '', label: t('donors.filters.type') }, ...filterOptions.types]"
                    @change="apply"
                />
                <Select
                    v-model="status"
                    size="sm"
                    :placeholder="t('donors.filters.status')"
                    :options="[{ value: '', label: t('donors.filters.status') }, ...filterOptions.statuses]"
                    @change="apply"
                />
                <Select
                    v-model="tag"
                    size="sm"
                    :placeholder="t('donors.filters.tag')"
                    option-value="id"
                    option-label="name"
                    :options="[{ id: '', name: t('donors.filters.tag') }, ...filterOptions.tags]"
                    @change="apply"
                />
                <Select
                    v-model="owner"
                    size="sm"
                    :placeholder="t('donors.filters.owner')"
                    option-value="id"
                    option-label="name"
                    :options="[{ id: '', name: t('donors.filters.owner') }, ...filterOptions.owners]"
                    @change="apply"
                />
            </div>

            <!-- Table -->
            <div class="mt-4 rounded-[10px] border border-neutral-150 bg-white shadow-card overflow-x-auto xl:overflow-visible">
                <table class="min-w-full divide-y divide-neutral-150">
                    <thead class="bg-neutral-25">
                        <tr>
                            <SortableTh :label="t('donors.fields.donor_code')" field="code" :sort="sort" :dir="dir" @sort="sortBy" />
                            <SortableTh :label="t('donors.fields.name')" field="name" :sort="sort" :dir="dir" @sort="sortBy" />
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-4 py-2.5 shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-left text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('common.labels.type') }}</th>
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-4 py-2.5 shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-left text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('common.labels.status') }}</th>
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-4 py-2.5 shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-left text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('donors.fields.primary_phone') }}</th>
                            <SortableTh :label="t('donors.fields.total_received')" field="received" :sort="sort" :dir="dir" align="right" @sort="sortBy" />
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        <tr
                            v-for="d in donors.data"
                            :key="d.id"
                            class="hover:bg-neutral-50 cursor-pointer transition-colors"
                            @click="router.visit(route('donors.show', d.id))"
                        >
                            <td class="px-4 py-3 text-sm font-mono text-neutral-500 whitespace-nowrap">{{ d.donor_code }}</td>
                            <td class="px-4 py-3">
                                <div class="text-sm font-medium text-neutral-900">{{ d.name }}</div>
                                <div v-if="d.email" class="text-xs text-neutral-400">{{ d.email }}</div>
                            </td>
                            <td class="px-4 py-3"><Badge :color="d.type.color" :label="d.type.label" /></td>
                            <td class="px-4 py-3"><Badge :color="d.status.color" :label="d.status.label" /></td>
                            <td class="px-4 py-3 text-sm text-neutral-600">{{ d.primary_phone }}</td>
                            <td class="px-4 py-3 text-sm text-neutral-900 text-right tabular-nums whitespace-nowrap">{{ money(d.total_received) }}</td>
                        </tr>
                        <tr v-if="donors.data.length === 0">
                            <td colspan="6"><EmptyState :title="t('donors.empty')" /></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <Pagination :links="donors.links" :meta="donors.meta ?? donors" />
        </div>
    </AppLayout>
</template>
