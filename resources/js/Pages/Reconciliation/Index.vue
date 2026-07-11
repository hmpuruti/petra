<script setup>
import { ref, watch } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import debounce from 'lodash/debounce';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import EmptyState from '@/Components/UI/EmptyState.vue';
import Card from '@/Components/UI/Card.vue';
import Badge from '@/Components/UI/Badge.vue';
import Icon from '@/Components/UI/Icon.vue';
import Pagination from '@/Components/UI/Pagination.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import DangerButton from '@/Components/DangerButton.vue';
import TertiaryButton from '@/Components/TertiaryButton.vue';
import InputLabel from '@/Components/InputLabel.vue';
import Select from '@/Components/UI/Select.vue';
import { useI18n } from '@/composables/useI18n';
import { usePermissions } from '@/composables/usePermissions';

const props = defineProps({
    lines: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    filterOptions: { type: Object, required: true },
    stats: { type: Object, required: true },
    targets: { type: Object, required: true },
});

const { t } = useI18n();
const { can, user } = usePermissions();
const page = usePage();

const status = ref(props.filters.status ?? '');
const search = ref(props.filters.search ?? '');
const amountBand = ref(props.filters.amount_band ?? '');
const sort = ref(props.filters.sort ?? '');

const apply = () => {
    router.get(route('reconciliation.index'), {
        status: status.value || undefined,
        search: search.value || undefined,
        amount_band: amountBand.value || undefined,
        sort: sort.value || undefined,
    }, { preserveState: true, replace: true });
};

// Search is server-side; debounce like Donors/Index so we don't fire a
// request on every keystroke.
watch(search, debounce(apply, 350));

const selectTab = (value) => {
    status.value = value;
    apply();
};

const money = (v, c) => `${c ?? 'TZS'} ` + Number(v ?? 0).toLocaleString();

// Status tabs mirror the stat cards + an "All" tab. Each carries its BankLineStatus
// integer value so the tab drives the same `status` query param, and its count pill.
const tabs = [
    { value: '', key: 'all', count: null },
    { value: 2, key: 'suggested', count: 'suggested' },
    { value: 1, key: 'unmatched', count: 'unmatched' },
    { value: 3, key: 'proposed', count: 'proposed' },
    { value: 4, key: 'matched', count: 'matched' },
];

const amountOptions = [
    { value: '', label: t('reconciliation.toolbar.amount.any') },
    { value: 'under_100k', label: t('reconciliation.toolbar.amount.under_100k') },
    { value: '100k_1m', label: t('reconciliation.toolbar.amount.100k_1m') },
    { value: 'over_1m', label: t('reconciliation.toolbar.amount.over_1m') },
];

const sortOptions = [
    { value: '', label: t('reconciliation.toolbar.sort.confidence') },
    { value: 'newest', label: t('reconciliation.toolbar.sort.newest') },
    { value: 'amount', label: t('reconciliation.toolbar.sort.amount') },
];

// Manual-match panel state (one open at a time).
const manualFor = ref(null);
const manualForm = useForm({
    kind: 'form',
    donation_form_id: null,
    pledge_id: null,
    donation_id: null,
    note: '',
});

const openManual = (lineId) => {
    manualForm.reset();
    manualForm.clearErrors();
    manualFor.value = manualFor.value === lineId ? null : lineId;
};

const submitManual = (line) => {
    const payload = {
        donation_form_id: manualForm.kind === 'form' ? manualForm.donation_form_id : null,
        pledge_id: manualForm.kind === 'pledge' ? manualForm.pledge_id : null,
        donation_id: manualForm.kind === 'donation' ? manualForm.donation_id : null,
        note: manualForm.note || null,
    };
    router.post(route('reconciliation.propose', line.id), payload, {
        preserveScroll: true,
        onSuccess: () => (manualFor.value = null),
    });
};

const confirmSuggestion = (line) => {
    router.post(route('reconciliation.propose', line.id), { match_id: line.match.id }, { preserveScroll: true });
};

const approve = (line) => router.post(route('reconciliation.approve', line.match.id), {}, { preserveScroll: true });
const reject = (line) => router.post(route('reconciliation.reject', line.match.id), {}, { preserveScroll: true });
const ignore = (line) => router.post(route('reconciliation.ignore', line.id), {}, { preserveScroll: true });
const markAnonymous = (line) => router.post(route('reconciliation.anonymous', line.id), {}, { preserveScroll: true });

