<script setup>
import { Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import EmptyState from '@/Components/UI/EmptyState.vue';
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
            <h2 class="font-semibold text-xl text-neutral-800 leading-tight">{{ t('bank.title') }}</h2>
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

            <div class="mt-6 rounded-[10px] border border-neutral-150 bg-white shadow-card overflow-x-auto xl:overflow-visible">
                <table class="min-w-full divide-y divide-neutral-150">
                    <thead class="bg-neutral-25">
                        <tr class="text-left text-xs font-medium text-neutral-500 uppercase tracking-wider">
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-4 py-2.5 shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-left text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('bank.fields.filename') }}</th>
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-4 py-2.5 shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-left text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('bank.fields.period') }}</th>
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-4 py-2.5 shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-right text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('bank.fields.lines') }}</th>
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-4 py-2.5 shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-right text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('bank.fields.duplicates') }}</th>
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-4 py-2.5 shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-left text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('common.labels.status') }}</th>
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-4 py-2.5 shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-left text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('bank.fields.imported_by') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        <tr
                            v-for="i in imports.data"
                            :key="i.id"
                            class="hover:bg-neutral-50 cursor-pointer transition-colors"
                            @click="router.visit(route('bank-imports.show', i.id))"
                        >
                            <td class="px-4 py-3">
                                <div class="text-sm font-medium text-neutral-900">{{ i.original_filename }}</div>
                                <div class="text-xs text-neutral-400">{{ i.bank }} · {{ $fd(i.created_at) }}</div>
                            </td>
                            <td class="px-4 py-3 text-sm text-neutral-600">
                                {{ $fd(i.period_start) }} → {{ $fd(i.period_end) }}
                            </td>
                            <td class="px-4 py-3 text-sm text-right tabular-nums whitespace-nowrap text-neutral-900">{{ i.lines_count }}</td>
                            <td class="px-4 py-3 text-sm text-right tabular-nums whitespace-nowrap" :class="i.duplicates_count > 0 ? 'text-danger-700 font-medium' : 'text-neutral-400'">
                                {{ i.duplicates_count }}
                            </td>
                            <td class="px-4 py-3"><Badge :color="i.status.color" :label="i.status.label" /></td>
                            <td class="px-4 py-3 text-sm text-neutral-600">{{ i.imported_by ?? '—' }}</td>
                        </tr>
                        <tr v-if="imports.data.length === 0">
                            <td colspan="6"><EmptyState :title="t('bank.empty')" /></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <Pagination :links="imports.links" :meta="imports.meta ?? imports" />
        </div>
    </AppLayout>
</template>
