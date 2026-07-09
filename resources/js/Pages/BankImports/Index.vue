<script setup>
import { Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Badge from '@/Components/UI/Badge.vue';
import Pagination from '@/Components/UI/Pagination.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { useI18n } from '@/composables/useI18n';
import { usePermissions } from '@/composables/usePermissions';

defineProps({
    imports: { type: Object, required: true },
});

const { t } = useI18n();
const { can } = usePermissions();
</script>

<template>
    <AppLayout :title="t('bank.title')">
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ t('bank.title') }}</h2>
        </template>

        <div class="py-8 max-w-6xl mx-auto sm:px-6 lg:px-8">
            <PageHeader :title="t('bank.title')" :subtitle="t('bank.index_subtitle')">
                <template #actions>
                    <Link :href="route('reconciliation.index')">
                        <SecondaryButton>{{ t('common.nav.reconciliation') }}</SecondaryButton>
                    </Link>
                    <Link v-if="can('import_bank')" :href="route('bank-imports.create')">
                        <PrimaryButton>{{ t('bank.create_title') }}</PrimaryButton>
                    </Link>
                </template>
            </PageHeader>

            <div class="mt-6 bg-white shadow-sm ring-1 ring-gray-900/5 rounded-xl overflow-hidden">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr class="text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            <th class="px-4 py-3">{{ t('bank.fields.filename') }}</th>
                            <th class="px-4 py-3">{{ t('bank.fields.period') }}</th>
                            <th class="px-4 py-3 text-right">{{ t('bank.fields.lines') }}</th>
                            <th class="px-4 py-3 text-right">{{ t('bank.fields.duplicates') }}</th>
                            <th class="px-4 py-3">{{ t('common.labels.status') }}</th>
                            <th class="px-4 py-3">{{ t('bank.fields.imported_by') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr
                            v-for="i in imports.data"
                            :key="i.id"
                            class="hover:bg-gray-50 cursor-pointer"
                            @click="router.visit(route('bank-imports.show', i.id))"
                        >
                            <td class="px-4 py-3">
                                <div class="text-sm font-medium text-gray-900">{{ i.original_filename }}</div>
                                <div class="text-xs text-gray-400">{{ i.bank }} · {{ i.created_at }}</div>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-600">
                                {{ i.period_start ?? '—' }} → {{ i.period_end ?? '—' }}
                            </td>
                            <td class="px-4 py-3 text-sm text-right text-gray-900">{{ i.lines_count }}</td>
                            <td class="px-4 py-3 text-sm text-right" :class="i.duplicates_count > 0 ? 'text-red-700 font-medium' : 'text-gray-400'">
                                {{ i.duplicates_count }}
                            </td>
                            <td class="px-4 py-3"><Badge :color="i.status.color" :label="i.status.label" /></td>
                            <td class="px-4 py-3 text-sm text-gray-600">{{ i.imported_by ?? '—' }}</td>
                        </tr>
                        <tr v-if="imports.data.length === 0">
                            <td colspan="6" class="px-4 py-10 text-center text-sm text-gray-400">{{ t('bank.empty') }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <Pagination :links="imports.links" :meta="imports.meta ?? imports" />
        </div>
    </AppLayout>
</template>
