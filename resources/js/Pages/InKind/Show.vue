<script setup>
import { ref } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Card from '@/Components/UI/Card.vue';
import Badge from '@/Components/UI/Badge.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import DangerButton from '@/Components/DangerButton.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import { useI18n } from '@/composables/useI18n';
import { usePermissions } from '@/composables/usePermissions';

const props = defineProps({
    gift: { type: Object, required: true },
    options: { type: Object, required: true },
});

const { t } = useI18n();
const { can, user, isSuperAdmin } = usePermissions();

const money = (v) => `${props.gift.currency} ` + Number(v ?? 0).toLocaleString();

const statusName = props.gift.status.name;
const isOwnEntry = props.gift.created_by_id === user.value?.id && !isSuperAdmin.value;

// Receive panel
const showReceive = ref(false);
const receiveForm = useForm({
    date_received: new Date().toISOString().slice(0, 10),
    condition: props.gift.condition?.value ?? null,
    storage_location: props.gift.storage_location ?? '',
    quantity: props.gift.quantity,
});
const submitReceive = () => {
    receiveForm.post(route('in-kind.receive', props.gift.id), {
        preserveScroll: true,
        onSuccess: () => (showReceive.value = false),
    });
};

const approveValue = () => router.post(route('in-kind.approve-value', props.gift.id), {}, { preserveScroll: true });

// Dispose panel
const showDispose = ref(false);
const disposeForm = useForm({ note: '' });
const submitDispose = () => {
    disposeForm.post(route('in-kind.dispose', props.gift.id), {
        preserveScroll: true,
        onSuccess: () => (showDispose.value = false),
    });
};

const selectClass = 'mt-1 block w-full rounded-lg border-neutral-200 focus:border-brand-600 focus:shadow-ring focus:outline-none focus:ring-0 text-sm';
</script>

