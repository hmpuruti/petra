<script setup>
import { ref } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Card from '@/Components/UI/Card.vue';
import EmptyState from '@/Components/UI/EmptyState.vue';
import Badge from '@/Components/UI/Badge.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import InputError from '@/Components/InputError.vue';
import { useI18n } from '@/composables/useI18n';
import { usePermissions } from '@/composables/usePermissions';

const props = defineProps({
    grant: { type: Object, required: true },
    transitions: { type: Array, default: () => [] },
    milestoneTypes: { type: Array, default: () => [] },
});

const { t } = useI18n();
const { can } = usePermissions();

const money = (v) => `${props.grant.currency} ` + Number(v ?? 0).toLocaleString();
const selectClass = 'mt-1 block w-full rounded-lg border-neutral-200 focus:border-brand-600 focus:shadow-ring focus:outline-none focus:ring-0 text-sm';

const moveTo = (statusValue) => {
    router.post(route('grants.status', props.grant.id), { status: statusValue }, { preserveScroll: true });
};

const showAddMilestone = ref(false);
const milestoneForm = useForm({
    type: props.milestoneTypes[0]?.value ?? 1,
    title: '',
    due_date: '',
    amount: null,
    notes: '',
});
const isDisbursement = () => {
    const selected = props.milestoneTypes.find((o) => o.value === milestoneForm.type);
    return selected?.name === 'Disbursement';
};
const submitMilestone = () => {
    milestoneForm.post(route('grants.milestones.store', props.grant.id), {
        preserveScroll: true,
        onSuccess: () => {
            milestoneForm.reset();
            showAddMilestone.value = false;
        },
    });
};

const completeMilestone = (m) =>
    router.post(route('grants.milestones.complete', m.id), {}, { preserveScroll: true });
</script>

