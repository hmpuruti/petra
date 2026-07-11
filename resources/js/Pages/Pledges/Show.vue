<script setup>
import { ref } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Card from '@/Components/UI/Card.vue';
import EmptyState from '@/Components/UI/EmptyState.vue';
import Badge from '@/Components/UI/Badge.vue';
import ActivityLog from '@/Components/UI/ActivityLog.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import DangerButton from '@/Components/DangerButton.vue';
import InputLabel from '@/Components/InputLabel.vue';
import { useI18n } from '@/composables/useI18n';
import { usePermissions } from '@/composables/usePermissions';

const props = defineProps({
    pledge: { type: Object, required: true },
    activities: { type: Object, default: () => ({ entries: [], total: 0 }) },
});

const { t } = useI18n();
const { can } = usePermissions();

const money = (v) => `${props.pledge.currency} ` + Number(v ?? 0).toLocaleString();

const isDraft = props.pledge.status.name === 'Draft';
const isClosed = ['FullyPaid', 'Cancelled', 'WrittenOff', 'Converted'].includes(props.pledge.status.name);

const confirmPledge = () => router.post(route('pledges.confirm', props.pledge.id), {}, { preserveScroll: true });

const showWriteOff = ref(false);
const writeOffForm = useForm({ reason: '' });
const submitWriteOff = () => {
    writeOffForm.post(route('pledges.write-off', props.pledge.id), {
        preserveScroll: true,
        onSuccess: () => (showWriteOff.value = false),
    });
};
</script>

