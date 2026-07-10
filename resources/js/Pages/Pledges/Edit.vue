<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import PledgeForm from '@/Components/Pledges/PledgeForm.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { useI18n } from '@/composables/useI18n';

const props = defineProps({
    pledge: { type: Object, required: true },
    options: { type: Object, required: true },
});

const { t } = useI18n();

const form = useForm({
    donor_id: props.pledge.donor_id,
    type: props.pledge.type.value,
    amount: props.pledge.amount,
    pledged_date: props.pledge.pledged_date,
    expected_date: props.pledge.expected_date ?? '',
    payment_method: props.pledge.payment_method?.value ?? null,
    assigned_to: props.pledge.assigned_to,
    campaign_id: props.pledge.campaign_id ?? null,
    fund_id: props.pledge.fund_id ?? null,
    reminder_pref: props.pledge.reminder_pref ?? '',
    notes: props.pledge.notes ?? '',
});

const submit = () => {
    form.transform((data) => ({
        ...data,
        expected_date: data.expected_date || null,
    })).put(route('pledges.update', props.pledge.id), { preserveScroll: true });
};
</script>

<template>
    <AppLayout :title="t('pledges.edit_title')">
        <template #header>
            <h2 class="font-semibold text-xl text-neutral-800 leading-tight">{{ t('pledges.edit_title') }}</h2>
        </template>

        <div class="py-8 max-w-4xl mx-auto sm:px-6 lg:px-8">
            <PageHeader :title="pledge.pledge_ref" :subtitle="pledge.donor">
                <template #actions>
                    <Link :href="route('pledges.show', pledge.id)">
                        <SecondaryButton>{{ t('common.actions.back') }}</SecondaryButton>
                    </Link>
                </template>
            </PageHeader>

            <form class="mt-6" @submit.prevent="submit">
                <PledgeForm :form="form" :options="options" />

                <div class="mt-6 flex items-center justify-end gap-3">
                    <Link :href="route('pledges.show', pledge.id)">
                        <SecondaryButton type="button">{{ t('common.actions.cancel') }}</SecondaryButton>
                    </Link>
                    <PrimaryButton :class="{ 'opacity-50': form.processing }" :disabled="form.processing">
                        {{ t('common.actions.save_changes') }}
                    </PrimaryButton>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