const selectClass = 'mt-1 block w-full rounded-lg border-neutral-200 focus:border-brand-600 focus:shadow-ring focus:outline-none focus:ring-0 text-sm';

// Literal classes so Tailwind keeps them in the build.
const statCards = [
    ['unmatched', 'text-neutral-900', 'bg-danger-500'],
    ['suggested', 'text-neutral-900', 'bg-info-500'],
    ['proposed', 'text-neutral-900', 'bg-warning-500'],
    ['matched', 'text-neutral-900', 'bg-success-500'],
];

// Confidence tiers: high (>=85) reads safe, medium (65-84) needs a look,
// low (<65) is a hint at best.
const tier = (confidence) => {
    if (confidence >= 85) return { label: t('reconciliation.confidence.high'), text: 'text-success-600', bg: 'bg-success-50' };
    if (confidence >= 65) return { label: t('reconciliation.confidence.medium'), text: 'text-warning-600', bg: 'bg-warning-50' };
    return { label: t('reconciliation.confidence.low'), text: 'text-danger-600', bg: 'bg-danger-50' };
};

// Maker-checker stepper states for a line's card footer.
const lineStep = (line) => {
    if (line.status.name === 'Suggested') {
        return [
            { label: t('reconciliation.stepper.confirm'), state: 'current' },
            { label: t('reconciliation.stepper.second_officer'), state: 'idle' },
            { label: t('reconciliation.stepper.posts'), state: 'idle' },
        ];
    }
    if (line.match && line.match.state_name === 'Proposed') {
        return [
            { label: line.match.proposed_by ?? t('reconciliation.stepper.proposed'), state: 'done' },
            { label: t('reconciliation.stepper.second_officer'), state: 'current' },
            { label: t('reconciliation.stepper.posts'), state: 'idle' },
        ];
    }
    return null;
};

// Evidence as labeled key -> value rows.
const evidence = (line) => {
    const rows = [];
    if (line.match?.target) {
        rows.push({ label: t(`reconciliation.targets.${line.match.target.kind}`), value: line.match.target.label, mono: true });
    }
    if (line.extracted_reference) {
        rows.push({ label: t('reconciliation.line.detected_reference'), value: line.extracted_reference, mono: true });
    }
    if (line.extracted_phone) {
        rows.push({ label: t('reconciliation.line.detected_phone'), value: `…${line.extracted_phone}`, mono: true });
    }
    return rows;
};
</script>

