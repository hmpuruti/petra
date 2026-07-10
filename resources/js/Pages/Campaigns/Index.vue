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
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { useI18n } from '@/composables/useI18n';
import { usePermissions } from '@/composables/usePermissions';

const props = defineProps({
    campaigns: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    filterOptions: { type: Object, required: true },
});

const { t } = useI18n();
const { can } = usePermissions();

const search = ref(props.filters.search ?? '');
const status = ref(props.filters.status ?? '');
const type = ref(props.filters.type ?? '');

const apply = () => {
    router.get(route('campaigns.index'), {
        search: search.value || undefined,
        status: status.value || undefined,
        type: type.value || undefined,
    }, { preserveState: true, replace: true });
};
watch(search, debounce(apply, 350));

const selectClass = 'rounded-lg border-neutral-200 focus:border-brand-600 focus:shadow-ring focus:outline-none focus:ring-0 text-sm';
const money = (v, c) => `${c ?? 'TZS'} ` + Number(v ?? 0).toLocaleString();
</script>

<template>
    <AppLayout :title="t('campaigns.title')">
        <template #header>
            <h2 class="font-semibold text-xl text-neutral-800 leading-tight">{{ t('campaigns.title') }}</h2>
        </template>

        <div class="py-8 max-w-7xl mx-auto sm:px-6 lg:px-8">
            <PageHeader :title="t('campaigns.title')" :subtitle="t('campaigns.index_subtitle')">
                <template #actions>
                    <Link :href="route('funds.index')">
                        <SecondaryButton>{{ t('common.nav.funds') }}</SecondaryButton>
                    </Link>
                    <Link v-if="can('manage_campaigns')" :href="route('campaigns.create')">
                        <PrimaryButton>{{ t('campaigns.create_title') }}</PrimaryButton>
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
                <select v-model="status" :class="selectClass" @change="apply">
                    <option value="">{{ t('common.labels.status') }}</option>
                    <option v-for="o in filterOptions.statuses" :key="o.value" :value="o.value">{{ o.label }}</option>
                </select>
                <select v-model="type" :class="selectClass" @change="apply">
                    <option value="">{{ t('common.labels.type') }}</option>
                    <option v-for="o in filterOptions.types" :key="o.value" :value="o.value">{{ o.label }}</option>
                </select>
            </div>

            <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <div
                    v-for="c in campaigns.data"
                    :key="c.id"
                    class="rounded-[10px] border border-neutral-150 bg-white shadow-card p-5 hover:shadow-raised transition-shadow cursor-pointer"
                    @click="router.visit(route('campaigns.show', c.id))"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="text-sm font-semibold text-neutral-900 truncate">{{ c.title }}</div>
                            <div class="text-xs font-mono text-neutral-400">{{ c.code }}</div>
                        </div>
                        <Badge :color="c.status.color" :label="c.status.label" />
                    </div>
                    <div class="mt-3 flex flex-wrap gap-1.5">
                        <Badge :color="c.type.color" :label="c.type.label" />
                        <Badge v-if="c.is_restricted" color="red" :label="t('campaigns.fields.is_restricted')" />
                    </div>
                    <div class="mt-4">
                        <div class="flex justify-between text-xs text-neutral-500 mb-1">
                            <span>{{ money(c.total_received, c.currency) }}</span>
                            <span>{{ t('campaigns.fields.target_amount') }}: {{ money(c.target_amount, c.currency) }}</span>
                        </div>
                        <ProgressBar :percent="c.progress" />
                        <div class="mt-1 text-right text-xs font-medium text-neutral-600">{{ c.progress }}%</div>
                    </div>
                    <div v-if="c.fund" class="mt-2 text-xs text-neutral-500">
                        {{ t('campaigns.fields.fund') }}: {{ c.fund }}
                    </div>
                </div>

                <div v-if="campaigns.data.length === 0" class="col-span-full"><EmptyState icon="megaphone" :title="t('campaigns.empty')" /></div>
            </div>

            <Pagination :links="campaigns.links" :meta="campaigns.meta ?? campaigns" />
        </div>
    </AppLayout>
</template>
