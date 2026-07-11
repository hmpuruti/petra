<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import EmptyState from '@/Components/UI/EmptyState.vue';
import Card from '@/Components/UI/Card.vue';
import ActivityLog from '@/Components/UI/ActivityLog.vue';
import Badge from '@/Components/UI/Badge.vue';
import Pagination from '@/Components/UI/Pagination.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import Select from '@/Components/UI/Select.vue';
import Switch from '@/Components/UI/Switch.vue';
import { useI18n } from '@/composables/useI18n';

const props = defineProps({
    import: { type: Object, required: true },
    lines: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    filterOptions: { type: Object, required: true },
    activities: { type: Object, default: () => ({ entries: [], total: 0 }) },
});

const { t } = useI18n();

const status = ref(props.filters.status ?? '');
const apply = () => {
    router.get(route('bank-imports.show', props.import.id), {
        status: status.value || undefined,
    }, { preserveState: true, replace: true });
};

const money = (v) => v === null || v === undefined ? '—' : `${props.import.currency} ` + Number(v).toLocaleString();
const totalsMatch = (a, b) => a !== null && b !== null && Math.abs(Number(a) - Number(b)) < 0.01;

// A credit that is still in the reconciliation queue — i.e. one of the open
// statuses (Unmatched / Suggested / Proposed). Matched, Ignored, Anonymous and
// Duplicate lines are already processed and carry no toggle.
const openStatuses = ['Unmatched', 'Suggested', 'Proposed'];
const isUnprocessedCredit = (l) => l.direction.name === 'Credit' && openStatuses.includes(l.status.name);

// Per-line "post" intent, keyed by line id and defaulting to ON. Rebuilt on
// each page load so the toggles track the visible rows.
const postIntent = reactive({});
watch(
    () => props.lines.data,
    (rows) => {
        rows.forEach((l) => {
            if (isUnprocessedCredit(l) && postIntent[l.id] === undefined) {
                postIntent[l.id] = true;
            }
        });
    },
    { immediate: true },
);

const unprocessedCredits = computed(() => props.lines.data.filter(isUnprocessedCredit));
const totalCredits = computed(() => unprocessedCredits.value.length);
const skippedIds = computed(() => unprocessedCredits.value.filter((l) => postIntent[l.id] === false).map((l) => l.id));
const postingCount = computed(() => totalCredits.value - skippedIds.value.length);

const posting = ref(false);
const postLines = () => {
    posting.value = true;
    router.post(
        route('bank-imports.post-lines', props.import.id),
        { skip: skippedIds.value },
        {
            preserveScroll: true,
            onFinish: () => { posting.value = false; },
        },
    );
};
</script>

