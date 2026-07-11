<script setup>
import { ref } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Card from '@/Components/UI/Card.vue';
import ActivityLog from '@/Components/UI/ActivityLog.vue';
import EmptyState from '@/Components/UI/EmptyState.vue';
import Badge from '@/Components/UI/Badge.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import DangerButton from '@/Components/DangerButton.vue';
import InputLabel from '@/Components/InputLabel.vue';
import { useI18n } from '@/composables/useI18n';
import { usePermissions } from '@/composables/usePermissions';

const props = defineProps({
    receipt: { type: Object, required: true },
    org: { type: Object, required: true },
    activities: { type: Object, default: () => ({ entries: [], total: 0 }) },
});

const { t } = useI18n();
const { can } = usePermissions();

const money = (v) => `${props.receipt.currency} ` + Number(v ?? 0).toLocaleString();
const isVoided = props.receipt.status.name === 'Voided';

const printReceipt = () => window.print();

const showVoid = ref(false);
const voidForm = useForm({ reason: '' });
const submitVoid = () => {
    voidForm.post(route('receipts.void', props.receipt.id), {
        preserveScroll: true,
        onSuccess: () => (showVoid.value = false),
    });
};
</script>

<template>
    <AppLayout :title="receipt.receipt_no">
        <template #header>
            <h2 class="font-semibold text-xl text-neutral-800 leading-tight">{{ receipt.receipt_no }}</h2>
        </template>

        <div class="py-8 max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="print:hidden">
                <PageHeader :title="t('receipts.singular')" :subtitle="receipt.receipt_no">
                    <template #actions>
                        <Link :href="route('receipts.index')"><SecondaryButton>{{ t('common.actions.back') }}</SecondaryButton></Link>
                        <a :href="route('receipts.print', receipt.id)" target="_blank" rel="noopener">
                            <SecondaryButton>{{ t('receipts.actions.open_print') }}</SecondaryButton>
                        </a>
                        <PrimaryButton @click="printReceipt">{{ t('receipts.actions.print') }}</PrimaryButton>
                        <DangerButton v-if="!isVoided && can('void_receipts')" @click="showVoid = !showVoid">
                            {{ t('receipts.actions.void') }}
                        </DangerButton>
                    </template>
                </PageHeader>

                <!-- Void panel -->
                <div v-if="showVoid" class="mt-4 rounded-lg border border-danger-500/30 bg-danger-50 p-4">
                    <p class="text-sm text-danger-700 mb-2">{{ t('receipts.void.help') }}</p>
                    <InputLabel :value="t('receipts.actions.void_reason')" class="text-danger-700" />
                    <textarea
                        v-model="voidForm.reason"
                        rows="2"
                        class="mt-1 block w-full rounded-md border-danger-500/40 focus:border-danger-500 focus:ring-danger-500 text-sm"
                    ></textarea>
                    <p v-if="voidForm.errors.reason" class="mt-1 text-sm text-danger-600">{{ voidForm.errors.reason }}</p>
                    <div class="mt-3 flex gap-2">
                        <DangerButton :disabled="voidForm.processing" @click="submitVoid">
                            {{ t('receipts.actions.void') }}
                        </DangerButton>
                        <SecondaryButton @click="showVoid = false">{{ t('common.actions.cancel') }}</SecondaryButton>
                    </div>
                </div>
            </div>

            <!-- Printable receipt -->
            <div class="mt-6 relative rounded-[10px] border border-neutral-150 bg-white shadow-card p-8 print:shadow-none print:ring-0 print:mt-0">
                <!-- VOIDED stamp -->
                <div
                    v-if="isVoided"
                    class="absolute inset-0 flex items-center justify-center pointer-events-none"
                >
                    <span class="text-6xl font-black text-red-200 rotate-[-20deg] tracking-widest select-none">
                        {{ t('receipts.print.voided_stamp') }}
                    </span>
                </div>

                <!-- Header -->
                <div class="text-center border-b border-neutral-200 pb-6">
                    <div class="text-2xl font-bold text-brand-700">{{ org.name }}</div>
                    <div class="text-sm text-neutral-500">{{ org.tagline }}</div>
                    <div class="text-xs text-neutral-400 mt-1">{{ org.contact }}</div>
                </div>

                <div class="mt-6 flex items-start justify-between">
                    <div>
                        <div class="text-xs uppercase tracking-wide text-neutral-400">{{ t('receipts.print.receipt_title') }}</div>
                        <div class="mt-1 text-xl font-bold font-mono text-neutral-900">{{ receipt.receipt_no }}</div>
                    </div>
                    <div class="text-right text-sm text-neutral-600">
                        <div>{{ $fd(receipt.issued_at) }}</div>
                        <Badge :color="receipt.status.color" :label="receipt.status.label" class="print:hidden" />
                    </div>
                </div>

                <dl class="mt-6 space-y-4 text-sm">
                    <div>
                        <dt class="text-neutral-500">{{ t('receipts.print.received_from') }}</dt>
                        <dd class="mt-0.5 text-lg font-semibold text-neutral-900">{{ receipt.donor_display_name }}</dd>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <dt class="text-neutral-500">{{ t('receipts.print.amount_words_label') }}</dt>
                            <dd class="mt-0.5 text-2xl font-bold text-brand-700">{{ money(receipt.amount) }}</dd>
                        </div>
                        <div v-if="receipt.channel">
                            <dt class="text-neutral-500">{{ t('receipts.fields.channel') }}</dt>
                            <dd class="mt-0.5 font-medium text-neutral-900">{{ receipt.channel.label }}</dd>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div v-if="receipt.reference">
                            <dt class="text-neutral-500">{{ t('receipts.fields.reference') }}</dt>
                            <dd class="mt-0.5 font-mono text-neutral-900">{{ receipt.reference }}</dd>
                        </div>
                        <div v-if="receipt.paid_at">
                            <dt class="text-neutral-500">{{ t('donations.ledger.fields.paid_at') }}</dt>
                            <dd class="mt-0.5 text-neutral-900">{{ $fd(receipt.paid_at) }}</dd>
                        </div>
                    </div>
                    <div>
                        <dt class="text-neutral-500">{{ t('receipts.print.towards') }}</dt>
                        <dd class="mt-0.5 text-neutral-900">
                            {{ receipt.campaign ?? t('receipts.print.general_purpose') }}
                            <span v-if="receipt.fund" class="text-neutral-500">· {{ receipt.fund }}</span>
                        </dd>
                    </div>
                </dl>

                <p class="mt-8 text-sm text-neutral-600 italic">{{ t('receipts.print.thank_you') }}</p>

                <div class="mt-8 pt-4 border-t border-neutral-200 flex justify-between text-xs text-neutral-500">
                    <span>{{ t('receipts.print.issued_by') }}: {{ receipt.issued_by }}</span>
                    <span>{{ $fd(receipt.issued_at_full) }}</span>
                </div>
            </div>

            <!-- Voided info / send history (screen only) -->
            <div class="print:hidden">
                <div v-if="isVoided" class="mt-4 rounded-lg border border-neutral-300 bg-neutral-100 p-4 text-sm text-neutral-700">
                    <span class="font-semibold">{{ t('receipts.void.voided_by') }}:</span>
                    {{ receipt.voided_by }} · {{ $fd(receipt.voided_at) }}
                    <span v-if="receipt.void_reason" class="block mt-1 italic">"{{ receipt.void_reason }}"</span>
                </div>

                <Card class="mt-6" :title="t('receipts.send_history.title')">
                    <EmptyState v-if="receipt.sent_log.length === 0" :title="t('receipts.send_history.empty')" />
                    <ul v-else class="divide-y divide-neutral-100 text-sm">
                        <li v-for="(s, i) in receipt.sent_log" :key="i" class="py-2 flex justify-between">
                            <span class="text-neutral-900 capitalize">{{ s.channel }}</span>
                            <span class="text-neutral-500">{{ s.by }} · {{ s.at }}</span>
                        </li>
                    </ul>
                </Card>
            </div>

            <ActivityLog :activities="activities" class="mt-6" />
        </div>
    </AppLayout>
</template>
