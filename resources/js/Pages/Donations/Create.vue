<script setup>
import { computed } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Card from '@/Components/UI/Card.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import CurrencyInput from '@/Components/CurrencyInput.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import Select from '@/Components/UI/Select.vue';
import SearchableSelect from '@/Components/UI/SearchableSelect.vue';
import { useI18n } from '@/composables/useI18n';

const props = defineProps({
    options: { type: Object, required: true },
    prefill: { type: Object, default: null },
    approvalThreshold: { type: Number, required: true },
    currency: { type: String, default: 'TZS' },
});

const { t } = useI18n();

const today = new Date().toISOString().slice(0, 10);

const form = useForm({
    donor_id: props.prefill?.donor_id ?? null,
    pledge_id: props.prefill?.pledge_id ?? null,
    amount: props.prefill?.amount ?? '',
    currency: props.currency,
    channel: props.options.channels[0].value,
    reference: '',
    external_txn_id: '',
    paid_at: today,
    is_restricted: false,
    campaign_id: null,
    fund_id: null,
    project_id: null,
});

// Projects narrowed to the chosen campaign (plus unattached ones).
const availableProjects = computed(() =>
    props.options.projects.filter((p) => !form.campaign_id || !p.campaign_id || p.campaign_id === form.campaign_id));

const donorOptions = computed(() =>
    props.options.donors.map((d) => ({
        id: d.id,
        name: `${d.name} (${d.donor_code})`,
        primary_phone: d.primary_phone,
        donor_code: d.donor_code,
        bank_account: d.bank_account,
    })));

const needsApproval = computed(() => Number(form.amount || 0) >= props.approvalThreshold);
const thresholdLabel = computed(() => `${props.currency} ` + Number(props.approvalThreshold).toLocaleString());

// The donor picker holds either an existing donor id (number) or a typed name
// (string) for a not-yet-registered donor — split into donor_id/donor_name.
const submit = () => {
    form.transform((data) => {
        const isNewDonor = typeof data.donor_id === 'string';
        return {
            ...data,
            donor_id: isNewDonor ? null : data.donor_id,
            donor_name: isNewDonor ? data.donor_id : null,
        };
    }).post(route('donations.store'), { preserveScroll: true });
};
</script>

