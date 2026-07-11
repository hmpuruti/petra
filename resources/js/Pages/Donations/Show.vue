<script setup>
import { ref } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Card from '@/Components/UI/Card.vue';
import Badge from '@/Components/UI/Badge.vue';
import ActivityLog from '@/Components/UI/ActivityLog.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import DangerButton from '@/Components/DangerButton.vue';
import InputLabel from '@/Components/InputLabel.vue';
import { useI18n } from '@/composables/useI18n';
import { usePermissions } from '@/composables/usePermissions';

const props = defineProps({
    donation: { type: Object, required: true },
    makerChecker: { type: Object, required: true },
    activities: { type: Object, default: () => ({ entries: [], total: 0 }) },
});

const { t } = useI18n();
const { can } = usePermissions();

const money = (v) => `${props.donation.currency} ` + Number(v ?? 0).toLocaleString();

const isPending = props.donation.status.name === 'Pending';
const isVoided = props.donation.status.name === 'Voided';

const approve = () => router.post(route('donations.approve', props.donation.id), {}, { preserveScroll: true });
const issueReceipt = () => router.post(route('donations.receipt', props.donation.id), {}, { preserveScroll: true });

const showVoid = ref(false);
const voidForm = useForm({ reason: '' });
const submitVoid = () => {
    voidForm.post(route('donations.void', props.donation.id), {
        preserveScroll: true,
        onSuccess: () => (showVoid.value = false),
    });
};
</script>

