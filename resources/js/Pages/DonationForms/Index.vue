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
    forms: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    filterOptions: { type: Object, required: true },
});

const { t } = useI18n();
const { can } = usePermissions();

const search = ref(props.filters.search ?? '');
const status = ref(props.filters.status ?? '');

const apply = () => {
    router.get(route('donation-forms.index'), {
        search: search.value || undefined,
        status: status.value || undefined,
    }, { preserveState: true, replace: true });
};
watch(search, debounce(apply, 350));

const money = (v, c) => `${c} ` + Number(v ?? 0).toLocaleString();
const selectClass = 'rounded-md border-neutral-300 focus:border-brand-500 focus:ring-brand-500 text-sm';
</script>

<template>
    <AppLayout :title="t('common.nav.donation_forms')">
        <template #header>
            <h2 class="font-semibold text-xl text-neutral-800 leading-tight">{{ t('common.nav.donation_forms') }}</h2>
        </template>

        <div class="py-8 max-w-7xl mx-auto sm:px-6 lg:px-8">
            <PageHeader :title="t('common.nav.donation_forms')" :subtitle="t('donations.form.subtitle')">
                <template #actions>
                    <Link v-if="can('manage_donors')" :href="route('donation-forms.create')">
                        <PrimaryButton>{{ t('donations.form.create_title') }}</PrimaryButton>
                    </Link>
                </template>
            </PageHeader>

            <div class="mt-6 flex flex-wrap items-center gap-3">
                <input v-model="search" type="search" placeholder="PETRA-…" class="w-64 rounded-md border-neutral-300 focus:border-brand-500 focus:ring-brand-500 text-sm" />
                <select v-model="status" :class="selectClass" @change="apply">
                    <option value="">{{ t('common.labels.status') }}</option>
                    <option v-for="o in filterOptions.statuses" :key="o.value" :value="o.value">{{ o.label }}</option>
                </select>
            </div>

            <div class="mt-4 rounded-lg border border-neutral-200 bg-white shadow-card overflow-hidden">
                <table class="min-w-full divide-y divide-neutral-200">
                    <thead class="bg-neutral-50">
                        <tr class="text-left text-xs font-medium text-neutral-500 uppercase tracking-wider">
                            <th class="sticky top-16 z-10 bg-neutral-50 px-4 py-3">Reference</th>
                            <th class="sticky top-16 z-10 bg-neutral-50 px-4 py-3">{{ t('donations.fields.donor_name') }}</th>
                            <th class="sticky top-16 z-10 bg-neutral-50 px-4 py-3">{{ t('donations.fields.purpose') }}</th>
                            <th class="sticky top-16 z-10 bg-neutral-50 px-4 py-3 text-right">{{ t('donations.fields.amount') }}</th>
                            <th class="sticky top-16 z-10 bg-neutral-50 px-4 py-3">{{ t('common.labels.status') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        <tr v-for="f in forms.data" :key="f.id" class="hover:bg-neutral-50 cursor-pointer transition-colors" @click="router.visit(route('donation-forms.show', f.id))">
                            <td class="px-4 py-3 text-sm font-mono text-neutral-700 whitespace-nowrap">{{ f.reference }}</td>
                            <td class="px-4 py-3 text-sm text-neutral-900">{{ f.donor_name }}</td>
                            <td class="px-4 py-3"><Badge :color="f.purpose.color" :label="f.purpose.label" /></td>
                            <td class="px-4 py-3 text-sm text-neutral-900 text-right tabular-nums whitespace-nowrap">{{ money(f.amount, f.currency) }}</td>
                            <td class="px-4 py-3"><Badge :color="f.status.color" :label="f.status.label" /></td>
                        </tr>
                        <tr v-if="forms.data.length === 0">
                            <td colspan="5"><EmptyState :title="t('common.pagination.no_results')" /></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <Pagination :links="forms.links" :meta="forms.meta ?? forms" />
        </div>
    </AppLayout>
</template>