<template>
    <AppLayout :title="t('reconciliation.title')">
        <template #header>
            <h2 class="font-semibold text-xl text-neutral-800 leading-tight">{{ t('reconciliation.title') }}</h2>
        </template>

        <div class="py-8 max-w-6xl mx-auto sm:px-6 lg:px-8">
            <PageHeader :title="t('reconciliation.title')" :subtitle="t('reconciliation.index_subtitle')">
                <template #actions>
                    <SecondaryButton @click="router.visit(route('bank-imports.index'))">
                        {{ t('common.nav.bank_imports') }}
                    </SecondaryButton>
                </template>
            </PageHeader>

            <!-- Stats -->
            <div class="mt-6 grid grid-cols-2 sm:grid-cols-4 gap-4">
                <Card v-for="[key, colorClass, dotClass] in statCards" :key="key">
                    <div class="flex items-center gap-2.5">
                        <span class="h-2 w-2 shrink-0 rounded-full" :class="dotClass" aria-hidden="true" />
                        <div>
                            <div class="text-xl font-bold leading-6 tabular-nums" :class="colorClass">{{ stats[key] }}</div>
                            <div class="text-xs text-neutral-500">{{ t(`reconciliation.stats.${key}`) }}</div>
                        </div>
                    </div>
                </Card>
            </div>

            <!-- Status tabs: underline the active status, each with its count pill -->
            <div class="mt-6 flex gap-0.5 overflow-x-auto border-b border-neutral-150">
                <button
                    v-for="tab in tabs"
                    :key="tab.key"
                    type="button"
                    class="-mb-px flex shrink-0 items-center gap-1.5 whitespace-nowrap border-b-2 px-3.5 py-2 text-[13.5px] font-semibold transition"
                    :class="String(status) === String(tab.value)
                        ? 'border-brand-600 text-brand-700'
                        : 'border-transparent text-neutral-500 hover:border-neutral-200 hover:text-neutral-800'"
                    @click="selectTab(tab.value)"
                >
                    {{ t(`reconciliation.tabs.${tab.key}`) }}
                    <span
                        v-if="tab.count"
                        class="rounded-full px-1.5 py-px text-[11px] font-semibold tabular-nums"
                        :class="String(status) === String(tab.value)
                            ? 'bg-brand-50 text-brand-700'
                            : 'bg-neutral-50 text-neutral-500'"
                    >{{ stats[tab.count] }}</span>
                </button>
            </div>

            <!-- Toolbar: search within statement, amount band, sort -->
            <div class="mt-4 flex flex-wrap items-center gap-2.5">
                <div class="relative w-64 max-w-full">
                    <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-neutral-400">
                        <Icon name="magnifying-glass" size="sm" />
                    </span>
                    <input
                        v-model="search"
                        type="search"
                        :placeholder="t('reconciliation.toolbar.search_placeholder')"
                        class="h-8 w-full rounded-lg border-neutral-200 pl-9 text-[12.5px] focus:border-brand-600 focus:shadow-ring focus:outline-none focus:ring-0"
                    />
                </div>
                <Select
                    v-model="amountBand"
                    size="sm"
                    class="w-40"
                    :placeholder="t('reconciliation.toolbar.amount.any')"
                    :options="amountOptions"
                    @change="apply"
                />
                <div class="ml-auto flex items-center gap-2 text-[12.5px] text-neutral-400">
                    <span>{{ t('reconciliation.toolbar.sort_label') }}</span>
                    <Select
                        v-model="sort"
                        size="sm"
                        class="w-36"
                        :placeholder="t('reconciliation.toolbar.sort.confidence')"
                        :options="sortOptions"
                        @change="apply"
                    />
                </div>
            </div>

            <!-- Queue -->
            <div class="mt-4 space-y-4">
                <Card v-for="line in lines.data" :key="line.id">
                    <!-- Line header: the money first -->
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex items-baseline gap-2.5">
                                <span class="text-xl font-semibold tabular-nums text-success-700">
                                    +{{ money(line.amount, line.currency) }}
                                </span>
                                <Badge :color="line.status.color" :label="line.status.label" />
                                <Badge v-if="line.channel" :color="line.channel.color" :label="line.channel.label" />
                            </div>
                            <div class="mt-1 text-xs text-neutral-500">
                                {{ $fd(line.txn_date) }}
                                <span class="text-neutral-300">·</span>
                                <span class="font-mono">{{ line.bank_ref ?? '—' }}</span>
                                <span class="text-neutral-300">·</span>
                                {{ line.import }}
                            </div>
                        </div>

                        <!-- Confidence tier -->
                        <span
                            v-if="line.match"
                            class="inline-flex shrink-0 items-center gap-2 rounded-full px-3 py-1 text-xs font-semibold"
                            :class="[tier(line.match.confidence).bg, tier(line.match.confidence).text]"
                        >
                            {{ tier(line.match.confidence).label }} · <span class="tabular-nums">{{ line.match.confidence }}%</span>
                            <span class="h-1 w-12 overflow-hidden rounded-full bg-neutral-900/10" aria-hidden="true">
                                <span class="block h-full rounded-full bg-current" :style="{ width: line.match.confidence + '%' }" />
                            </span>
                        </span>
                    </div>

                    <!-- Body: narration + evidence on the left, proposed match on the right -->
                    <div class="mt-3 grid grid-cols-1 gap-x-6 gap-y-4 lg:grid-cols-[1.35fr_1fr]">
                        <!-- Left: bank narration + the "why" evidence line -->
                        <div class="min-w-0 lg:border-r lg:border-neutral-100 lg:pr-6">
                            <div class="mb-1.5 text-[10.5px] font-semibold uppercase tracking-[0.06em] text-neutral-300">{{ t('reconciliation.line.bank_narration') }}</div>
                            <p class="rounded-lg border border-neutral-100 bg-neutral-25 px-3.5 py-2.5 font-mono text-[12px] leading-relaxed text-neutral-600">{{ line.narration }}</p>
                            <div
                                v-if="line.match && line.match.reasons.length"
                                class="mt-2.5 flex gap-2 text-[12.5px] leading-5 text-neutral-600"
                            >
                                <Icon
                                    :name="line.match.confidence >= 65 ? 'information-circle' : 'exclamation-triangle'"
                                    size="sm"
                                    class="mt-0.5 shrink-0"
                                    :class="line.match.confidence >= 65 ? 'text-brand-600' : 'text-warning-600'"
                                />
                                <span>
                                    <span v-for="(reason, i) in line.match.reasons" :key="i" class="block">{{ reason }}</span>
                                </span>
                            </div>
                        </div>

                        <!-- Right: the proposed match, key -> value -->
                        <div class="min-w-0">
                            <template v-if="line.match">
                                <div class="mb-1.5 text-[10.5px] font-semibold uppercase tracking-[0.06em] text-neutral-300">{{ t('reconciliation.match.heading') }}</div>
                                <dl class="text-sm">
                                    <div v-for="(row, i) in evidence(line)" :key="i" class="flex items-baseline justify-between gap-3 border-b border-neutral-50 py-1.5 last:border-b-0">
                                        <dt class="shrink-0 text-xs text-neutral-500">{{ row.label }}</dt>
                                        <dd class="min-w-0 truncate text-right font-medium text-neutral-900" :class="row.mono ? 'font-mono text-[13px]' : ''">
                                            {{ row.value }}
                                        </dd>
                                    </div>
                                    <div class="flex items-baseline justify-between gap-3 border-b border-neutral-50 py-1.5 last:border-b-0">
                                        <dt class="shrink-0 text-xs text-neutral-500">{{ t('reconciliation.line.matching_rule') }}</dt>
                                        <dd class="min-w-0 truncate text-right font-medium text-neutral-900">{{ line.match.type.label }}</dd>
                                    </div>
                                </dl>
                                <div class="mt-2.5 flex flex-wrap items-center gap-2">
                                    <Badge :color="line.match.state.color" :label="line.match.state.label" />
                                    <span
                                        v-if="line.match.state_name === 'Proposed' && line.match.proposed_by"
                                        class="text-xs text-neutral-500"
                                    >
                                        {{ t('reconciliation.stats.proposed') }} · {{ line.match.proposed_by }}
                                    </span>
                                </div>
                            </template>
                            <!-- No suggestion: mirror the mockup's empty match panel -->
                            <div v-else class="flex h-full items-center justify-center rounded-lg border border-dashed border-neutral-100 bg-neutral-25 px-4 py-6 text-center">
                                <div class="max-w-xs">
                                    <div class="text-[13px] font-semibold text-neutral-700">{{ t('reconciliation.match.none_title') }}</div>
                                    <div class="mt-1 text-xs leading-5 text-neutral-400">{{ t('reconciliation.match.none_body') }}</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        <!-- Maker actions -->
                        <template v-if="line.status.name === 'Suggested' && can('reconcile')">
                            <PrimaryButton @click="confirmSuggestion(line)">
                                {{ t('reconciliation.actions.confirm_suggestion') }}
                            </PrimaryButton>
                        </template>

                        <!-- Checker actions -->
                        <template v-if="line.match && line.match.state_name === 'Proposed' && can('approve_reconciliation')">
                            <PrimaryButton
                                v-if="line.match.proposed_by_id !== user?.id || user?.is_super_admin"
                                @click="approve(line)"
                            >
                                {{ t('reconciliation.actions.approve') }}
                            </PrimaryButton>
                            <span v-else class="text-xs text-warning-700">{{ t('reconciliation.errors.self_approve') }}</span>
                            <DangerButton @click="reject(line)">{{ t('reconciliation.actions.reject') }}</DangerButton>
                        </template>

                        <template v-if="line.status.name !== 'Proposed' && can('reconcile')">
                            <SecondaryButton v-if="line.status.name !== 'Suggested'" @click="openManual(line.id)">
                                {{ t('reconciliation.actions.manual_target') }}
                            </SecondaryButton>
                            <TertiaryButton v-else @click="openManual(line.id)">
                                {{ t('reconciliation.actions.manual_target') }}
                            </TertiaryButton>
                            <TertiaryButton @click="markAnonymous(line)">
                                {{ t('reconciliation.actions.anonymous') }}
                            </TertiaryButton>
                            <TertiaryButton @click="ignore(line)">
                                {{ t('reconciliation.actions.ignore') }}
                            </TertiaryButton>
                        </template>
                        <!-- Maker-checker stepper: where this line stands -->
                        <span
                            v-if="(line.status.name === 'Suggested' || (line.match && line.match.state_name === 'Proposed')) && lineStep(line)"
                            class="ml-auto hidden items-center gap-2 lg:inline-flex"
                            aria-hidden="true"
                        >
                            <template v-for="(st, i) in lineStep(line)" :key="i">
                                <span v-if="i > 0" class="h-px w-5 bg-neutral-150" />
                                <span class="inline-flex items-center gap-1.5">
                                    <span
                                        class="flex h-[18px] w-[18px] items-center justify-center rounded-full border text-[9.5px] font-semibold"
                                        :class="st.state === 'done'
                                            ? 'border-success-600 bg-success-600 text-white'
                                            : st.state === 'current'
                                                ? 'border-brand-600 text-brand-700 shadow-[0_0_0_3px_rgb(33_83_204/0.13)]'
                                                : 'border-neutral-200 text-neutral-400'"
                                    >
                                        <svg v-if="st.state === 'done'" class="h-2.5 w-2.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg>
                                        <template v-else>{{ i + 1 }}</template>
                                    </span>
                                    <span
                                        class="text-[11.5px]"
                                        :class="st.state === 'current' ? 'font-semibold text-neutral-800' : 'font-medium text-neutral-400'"
                                    >{{ st.label }}</span>
                                </span>
                            </template>
                        </span>
                    </div>

                    <!-- Manual match panel -->
                    <div v-if="manualFor === line.id" class="mt-3 rounded-lg border border-brand-200 bg-brand-50/40 p-4">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <InputLabel :value="t('reconciliation.line.target')" />
                                <Select
                                    v-model="manualForm.kind"
                                    class="mt-1"
                                    :options="[
                                        { value: 'form', label: t('reconciliation.targets.form') },
                                        { value: 'pledge', label: t('reconciliation.targets.pledge') },
                                        { value: 'donation', label: t('reconciliation.targets.donation') },
                                    ]"
                                />
                            </div>
                            <div class="sm:col-span-2">
                                <InputLabel :value="t('reconciliation.actions.manual_target')" />
                                <Select
                                    v-if="manualForm.kind === 'form'"
                                    v-model="manualForm.donation_form_id"
                                    class="mt-1"
                                    :options="[
                                        { value: null, label: '—' },
                                        ...targets.forms.map((f) => ({ value: f.id, label: `${f.reference} · ${f.donor_name} · ${Number(f.amount).toLocaleString()}` })),
                                    ]"
                                />
                                <Select
                                    v-else-if="manualForm.kind === 'pledge'"
                                    v-model="manualForm.pledge_id"
                                    class="mt-1"
                                    :options="[
                                        { value: null, label: '—' },
                                        ...targets.pledges.map((p) => ({ value: p.id, label: `${p.pledge_ref} · ${p.donor} · bal ${Number(p.balance).toLocaleString()}` })),
                                    ]"
                                />
                                <Select
                                    v-else
                                    v-model="manualForm.donation_id"
                                    class="mt-1"
                                    :options="[
                                        { value: null, label: '—' },
                                        ...targets.donations.map((d) => ({ value: d.id, label: `${d.donation_code} · ${Number(d.amount).toLocaleString()}` })),
                                    ]"
                                />
                            </div>
                            <div class="sm:col-span-3">
                                <InputLabel :value="t('reconciliation.actions.note')" />
                                <input v-model="manualForm.note" type="text" :class="selectClass" />
                            </div>
                        </div>
                        <div class="mt-3 flex gap-2">
                            <PrimaryButton @click="submitManual(line)">{{ t('reconciliation.actions.propose') }}</PrimaryButton>
                            <SecondaryButton @click="manualFor = null">{{ t('common.actions.cancel') }}</SecondaryButton>
                        </div>
                    </div>
                </Card>

                <div v-if="lines.data.length === 0"><EmptyState icon="check-circle" :title="t('reconciliation.empty')" /></div>
            </div>

            <Pagination :links="lines.links" :meta="lines.meta ?? lines" />
        </div>
    </AppLayout>
</template>
