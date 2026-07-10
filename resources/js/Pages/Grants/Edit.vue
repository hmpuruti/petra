<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import GrantForm from '@/Components/Grants/GrantForm.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { useI18n } from '@/composables/useI18n';

const props = defineProps({
    grant: { type: Object, required: true },
    options: { type: Object, required: true },
});

const { t } = useI18n();

const form = useForm({
    title: props.grant.title,
    funder_name: props.grant.funder_name,
    donor_id: props.grant.donor_id,
    amount_requested: props.grant.amount_requested,
    amount_awarded: props.grant.amount_awarded,
    fund_id: props.grant.fund_id,
    campaign_id: props.grant.campaign_id,
    submission_deadline: props.grant.submission_deadline ?? '',
    start_date: props.grant.start_date ?? '',
    end_date: props.grant.end_date ?? '',
    purpose: props.grant.purpose ?? '',
    compliance_notes: props.grant.compliance_notes ?? '',
    manager_id: props.grant.manager_id,
});

const submit = () => {
    form.transform((data) => ({
        ...data,
        submission_deadline: data.submission_deadline || null,
        start_date: data.start_date || null,
        end_date: data.end_date || null,
    })).put(route('grants.update', props.grant.id), { preserveScroll: true });
};
</script>

<template>
    <AppLayout :title="t('grants.edit_title')">
        <template #header>
            <h2 class="font-semibold text-xl text-neutral-800 leading-tight">{{ t('grants.edit_title') }}</h2>
        </template>

        <div class="py-8 max-w-4xl mx-auto sm:px-6 lg:px-8">
            <PageHeader :title="grant.title" :subtitle="grant.code">
                <template #actions>
                    <Link :href="route('grants.show', grant.id)"><SecondaryButton>{{ t('common.actions.back') }}</SecondaryButton></Link>
                </template>
            </PageHeader>

            <form class="mt-6" @submit.prevent="submit">
                <GrantForm :form="form" :options="options" />

                <div class="mt-6 flex items-center justify-end gap-3">
                    <Link :href="route('grants.show', grant.id)">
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