<template>
    <AppLayout :title="props.import.original_filename">
        <template #header>
            <h2 class="font-semibold text-xl text-neutral-800 leading-tight">{{ props.import.original_filename }}</h2>
        </template>

        <div class="py-8 max-w-7xl mx-auto sm:px-6 lg:px-8">
            <PageHeader :title="props.import.original_filename" :subtitle="`${props.import.bank} · ${props.import.account_no ?? ''}`">
                <template #actions>
                    <Link :href="route('bank-imports.index')"><SecondaryButton>{{ t('common.actions.back') }}</SecondaryButton></Link>
                    <Link :href="route('reconciliation.index')"><SecondaryButton>{{ t('common.nav.reconciliation') }}</SecondaryButton></Link>
                </template>
            </PageHeader>

            <div class="mt-3 flex items-center gap-2">
                <Badge :color="props.import.status.color" :label="props.import.status.label" />
                <span class="text-sm text-neutral-500">
                    {{ $fd(props.import.period_start) }} → {{ $fd(props.import.period_end) }}
                </span>
            </div>

            <!-- Validation panel -->
            <div
                class="mt-4 rounded-lg border p-4"
                :class="props.import.validation_issues.length
                    ? 'border-warning-500/40 bg-warning-50'
                    : 'border-success-500/30 bg-success-50'"
            >
                <p class="text-sm font-semibold" :class="props.import.validation_issues.length ? 'text-warning-700' : 'text-success-700'">
                    {{ props.import.validation_issues.length ? t('bank.validation.issues_title') : t('bank.validation.passed') }}
                </p>
                <ul v-if="props.import.validation_issues.length" class="mt-2 space-y-1 text-sm text-warning-700 list-disc list-inside">
                    <li v-for="(issue, i) in props.import.validation_issues" :key="i">{{ issue }}</li>
                </ul>
            </div>

            <!-- Header figures -->
            <div class="mt-4 grid grid-cols-2 sm:grid-cols-4 gap-4">
                <Card>
                    <div class="text-xs text-neutral-500">{{ t('bank.fields.opening_balance') }}</div>
                    <div class="mt-1 text-lg font-semibold text-neutral-900">{{ money(props.import.opening_balance) }}</div>
                </Card>
                <Card>
                    <div class="text-xs text-neutral-500">{{ t('bank.fields.closing_balance') }}</div>
                    <div class="mt-1 text-lg font-semibold text-neutral-900">{{ money(props.import.closing_balance) }}</div>
                </Card>
                <Card>
                    <div class="text-xs text-neutral-500">
                        {{ t('bank.fields.total_debit') }}
                        <span :class="totalsMatch(props.import.total_debit, props.import.computed_total_debit) ? 'text-success-600' : 'text-danger-600'">●</span>
                    </div>
                    <div class="mt-1 text-lg font-semibold text-danger-700">{{ money(props.import.total_debit) }}</div>
                    <div class="text-xs text-neutral-400">{{ t('bank.fields.computed') }}: {{ money(props.import.computed_total_debit) }}</div>
                </Card>
                <Card>
                    <div class="text-xs text-neutral-500">
                        {{ t('bank.fields.total_credit') }}
                        <span :class="totalsMatch(props.import.total_credit, props.import.computed_total_credit) ? 'text-success-600' : 'text-danger-600'">●</span>
                    </div>
                    <div class="mt-1 text-lg font-semibold text-success-700">{{ money(props.import.total_credit) }}</div>
                    <div class="text-xs text-neutral-400">{{ t('bank.fields.computed') }}: {{ money(props.import.computed_total_credit) }}</div>
                </Card>
            </div>

            <!-- Lines -->
            <div class="mt-6 flex items-center justify-between">
                <h3 class="text-sm font-semibold text-neutral-900">
                    {{ t('bank.lines.title') }} ({{ props.import.lines_count }})
                </h3>
                <Select
                    v-model="status"
                    size="sm"
                    :placeholder="t('common.labels.status')"
                    :options="[{ value: '', label: t('common.labels.status') }, ...filterOptions.statuses]"
                    @change="apply"
                />
            </div>

            <div class="mt-3 rounded-[10px] border border-neutral-150 bg-white shadow-card overflow-x-auto xl:overflow-visible">
                <table class="min-w-full divide-y divide-neutral-150">
                    <thead class="bg-neutral-25">
                        <tr class="text-left text-xs font-medium text-neutral-500 uppercase tracking-wider">
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-3 py-2.5 text-left shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('bank.lines.row') }}</th>
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-3 py-2.5 text-left shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('bank.lines.date') }}</th>
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-3 py-2.5 text-left shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('bank.lines.reference') }}</th>
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-3 py-2.5 max-w-md text-left shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('bank.lines.narration') }}</th>
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-3 py-2.5 text-right shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('bank.lines.amount') }}</th>
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-3 py-2.5 text-left shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('common.labels.status') }}</th>
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-3 py-2.5 text-center shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('bank.post.column') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        <tr v-for="l in lines.data" :key="l.id" class="text-sm align-top">
                            <td class="px-3 py-2 text-neutral-400">{{ l.row_no }}</td>
                            <td class="px-3 py-2 whitespace-nowrap text-neutral-600">{{ $fd(l.txn_date) }}</td>
                            <td class="px-3 py-2 font-mono text-xs text-neutral-500 break-all max-w-[10rem]">{{ l.bank_ref ?? '—' }}</td>
                            <td class="px-3 py-2 text-neutral-700 max-w-md">
                                <span class="line-clamp-2">{{ l.narration }}</span>
                                <span v-if="l.channel" class="mt-1 inline-block">
                                    <Badge :color="l.channel.color" :label="l.channel.label" />
                                </span>
                                <span v-if="l.counterparty_institution" class="mt-1 inline-block ms-1 text-xs text-neutral-500">{{ l.counterparty_institution }}</span>
                                <span v-if="l.extracted_reference" class="mt-1 inline-block ms-1">
                                    <Badge color="emerald" :label="l.extracted_reference" />
                                </span>
                                <span v-if="l.extracted_phone" class="mt-1 inline-block ms-1">
                                    <Badge color="blue" :label="`…${l.extracted_phone}`" />
                                </span>
                            </td>
                            <td class="px-3 py-2 text-right tabular-nums whitespace-nowrap" :class="l.direction.name === 'Credit' ? 'text-success-700' : 'text-danger-700'">
                                {{ l.direction.name === 'Credit' ? '+' : '−' }}{{ Number(l.amount).toLocaleString() }}
                            </td>
                            <td class="px-3 py-2">
                                <Badge :color="l.status.color" :label="l.status.label" />
                                <div v-if="l.match" class="mt-1 text-xs text-neutral-400">
                                    {{ l.match.type.label }} · {{ l.match.confidence }}%
                                </div>
                            </td>
                            <td class="px-3 py-2 text-center">
                                <Switch
                                    v-if="isUnprocessedCredit(l)"
                                    v-model="postIntent[l.id]"
                                    size="sm"
                                />
                                <span v-else class="text-neutral-300">—</span>
                            </td>
                        </tr>
                        <tr v-if="lines.data.length === 0">
                            <td colspan="7"><EmptyState :title="t('common.pagination.no_results')" /></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <Pagination :links="lines.links" :meta="lines.meta ?? lines" />
        </div>

        <!-- Post bar: shown only while there is at least one unprocessed credit. -->
        <div
            v-if="totalCredits > 0"
            class="sticky bottom-0 z-20 border-t border-neutral-150 bg-white/95 backdrop-blur shadow-[0_-1px_3px_rgb(13_21_38/0.06)]"
        >
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3 flex items-center justify-between gap-4">
                <p class="text-sm text-neutral-600">
                    {{ t('bank.post.summary', { posting: postingCount, total: totalCredits, skipped: skippedIds.length }) }}
                </p>
                <PrimaryButton type="button" :loading="posting" @click="postLines">
                    {{ t('bank.post.action') }}
                </PrimaryButton>
            </div>

            <ActivityLog :activities="activities" class="mt-6" />
        </div>
    </AppLayout>
</template>
