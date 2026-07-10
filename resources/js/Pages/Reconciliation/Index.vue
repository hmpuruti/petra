<script setup>
import { ref } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Card from '@/Components/UI/Card.vue';
import Badge from '@/Components/UI/Badge.vue';
import Pagination from '@/Components/UI/Pagination.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import DangerButton from '@/Components/DangerButton.vue';
import InputLabel from '@/Components/InputLabel.vue';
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
const apply = () => {
    router.get(route('reconciliation.index'), {
        status: status.value || undefined,
    }, { preserveState: true, replace: true });
};

const money = (v, c) => `${c ?? 'TZS'} ` + Number(v ?? 0).toLocaleString();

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

const selectClass = 'mt-1 block w-full rounded-md border-neutral-300 focus:border-brand-500 focus:ring-brand-500 text-sm';

// Literal classes so Tailwind keeps them in the build.
const statCards = [
    ['unmatched', 'text-warning-700'],
    ['suggested', 'text-blue-700'],
    ['proposed', 'text-warning-700'],
    ['matched', 'text-success-700'],
];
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
                <Card v-for="[key, colorClass] in statCards" :key="key">
                    <div class="text-xs text-neutral-500">{{ t(`reconciliation.stats.${key}`) }}</div>
                    <div class="mt-1 text-2xl font-semibold" :class="colorClass">{{ stats[key] }}</div>
                </Card>
            </div>

            <div class="mt-6 flex items-center justify-between">
                <select
                    v-model="status"
                    class="rounded-md border-neutral-300 focus:border-brand-500 focus:ring-brand-500 text-sm"
                    @change="apply"
                >
                    <option value="">{{ t('common.labels.all') }} ({{ t('reconciliation.stats.unmatched') }} + {{ t('reconciliation.stats.suggested') }} + {{ t('reconciliation.stats.proposed') }})</option>
                    <option v-for="o in filterOptions.statuses" :key="o.value" :value="o.value">{{ o.label }}</option>
                </select>
            </div>

            <!-- Queue -->
            <div class="mt-4 space-y-4">
                <Card v-for="line in lines.data" :key="line.id">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="text-lg font-semibold text-success-700">+{{ money(line.amount, line.currency) }}</span>
                                <Badge :color="line.status.color" :label="line.status.label" />
                            </div>
                            <div class="mt-1 text-xs text-neutral-500">
                                {{ line.txn_date }} · <span class="font-mono">{{ line.bank_ref ?? '—' }}</span>
                                · {{ t('reconciliation.line.from_import') }} {{ line.import }}
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-1.5">
                            <Badge v-if="line.extracted_reference" color="emerald" :label="line.extracted_reference" />
                            <Badge v-if="line.extracted_phone" color="blue" :label="`…${line.extracted_phone}`" />
                        </div>
                    </div>

                    <p class="mt-2 text-sm text-neutral-600 line-clamp-2">{{ line.narration }}</p>

                    <!-- Suggestion / proposal -->
                    <div v-if="line.match" class="mt-3 rounded-lg border border-neutral-200 bg-neutral-50 p-3">
                        <div class="flex flex-wrap items-center gap-2 text-sm">
                            <Badge :color="line.match.type.color" :label="line.match.type.label" />
                            <span class="font-medium text-neutral-900">{{ line.match.confidence }}% {{ t('reconciliation.line.confidence') }}</span>
                            <span v-if="line.match.target" class="text-neutral-600">
                                → {{ t(`reconciliation.targets.${line.match.target.kind}`) }}:
                                <span class="font-mono">{{ line.match.target.label }}</span>
                            </span>
                            <Badge :color="line.match.state.color" :label="line.match.state.label" />
                        </div>
                        <ul class="mt-2 text-xs text-neutral-500 list-disc list-inside space-y-0.5">
                            <li v-for="(reason, i) in line.match.reasons" :key="i">{{ reason }}</li>
                        </ul>
                        <p v-if="line.match.state_name === 'Proposed' && line.match.proposed_by" class="mt-2 text-xs text-neutral-500">
                            {{ t('reconciliation.stats.proposed') }} · {{ line.match.proposed_by }}
                        </p>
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
                            <SecondaryButton @click="openManual(line.id)">
                                {{ t('reconciliation.actions.manual_target') }}
                            </SecondaryButton>
                            <SecondaryButton @click="markAnonymous(line)">
                                {{ t('reconciliation.actions.anonymous') }}
                            </SecondaryButton>
                            <SecondaryButton @click="ignore(line)">
                                {{ t('reconciliation.actions.ignore') }}
                            </SecondaryButton>
                        </template>
                    </div>

                    <!-- Manual match panel -->
                    <div v-if="manualFor === line.id" class="mt-3 rounded-lg border border-brand-200 bg-brand-50/40 p-4">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <InputLabel :value="t('reconciliation.line.target')" />
                                <select v-model="manualForm.kind" :class="selectClass">
                                    <option value="form">{{ t('reconciliation.targets.form') }}</option>
                                    <option value="pledge">{{ t('reconciliation.targets.pledge') }}</option>
                                    <option value="donation">{{ t('reconciliation.targets.donation') }}</option>
                                </select>
                            </div>
                            <div class="sm:col-span-2">
                                <InputLabel :value="t('reconciliation.actions.manual_target')" />
                                <select v-if="manualForm.kind === 'form'" v-model="manualForm.donation_form_id" :class="selectClass">
                                    <option :value="null">—</option>
                                    <option v-for="f in targets.forms" :key="f.id" :value="f.id">
                                        {{ f.reference }} · {{ f.donor_name }} · {{ Number(f.amount).toLocaleString() }}
                                    </option>
                                </select>
                                <select v-else-if="manualForm.kind === 'pledge'" v-model="manualForm.pledge_id" :class="selectClass">
                                    <option :value="null">—</option>
                                    <option v-for="p in targets.pledges" :key="p.id" :value="p.id">
                                        {{ p.pledge_ref }} · {{ p.donor }} · bal {{ Number(p.balance).toLocaleString() }}
                                    </option>
                                </select>
                                <select v-else v-model="manualForm.donation_id" :class="selectClass">
                                    <option :value="null">—</option>
                                    <option v-for="d in targets.donations" :key="d.id" :value="d.id">
                                        {{ d.donation_code }} · {{ Number(d.amount).toLocaleString() }}
                                    </option>
                                </select>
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

                <p v-if="lines.data.length === 0" class="py-10 text-center text-sm text-neutral-400">
                    {{ t('reconciliation.empty') }}
                </p>
            </div>

            <Pagination :links="lines.links" :meta="lines.meta ?? lines" />
        </div>
    </AppLayout>
</template>
