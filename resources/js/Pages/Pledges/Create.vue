<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import PledgeForm from '@/Components/Pledges/PledgeForm.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { useI18n } from '@/composables/useI18n';

const props = defineProps({
    options: { type: Object, required: true },
    prefill: { type: Object, default: null },
});

const { t } = useI18n();

const confirmed = props.options.statuses.find((o) => o.name === 'Confirmed');
const today = new Date().toISOString().slice(0, 10);

const form = useForm({
    donor_id: props.prefill?.id ?? null,
    type: props.options.types[0].value,
    status: confirmed ? confirmed.value : props.options.statuses[0].value,
    amount: '',
    pledged_date: today,
    expected_date: '',
    payment_method: null,
    assigned_to: null,
    campaign_id: null,
    fund_id: null,
    reminder_pref: '',
    notes: '',
    installments: 3,
    frequency: 'monthly',
    first_due_date: today,
});

const submit = () => {
    form.transform((data) => {
        // The donor picker holds either an existing id (number) or a typed name
        // (string) for a not-yet-registered donor — split accordingly.
        const isNewDonor = typeof data.donor_id === 'string';
        return {
            ...data,
            expected_date: data.expected_date || null,
            donor_id: isNewDonor ? null : data.donor_id,
            donor_name: isNewDonor ? data.donor_id : null,
        };
    }).post(route('pledges.store'), { preserveScroll: true });
};
</script>

<template>
    <AppLayout :title="t('pledges.create_title')">
        <template #header>
            <h2 class="font-semibold text-xl text-neutral-800 leading-tight">{{ t('pledges.create_title') }}</h2>
        </template>

        <div class="py-8 max-w-4xl mx-auto sm:px-6 lg:px-8">
            <PageHeader :title="t('pledges.create_title')" :subtitle="t('pledges.index_subtitle')">
                <template #actions>
                    <Link :href="route('pledges.index')">
                        <SecondaryButton>{{ t('common.actions.back') }}</SecondaryButton>
                    </Link>
                </template>
            </PageHeader>

            <form class="mt-6" @submit.prevent="submit">
                <PledgeForm :form="form" :options="options" creating />

                <div class="mt-6 flex items-center justify-end gap-3">
                    <Link :href="route('pledges.index')">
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