<template>
    <AppLayout :title="pledge.pledge_ref">
        <template #header>
            <h2 class="font-semibold text-xl text-neutral-800 leading-tight">{{ pledge.pledge_ref }}</h2>
        </template>

        <div class="py-8 max-w-6xl mx-auto sm:px-6 lg:px-8">
            <PageHeader :title="pledge.pledge_ref" :subtitle="pledge.donor + ' · ' + pledge.donor_code">
                <template #actions>
                    <Link :href="route('pledges.index')"><SecondaryButton>{{ t('common.actions.back') }}</SecondaryButton></Link>
                    <PrimaryButton v-if="isDraft && can('manage_pledges')" @click="confirmPledge">
                        {{ t('pledges.actions.confirm') }}
                    </PrimaryButton>
                    <Link v-if="!isClosed && can('record_donations')" :href="route('donations.create', { pledge: pledge.id })">
                        <PrimaryButton>{{ t('pledges.actions.record_payment') }}</PrimaryButton>
                    </Link>
                    <Link v-if="can('manage_pledges')" :href="route('pledges.edit', pledge.id)">
                        <SecondaryButton>{{ t('common.actions.edit') }}</SecondaryButton>
                    </Link>
                    <DangerButton v-if="!isClosed && can('manage_pledges')" @click="showWriteOff = !showWriteOff">
                        {{ t('pledges.actions.write_off') }}
                    </DangerButton>
                </template>
            </PageHeader>

            <div class="mt-3 flex flex-wrap items-center gap-2">
                <Badge :color="pledge.type.color" :label="pledge.type.label" />
                <Badge :color="pledge.status.color" :label="pledge.status.label" />
                <Badge v-if="pledge.payment_method" :color="pledge.payment_method.color" :label="pledge.payment_method.label" />
            </div>

            <!-- Write-off reason -->
            <div v-if="showWriteOff" class="mt-4 rounded-lg border border-danger-500/30 bg-danger-50 p-4">
                <InputLabel :value="t('pledges.actions.write_off_reason')" class="text-danger-700" />
                <textarea
                    v-model="writeOffForm.reason"
                    rows="2"
                    class="mt-1 block w-full rounded-md border-danger-500/40 focus:border-danger-500 focus:ring-danger-500 text-sm"
                ></textarea>
                <div class="mt-3 flex gap-2">
                    <DangerButton :disabled="writeOffForm.processing" @click="submitWriteOff">
                        {{ t('pledges.actions.write_off') }}
                    </DangerButton>
                    <SecondaryButton @click="showWriteOff = false">{{ t('common.actions.cancel') }}</SecondaryButton>
                </div>
            </div>

            <!-- Money summary -->
            <div class="mt-6 grid grid-cols-1 sm:grid-cols-3 gap-4">
                <Card>
                    <div class="text-xs text-neutral-500">{{ t('pledges.fields.amount') }}</div>
                    <div class="mt-1 text-2xl font-semibold text-neutral-900">{{ money(pledge.amount) }}</div>
                </Card>
                <Card>
                    <div class="text-xs text-neutral-500">{{ t('pledges.fields.amount_paid') }}</div>
                    <div class="mt-1 text-2xl font-semibold text-success-700">{{ money(pledge.amount_paid) }}</div>
                </Card>
                <Card>
                    <div class="text-xs text-neutral-500">{{ t('pledges.fields.balance') }}</div>
                    <div class="mt-1 text-2xl font-semibold" :class="Number(pledge.balance) > 0 ? 'text-warning-700' : 'text-neutral-900'">
                        {{ money(pledge.balance) }}
                    </div>
                </Card>
            </div>

            <div class="mt-6 grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 space-y-6">
                    <!-- Schedule -->
                    <Card :title="t('pledges.schedule.title')">
                        <EmptyState v-if="pledge.schedules.length === 0" :title="t('pledges.schedule.empty')" />
                        <table v-else class="min-w-full divide-y divide-neutral-150">
                            <thead>
                                <tr class="text-left text-xs font-medium text-neutral-500 uppercase tracking-wider">
                                    <th class="py-2 pr-4">{{ t('pledges.schedule.installment_no') }}</th>
                                    <th class="py-2 pr-4">{{ t('pledges.schedule.due_date') }}</th>
                                    <th class="py-2 pr-4 text-right tabular-nums whitespace-nowrap">{{ t('pledges.schedule.amount') }}</th>
                                    <th class="py-2 pr-4 text-right tabular-nums whitespace-nowrap">{{ t('pledges.schedule.amount_paid') }}</th>
                                    <th class="py-2">{{ t('common.labels.status') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100">
                                <tr v-for="s in pledge.schedules" :key="s.id" class="text-sm">
                                    <td class="py-2 pr-4 text-neutral-500">{{ s.installment_no }}</td>
                                    <td class="py-2 pr-4 text-neutral-900">{{ $fd(s.due_date) }}</td>
                                    <td class="py-2 pr-4 text-right tabular-nums whitespace-nowrap text-neutral-900">{{ money(s.amount) }}</td>
                                    <td class="py-2 pr-4 text-right tabular-nums whitespace-nowrap text-neutral-600">{{ money(s.amount_paid) }}</td>
                                    <td class="py-2"><Badge :color="s.status.color" :label="s.status.label" /></td>
                                </tr>
                            </tbody>
                        </table>
                    </Card>

                    <!-- Payments -->
                    <Card :title="t('donations.ledger.title')">
                        <EmptyState v-if="pledge.donations.length === 0" :title="t('donations.ledger.empty')" />
                        <table v-else class="min-w-full divide-y divide-neutral-150">
                            <thead>
                                <tr class="text-left text-xs font-medium text-neutral-500 uppercase tracking-wider">
                                    <th class="py-2 pr-4">{{ t('donations.ledger.fields.donation_code') }}</th>
                                    <th class="py-2 pr-4 text-right tabular-nums whitespace-nowrap">{{ t('donations.ledger.fields.amount') }}</th>
                                    <th class="py-2 pr-4">{{ t('donations.ledger.fields.channel') }}</th>
                                    <th class="py-2 pr-4">{{ t('common.labels.status') }}</th>
                                    <th class="py-2">{{ t('donations.ledger.fields.paid_at') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100">
                                <tr
                                    v-for="d in pledge.donations"
                                    :key="d.id"
                                    class="text-sm hover:bg-neutral-50 cursor-pointer"
                                    @click="router.visit(route('donations.show', d.id))"
                                >
                                    <td class="py-2 pr-4 font-mono text-neutral-500">{{ d.donation_code }}</td>
                                    <td class="py-2 pr-4 text-right tabular-nums whitespace-nowrap text-neutral-900">{{ money(d.amount) }}</td>
                                    <td class="py-2 pr-4"><Badge :color="d.channel.color" :label="d.channel.label" /></td>
                                    <td class="py-2 pr-4"><Badge :color="d.status.color" :label="d.status.label" /></td>
                                    <td class="py-2 text-neutral-600">{{ $fd(d.paid_at) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </Card>
                </div>

                <!-- Sidebar -->
                <div class="space-y-6">
                    <Card :title="t('common.labels.details')">
                        <dl class="space-y-3 text-sm">
                            <div class="flex justify-between">
                                <dt class="text-neutral-500">{{ t('pledges.fields.donor') }}</dt>
                                <dd>
                                    <Link :href="route('donors.show', pledge.donor_id)" class="text-brand-700 underline">
                                        {{ pledge.donor }}
                                    </Link>
                                </dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-neutral-500">{{ t('pledges.fields.pledged_date') }}</dt>
                                <dd class="text-neutral-900">{{ $fd(pledge.pledged_date) }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-neutral-500">{{ t('pledges.fields.expected_date') }}</dt>
                                <dd class="text-neutral-900">{{ $fd(pledge.expected_date) }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-neutral-500">{{ t('pledges.fields.assigned_to') }}</dt>
                                <dd class="text-neutral-900">{{ pledge.assigned_to_name ?? '—' }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-neutral-500">{{ t('pledges.fields.reminder_pref') }}</dt>
                                <dd class="text-neutral-900">{{ pledge.reminder_pref ?? '—' }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-neutral-500">{{ t('common.labels.created_by') }}</dt>
                                <dd class="text-neutral-900">{{ pledge.created_by ?? '—' }}</dd>
                            </div>
                        </dl>
                        <div v-if="pledge.notes" class="mt-4 border-t border-neutral-100 pt-3 text-sm">
                            <dt class="text-neutral-500">{{ t('pledges.fields.notes') }}</dt>
                            <dd class="text-neutral-900 whitespace-pre-line">{{ pledge.notes }}</dd>
                        </div>
                    </Card>
                </div>
            </div>

            <ActivityLog :activities="activities" class="mt-6" />
        </div>
    </AppLayout>
</template>