<template>
    <AppLayout :title="gift.code">
        <template #header>
            <h2 class="font-semibold text-xl text-neutral-800 leading-tight">{{ gift.item_name }}</h2>
        </template>

        <div class="py-8 max-w-4xl mx-auto sm:px-6 lg:px-8">
            <PageHeader :title="gift.item_name" :subtitle="gift.code">
                <template #actions>
                    <Link :href="route('in-kind.index')"><SecondaryButton>{{ t('common.actions.back') }}</SecondaryButton></Link>
                    <PrimaryButton v-if="statusName === 'Pledged' && can('record_donations')" @click="showReceive = !showReceive">
                        {{ t('inkind.actions.receive') }}
                    </PrimaryButton>
                    <DangerButton v-if="statusName === 'Valued' && can('record_donations')" @click="showDispose = !showDispose">
                        {{ t('inkind.actions.dispose') }}
                    </DangerButton>
                </template>
            </PageHeader>

            <div class="mt-3 flex flex-wrap items-center gap-2">
                <Badge :color="gift.status.color" :label="gift.status.label" />
                <Badge :color="gift.category.color" :label="gift.category.label" />
                <Badge v-if="gift.condition" :color="gift.condition.color" :label="gift.condition.label" />
            </div>

            <!-- Valuation maker-checker -->
            <div v-if="statusName === 'Received'" class="mt-4 rounded-lg border border-warning-500/40 bg-warning-50 p-4">
                <p class="text-sm font-semibold text-warning-700">{{ t('inkind.valuation.pending_notice') }}</p>
                <p v-if="isOwnEntry" class="mt-1 text-sm text-warning-700">{{ t('inkind.valuation.own_entry_notice') }}</p>
                <div v-else-if="can('approve_donations')" class="mt-3">
                    <PrimaryButton @click="approveValue">{{ t('inkind.valuation.approve') }}</PrimaryButton>
                </div>
            </div>

            <!-- Receive panel -->
            <div v-if="showReceive" class="mt-4 rounded-lg border border-brand-200 bg-brand-50/40 p-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <InputLabel :value="t('inkind.fields.date_received')" />
                        <TextInput v-model="receiveForm.date_received" type="date" class="mt-1 block w-full" />
                    </div>
                    <div>
                        <InputLabel :value="t('inkind.fields.condition')" />
                        <select v-model.number="receiveForm.condition" :class="selectClass">
                            <option v-for="o in options.conditions" :key="o.value" :value="o.value">{{ o.label }}</option>
                        </select>
                    </div>
                    <div>
                        <InputLabel :value="t('inkind.fields.quantity')" />
                        <TextInput v-model="receiveForm.quantity" type="number" step="0.01" class="mt-1 block w-full" />
                    </div>
                    <div>
                        <InputLabel :value="t('inkind.fields.storage_location')" />
                        <TextInput v-model="receiveForm.storage_location" type="text" class="mt-1 block w-full" />
                    </div>
                </div>
                <div class="mt-3 flex gap-2">
                    <PrimaryButton :disabled="receiveForm.processing" @click="submitReceive">
                        {{ t('inkind.actions.receive') }}
                    </PrimaryButton>
                    <SecondaryButton @click="showReceive = false">{{ t('common.actions.cancel') }}</SecondaryButton>
                </div>
            </div>

            <!-- Dispose panel -->
            <div v-if="showDispose" class="mt-4 rounded-lg border border-danger-500/30 bg-danger-50 p-4">
                <InputLabel :value="t('inkind.actions.disposal_note')" class="text-danger-700" />
                <textarea
                    v-model="disposeForm.note"
                    rows="2"
                    class="mt-1 block w-full rounded-md border-danger-500/40 focus:border-danger-500 focus:ring-danger-500 text-sm"
                    :placeholder="t('inkind.actions.disposal_placeholder')"
                ></textarea>
                <p v-if="disposeForm.errors.note" class="mt-1 text-sm text-danger-600">{{ disposeForm.errors.note }}</p>
                <div class="mt-3 flex gap-2">
                    <DangerButton :disabled="disposeForm.processing" @click="submitDispose">
                        {{ t('inkind.actions.dispose') }}
                    </DangerButton>
                    <SecondaryButton @click="showDispose = false">{{ t('common.actions.cancel') }}</SecondaryButton>
                </div>
            </div>

            <!-- Disposed banner -->
            <div v-if="statusName === 'Disposed'" class="mt-4 rounded-lg border border-neutral-300 bg-neutral-100 p-4 text-sm text-neutral-700">
                <span class="font-semibold">{{ t('inkind.disposal.disposed_at') }}:</span> {{ $fd(gift.disposed_at) }}
                <span v-if="gift.disposal_note" class="block mt-1 italic">"{{ gift.disposal_note }}"</span>
            </div>

            <div class="mt-6 grid grid-cols-1 sm:grid-cols-3 gap-4">
                <Card>
                    <div class="text-xs text-neutral-500">{{ t('inkind.fields.estimated_value') }}</div>
                    <div class="mt-1 text-2xl font-semibold text-neutral-900">{{ money(gift.estimated_value) }}</div>
                    <div v-if="gift.value_approved_by" class="mt-1 text-xs text-success-700">
                        {{ t('inkind.valuation.approved_by') }} {{ gift.value_approved_by }}
                    </div>
                </Card>
                <Card>
                    <div class="text-xs text-neutral-500">{{ t('inkind.fields.quantity') }}</div>
                    <div class="mt-1 text-2xl font-semibold text-neutral-900">
                        {{ Number(gift.quantity).toLocaleString() }} <span class="text-base text-neutral-500">{{ gift.unit }}</span>
                    </div>
                </Card>
                <Card>
                    <div class="text-xs text-neutral-500">{{ t('inkind.fields.ledger_entry') }}</div>
                    <div class="mt-1">
                        <Link
                            v-if="gift.donation_id"
                            :href="route('donations.show', gift.donation_id)"
                            class="text-lg font-mono font-semibold text-brand-700 underline"
                        >
                            {{ gift.donation_code }}
                        </Link>
                        <span v-else class="text-lg text-neutral-400">—</span>
                    </div>
                </Card>
            </div>

            <Card class="mt-6" :title="t('common.labels.details')">
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-3 text-sm">
                    <div v-if="gift.donor">
                        <dt class="text-neutral-500">{{ t('inkind.fields.donor') }}</dt>
                        <dd>
                            <Link :href="route('donors.show', gift.donor_id)" class="text-brand-700 underline">
                                {{ gift.donor }} ({{ gift.donor_code }})
                            </Link>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-neutral-500">{{ t('inkind.fields.date_promised') }}</dt>
                        <dd class="text-neutral-900">{{ $fd(gift.date_promised) }}</dd>
                    </div>
                    <div>
                        <dt class="text-neutral-500">{{ t('inkind.fields.date_received') }}</dt>
                        <dd class="text-neutral-900">{{ $fd(gift.date_received) }}</dd>
                    </div>
                    <div>
                        <dt class="text-neutral-500">{{ t('inkind.fields.storage_location') }}</dt>
                        <dd class="text-neutral-900">{{ gift.storage_location ?? '—' }}</dd>
                    </div>
                    <div v-if="gift.campaign">
                        <dt class="text-neutral-500">{{ t('inkind.fields.campaign') }}</dt>
                        <dd class="text-neutral-900">{{ gift.campaign }}</dd>
                    </div>
                    <div v-if="gift.project">
                        <dt class="text-neutral-500">{{ t('inkind.fields.project') }}</dt>
                        <dd class="text-neutral-900">{{ gift.project }}</dd>
                    </div>
                    <div>
                        <dt class="text-neutral-500">{{ t('common.labels.created_by') }}</dt>
                        <dd class="text-neutral-900">{{ gift.created_by ?? '—' }}</dd>
                    </div>
                    <div v-if="gift.description" class="sm:col-span-2">
                        <dt class="text-neutral-500">{{ t('inkind.fields.description') }}</dt>
                        <dd class="text-neutral-900 whitespace-pre-line">{{ gift.description }}</dd>
                    </div>
                    <div v-if="gift.notes" class="sm:col-span-2">
                        <dt class="text-neutral-500">{{ t('inkind.fields.notes') }}</dt>
                        <dd class="text-neutral-900 whitespace-pre-line">{{ gift.notes }}</dd>
                    </div>
                </dl>
            </Card>
        </div>
    </AppLayout>
</template>