<template>
    <AppLayout :title="grant.code">
        <template #header>
            <h2 class="font-semibold text-xl text-neutral-800 leading-tight">{{ grant.title }}</h2>
        </template>

        <div class="py-8 max-w-6xl mx-auto sm:px-6 lg:px-8">
            <PageHeader :title="grant.title" :subtitle="`${grant.code} · ${grant.funder_name}`">
                <template #actions>
                    <Link :href="route('grants.index')"><SecondaryButton>{{ t('common.actions.back') }}</SecondaryButton></Link>
                    <Link v-if="can('manage_campaigns')" :href="route('grants.edit', grant.id)">
                        <PrimaryButton>{{ t('common.actions.edit') }}</PrimaryButton>
                    </Link>
                </template>
            </PageHeader>

            <div class="mt-3 flex flex-wrap items-center gap-2">
                <Badge :color="grant.status.color" :label="grant.status.label" />
                <Badge v-if="grant.fund" color="indigo" :label="grant.fund" />
            </div>

            <!-- Pipeline mover -->
            <div v-if="transitions.length && can('manage_campaigns')" class="mt-4 rounded-lg border border-neutral-200 bg-white p-4">
                <p class="text-xs text-neutral-500 mb-2">{{ t('grants.status_action.help') }}</p>
                <div class="flex flex-wrap gap-2">
                    <SecondaryButton v-for="next in transitions" :key="next.value" @click="moveTo(next.value)">
                        → {{ next.label }}
                    </SecondaryButton>
                </div>
            </div>

            <!-- Money summary -->
            <div class="mt-6 grid grid-cols-1 sm:grid-cols-3 gap-4">
                <Card>
                    <div class="text-xs text-neutral-500">{{ t('grants.fields.amount_requested') }}</div>
                    <div class="mt-1 text-2xl font-semibold text-neutral-900">{{ money(grant.amount_requested) }}</div>
                </Card>
                <Card>
                    <div class="text-xs text-neutral-500">{{ t('grants.fields.amount_awarded') }}</div>
                    <div class="mt-1 text-2xl font-semibold text-success-700">{{ money(grant.amount_awarded) }}</div>
                </Card>
                <Card>
                    <div class="text-xs text-neutral-500">{{ t('grants.fields.total_disbursed') }}</div>
                    <div class="mt-1 text-2xl font-semibold text-success-700">{{ money(grant.total_disbursed) }}</div>
                </Card>
            </div>

            <div class="mt-6 grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 space-y-6">
                    <!-- Milestones -->
                    <Card :title="t('grants.milestones.title')">
                        <template #headerActions>
                            <button
                                v-if="can('manage_campaigns')"
                                class="text-sm font-medium text-brand-600 hover:text-brand-700"
                                @click="showAddMilestone = !showAddMilestone"
                            >
                                + {{ t('grants.milestones.add') }}
                            </button>
                        </template>

                        <!-- Add milestone -->
                        <div v-if="showAddMilestone" class="mb-4 rounded-lg border border-brand-200 bg-brand-50/40 p-4">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <InputLabel :value="t('grants.milestones.type')" />
                                    <select v-model.number="milestoneForm.type" :class="selectClass">
                                        <option v-for="o in milestoneTypes" :key="o.value" :value="o.value">{{ o.label }}</option>
                                    </select>
                                </div>
                                <div>
                                    <InputLabel :value="t('grants.milestones.milestone_title')" />
                                    <TextInput v-model="milestoneForm.title" type="text" class="mt-1 block w-full" />
                                    <InputError :message="milestoneForm.errors.title" class="mt-1" />
                                </div>
                                <div>
                                    <InputLabel :value="t('grants.milestones.due_date')" />
                                    <TextInput v-model="milestoneForm.due_date" type="date" class="mt-1 block w-full" />
                                    <InputError :message="milestoneForm.errors.due_date" class="mt-1" />
                                </div>
                                <div v-if="isDisbursement()">
                                    <InputLabel :value="t('grants.milestones.amount')" />
                                    <div class="mt-1 flex">
                                        <span class="inline-flex items-center rounded-l-md border border-r-0 border-neutral-300 px-3 text-sm text-neutral-500 bg-neutral-50">TZS</span>
                                        <TextInput v-model="milestoneForm.amount" type="number" step="0.01" min="0" class="block w-full rounded-l-none" />
                                    </div>
                                </div>
                            </div>
                            <p v-if="isDisbursement()" class="mt-2 text-xs text-neutral-500">{{ t('grants.milestones.disbursement_help') }}</p>
                            <div class="mt-3 flex gap-2">
                                <PrimaryButton :disabled="milestoneForm.processing" @click="submitMilestone">
                                    {{ t('common.actions.add') }}
                                </PrimaryButton>
                                <SecondaryButton @click="showAddMilestone = false">{{ t('common.actions.cancel') }}</SecondaryButton>
                            </div>
                        </div>

                        <EmptyState v-if="grant.milestones.length === 0" :title="t('grants.milestones.empty')" />
                        <ul v-else class="divide-y divide-neutral-100">
                            <li v-for="m in grant.milestones" :key="m.id" class="py-3 flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <Badge :color="m.type.color" :label="m.type.label" />
                                        <span class="text-sm font-medium text-neutral-900">{{ m.title }}</span>
                                        <Badge v-if="m.is_overdue" color="red" :label="t('grants.milestones.overdue')" />
                                    </div>
                                    <div class="mt-1 text-xs text-neutral-500">
                                        {{ t('grants.milestones.due_date') }}: {{ $fd(m.due_date) }}
                                        <span v-if="m.amount"> · {{ money(m.amount) }}</span>
                                        <span v-if="m.completed_at" class="text-success-700">
                                            · {{ t('grants.milestones.completed_by') }} {{ m.completed_by }} ({{ m.completed_at }})
                                        </span>
                                    </div>
                                    <Link
                                        v-if="m.donation_id"
                                        :href="route('donations.show', m.donation_id)"
                                        class="mt-1 inline-block text-xs text-brand-700 underline"
                                    >
                                        {{ t('inkind.fields.ledger_entry') }}
                                    </Link>
                                </div>
                                <PrimaryButton
                                    v-if="!m.completed_at && can('record_donations')"
                                    @click="completeMilestone(m)"
                                >
                                    {{ t('grants.milestones.complete') }}
                                </PrimaryButton>
                            </li>
                        </ul>
                    </Card>
                </div>

                <!-- Sidebar -->
                <div class="space-y-6">
                    <Card :title="t('common.labels.details')">
                        <dl class="space-y-3 text-sm">
                            <div v-if="grant.donor" class="flex justify-between">
                                <dt class="text-neutral-500">{{ t('grants.fields.funder_donor') }}</dt>
                                <dd>
                                    <Link :href="route('donors.show', grant.donor_id)" class="text-brand-700 underline">{{ grant.donor }}</Link>
                                </dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-neutral-500">{{ t('grants.fields.campaign') }}</dt>
                                <dd class="text-neutral-900">{{ grant.campaign ?? '—' }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-neutral-500">{{ t('grants.fields.submission_deadline') }}</dt>
                                <dd class="text-neutral-900">{{ $fd(grant.submission_deadline) }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-neutral-500">{{ t('grants.fields.start_date') }}</dt>
                                <dd class="text-neutral-900">{{ $fd(grant.start_date) }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-neutral-500">{{ t('grants.fields.end_date') }}</dt>
                                <dd class="text-neutral-900">{{ $fd(grant.end_date) }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-neutral-500">{{ t('grants.fields.manager') }}</dt>
                                <dd class="text-neutral-900">{{ grant.manager ?? '—' }}</dd>
                            </div>
                        </dl>
                        <div v-if="grant.purpose" class="mt-4 border-t border-neutral-100 pt-3 text-sm">
                            <dt class="text-neutral-500">{{ t('grants.fields.purpose') }}</dt>
                            <dd class="text-neutral-900 whitespace-pre-line">{{ grant.purpose }}</dd>
                        </div>
                        <div v-if="grant.compliance_notes" class="mt-3 text-sm">
                            <dt class="text-neutral-500">{{ t('grants.fields.compliance_notes') }}</dt>
                            <dd class="text-neutral-900 whitespace-pre-line">{{ grant.compliance_notes }}</dd>
                        </div>
                    </Card>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
