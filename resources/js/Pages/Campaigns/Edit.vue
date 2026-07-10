<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CampaignForm from '@/Components/Campaigns/CampaignForm.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { useI18n } from '@/composables/useI18n';

const props = defineProps({
    campaign: { type: Object, required: true },
    options: { type: Object, required: true },
});

const { t } = useI18n();

const form = useForm({
    title: props.campaign.title,
    description: props.campaign.description ?? '',
    type: props.campaign.type_value,
    status: props.campaign.status_value,
    target_amount: props.campaign.target_amount,
    start_date: props.campaign.start_date ?? '',
    end_date: props.campaign.end_date ?? '',
    is_public: props.campaign.is_public,
    is_restricted: props.campaign.is_restricted,
    fund_id: props.campaign.fund_id,
    manager_id: props.campaign.manager_id,
});

const submit = () => {
    form.transform((data) => ({
        ...data,
        start_date: data.start_date || null,
        end_date: data.end_date || null,
    })).put(route('campaigns.update', props.campaign.id), { preserveScroll: true });
};
</script>

<template>
    <AppLayout :title="t('campaigns.edit_title')">
        <template #header>
            <h2 class="font-semibold text-xl text-neutral-800 leading-tight">{{ t('campaigns.edit_title') }}</h2>
        </template>

        <div class="py-8 max-w-4xl mx-auto sm:px-6 lg:px-8">
            <PageHeader :title="campaign.title" :subtitle="campaign.code">
                <template #actions>
                    <Link :href="route('campaigns.show', campaign.id)">
                        <SecondaryButton>{{ t('common.actions.back') }}</SecondaryButton>
                    </Link>
                </template>
            </PageHeader>

            <form class="mt-6" @submit.prevent="submit">
                <CampaignForm :form="form" :options="options" />

                <div class="mt-6 flex items-center justify-end gap-3">
                    <Link :href="route('campaigns.show', campaign.id)">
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