<template>
    <AppLayout :title="donation.donation_code">
        <template #header>
            <h2 class="font-semibold text-xl text-neutral-800 leading-tight">{{ donation.donation_code }}</h2>
        </template>

        <div class="py-8 max-w-4xl mx-auto sm:px-6 lg:px-8">
            <PageHeader :title="donation.donation_code" :subtitle="donation.donor ?? '—'">
                <template #actions>
                    <Link :href="route('donations.index')"><SecondaryButton>{{ t('common.actions.back') }}</SecondaryButton></Link>
                    <PrimaryButton v-if="donation.can_receipt && can('issue_receipts')" @click="issueReceipt">
                        {{ t('receipts.actions.issue') }}
                    </PrimaryButton>
                    <Link v-if="donation.receipt_id" :href="route('receipts.show', donation.receipt_id)">
                        <SecondaryButton>{{ t('receipts.actions.view') }} · {{ donation.receipt_no }}</SecondaryButton>
                    </Link>
                    <DangerButton v-if="!isVoided && can('void_donations')" @click="showVoid = !showVoid">
                        {{ t('donations.ledger.void.action') }}
                    </DangerButton>
                </template>
            </PageHeader>

            <div class="mt-3 flex flex-wrap items-center gap-2">
                <Badge :color="donation.status.color" :label="donation.status.label" />
                <Badge :color="donation.channel.color" :label="donation.channel.label" />
                <Badge v-if="donation.is_restricted" color="violet" :label="t('donations.ledger.fields.is_restricted')" />
            </div>

            <!-- Maker-checker: pending approval -->
            <div v-if="isPending" class="mt-4 rounded-lg border border-warning-500/40 bg-warning-50 p-4">
                <p class="text-sm font-semibold text-warning-700">{{ t('donations.ledger.approval.pending_notice') }}</p>
                <p v-if="makerChecker.isOwnEntry" class="mt-1 text-sm text-warning-700">
                    {{ t('donations.ledger.approval.own_entry_notice') }}
                </p>
                <div v-else-if="can('approve_donations')" class="mt-3">
                    <PrimaryButton @click="approve">{{ t('donations.ledger.approval.approve') }}</PrimaryButton>
                </div>
            </div>

            <!-- Void panel -->
            <div v-if="showVoid" class="mt-4 rounded-lg border border-danger-500/30 bg-danger-50 p-4">
                <p class="text-sm text-danger-700 mb-2">{{ t('donations.ledger.void.help') }}</p>
                <InputLabel :value="t('donations.ledger.void.reason')" class="text-danger-700" />
                <textarea
                    v-model="voidForm.reason"
                    rows="2"
                    class="mt-1 block w-full rounded-md border-danger-500/40 focus:border-danger-500 focus:ring-danger-500 text-sm"
                ></textarea>
                <p v-if="voidForm.errors.reason" class="mt-1 text-sm text-danger-600">{{ voidForm.errors.reason }}</p>
                <div class="mt-3 flex gap-2">
                    <DangerButton :disabled="voidForm.processing" @click="submitVoid">
                        {{ t('donations.ledger.void.action') }}
                    </DangerButton>
                    <SecondaryButton @click="showVoid = false">{{ t('common.actions.cancel') }}</SecondaryButton>
                </div>
            </div>

            <!-- Voided banner -->
            <div v-if="isVoided" class="mt-4 rounded-lg border border-neutral-300 bg-neutral-100 p-4 text-sm text-neutral-700">
                <span class="font-semibold">{{ t('donations.ledger.void.voided_by') }}:</span>
                {{ donation.voided_by }} · {{ $fd(donation.voided_at) }}
                <span v-if="donation.void_reason" class="block mt-1 italic">"{{ donation.void_reason }}"</span>
            </div>

            <Card class="mt-6" :title="t('common.labels.details')">
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-3 text-sm">
                    <div>
                        <dt class="text-neutral-500">{{ t('donations.ledger.fields.amount') }}</dt>
                        <dd class="text-neutral-900 text-lg font-semibold">{{ money(donation.amount) }}</dd>
                    </div>
                    <div v-if="donation.donor">
                        <dt class="text-neutral-500">{{ t('donations.ledger.fields.donor') }}</dt>
                        <dd>
                            <Link :href="route('donors.show', donation.donor_id)" class="text-brand-700 underline">
                                {{ donation.donor }} ({{ donation.donor_code }})
                            </Link>
                        </dd>
                    </div>
                    <div v-if="donation.pledge_ref">
                        <dt class="text-neutral-500">{{ t('donations.ledger.fields.pledge') }}</dt>
                        <dd>
                            <Link :href="route('pledges.show', donation.pledge_id)" class="text-brand-700 underline font-mono">
                                {{ donation.pledge_ref }}
                            </Link>
                        </dd>
                    </div>
                    <div v-if="donation.reference">
                        <dt class="text-neutral-500">{{ t('donations.ledger.fields.reference') }}</dt>
                        <dd class="text-neutral-900 font-mono">{{ donation.reference }}</dd>
                    </div>
                    <div v-if="donation.external_txn_id">
                        <dt class="text-neutral-500">{{ t('donations.ledger.fields.external_txn_id') }}</dt>
                        <dd class="text-neutral-900 font-mono">{{ donation.external_txn_id }}</dd>
                    </div>
                    <div>
                        <dt class="text-neutral-500">{{ t('donations.ledger.fields.paid_at') }}</dt>
                        <dd class="text-neutral-900">{{ $fd(donation.paid_at) }}</dd>
                    </div>
                    <div>
                        <dt class="text-neutral-500">{{ t('donations.ledger.fields.recorded_at') }}</dt>
                        <dd class="text-neutral-900">{{ $fd(donation.recorded_at) }}</dd>
                    </div>
                    <div>
                        <dt class="text-neutral-500">{{ t('donations.ledger.fields.recorded_by') }}</dt>
                        <dd class="text-neutral-900">{{ donation.recorded_by ?? '—' }}</dd>
                    </div>
                    <div v-if="donation.campaign">
                        <dt class="text-neutral-500">{{ t('campaigns.singular') }}</dt>
                        <dd class="text-neutral-900">{{ donation.campaign }}</dd>
                    </div>
                    <div v-if="donation.fund">
                        <dt class="text-neutral-500">{{ t('campaigns.fields.fund') }}</dt>
                        <dd class="text-neutral-900">{{ donation.fund }}</dd>
                    </div>
                    <div v-if="donation.project">
                        <dt class="text-neutral-500">{{ t('projects.singular') }}</dt>
                        <dd class="text-neutral-900">{{ donation.project }}</dd>
                    </div>
                    <div v-if="donation.approved_by">
                        <dt class="text-neutral-500">{{ t('donations.ledger.approval.approved_by') }}</dt>
                        <dd class="text-neutral-900">{{ donation.approved_by }} · {{ $fd(donation.approved_at) }}</dd>
                    </div>
                </dl>
            </Card>

            <ActivityLog :activities="activities" class="mt-6" />
        </div>
    </AppLayout>
</template>