<template>
    <AppLayout :title="t('donations.ledger.create_title')">
        <template #header>
            <h2 class="font-semibold text-xl text-neutral-800 leading-tight">{{ t('donations.ledger.create_title') }}</h2>
        </template>

        <div class="py-8 max-w-3xl mx-auto sm:px-6 lg:px-8">
            <PageHeader :title="t('donations.ledger.create_title')" :subtitle="t('donations.ledger.subtitle')">
                <template #actions>
                    <Link :href="route('donations.index')"><SecondaryButton>{{ t('common.actions.back') }}</SecondaryButton></Link>
                </template>
            </PageHeader>

            <div v-if="prefill?.pledge_ref" class="mt-4 rounded-lg border border-brand-200 bg-brand-50 px-4 py-3 text-sm text-brand-900">
                {{ t('donations.ledger.fields.pledge') }}: <span class="font-mono font-medium">{{ prefill.pledge_ref }}</span>
            </div>

            <form class="mt-6 space-y-6" @submit.prevent="submit">
                <Card :title="t('donations.ledger.create_title')">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <InputLabel :value="t('donations.ledger.fields.donor')" />
                            <SearchableSelect
                                v-model="form.donor_id"
                                class="mt-1"
                                option-value="id"
                                option-label="name"
                                :options="donorOptions"
                                :search-keys="['donor_code', 'primary_phone', 'bank_account']"
                                :placeholder="t('donations.ledger.fields.donor_search_placeholder')"
                                allow-create
                            />
                            <InputError :message="form.errors.donor_id" class="mt-1" />
                            <InputError :message="form.errors.donor_name" class="mt-1" />
                        </div>
                        <div>
                            <InputLabel :value="t('donations.ledger.fields.amount')" />
                            <div class="mt-1 flex">
                                <span class="inline-flex items-center rounded-l-md border border-r-0 border-neutral-300 px-3 text-sm text-neutral-500 bg-neutral-50">{{ currency }}</span>
                                <CurrencyInput v-model="form.amount" min="1" :error="!!form.errors.amount" class="block w-full rounded-l-none" />
                            </div>
                            <InputError :message="form.errors.amount" class="mt-1" />
                        </div>
                        <div>
                            <InputLabel :value="t('donations.ledger.fields.channel')" />
                            <Select v-model="form.channel" class="mt-1" :options="options.channels" />
                            <InputError :message="form.errors.channel" class="mt-1" />
                        </div>
                        <div>
                            <InputLabel :value="t('donations.ledger.fields.reference')" />
                            <TextInput v-model="form.reference" type="text" class="mt-1 block w-full" :placeholder="t('donations.ledger.fields.reference_placeholder')" />
                            <p class="mt-1 text-xs text-neutral-500">{{ t('donations.ledger.fields.reference_help') }}</p>
                            <InputError :message="form.errors.reference" class="mt-1" />
                        </div>
                        <div>
                            <InputLabel :value="t('donations.ledger.fields.external_txn_id')" />
                            <TextInput v-model="form.external_txn_id" type="text" class="mt-1 block w-full" />
                            <InputError :message="form.errors.external_txn_id" class="mt-1" />
                        </div>
                        <div>
                            <InputLabel :value="t('donations.ledger.fields.paid_at')" />
                            <TextInput v-model="form.paid_at" type="date" class="mt-1 block w-full" />
                            <InputError :message="form.errors.paid_at" class="mt-1" />
                        </div>
                        <div class="flex items-end pb-2">
                            <label class="inline-flex items-center gap-2 text-sm text-neutral-700">
                                <input v-model="form.is_restricted" type="checkbox" class="rounded border-neutral-300 text-brand-600 focus:ring-brand-500" />
                                {{ t('donations.ledger.fields.is_restricted') }}
                            </label>
                        </div>
                        <div>
                            <InputLabel :value="t('campaigns.singular')" />
                            <Select
                                v-model="form.campaign_id"
                                class="mt-1"
                                option-value="id"
                                option-label="title"
                                :options="[{ id: null, title: '—' }, ...options.campaigns]"
                            />
                            <InputError :message="form.errors.campaign_id" class="mt-1" />
                        </div>
                        <div>
                            <InputLabel :value="t('campaigns.fields.fund')" />
                            <Select
                                v-model="form.fund_id"
                                class="mt-1"
                                option-value="id"
                                option-label="name"
                                :options="[{ id: null, name: '—' }, ...options.funds]"
                            />
                            <InputError :message="form.errors.fund_id" class="mt-1" />
                        </div>
                        <div>
                            <InputLabel :value="t('projects.singular')" />
                            <Select
                                v-model="form.project_id"
                                class="mt-1"
                                option-value="id"
                                option-label="name"
                                :options="[{ id: null, name: '—' }, ...availableProjects]"
                            />
                            <InputError :message="form.errors.project_id" class="mt-1" />
                        </div>
                    </div>

                    <div
                        v-if="needsApproval"
                        class="mt-4 rounded-lg border border-warning-500/40 bg-warning-50 px-4 py-3 text-sm text-warning-700"
                    >
                        {{ t('donations.ledger.approval.threshold_notice', { amount: thresholdLabel }) }}
                    </div>
                </Card>

                <div class="flex items-center justify-end gap-3">
                    <Link :href="route('donations.index')">
                        <SecondaryButton type="button">{{ t('common.actions.cancel') }}</SecondaryButton>
                    </Link>
                    <PrimaryButton :class="{ 'opacity-50': form.processing }" :disabled="form.processing">
                        {{ t('common.actions.save') }}
                    </PrimaryButton>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
